<?php

namespace Tests\Unit\Credits;

use App\Filament\Admin\Widgets\CreditsCollectedByTagWidget;
use App\Filament\Admin\Widgets\CreditsDueByTagWidget;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Inflow;
use App\Models\Tag;
use App\Support\Credits\CreditsMonthSummary;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Los dos informes del tablero, separados: lo que vence y lo que se cobró.
 */
class CreditsMonthSummaryTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());

        filament()->setCurrentPanel(filament()->getPanel('admin'));

        // La base de pruebas trae datos sembrados: se limpia dentro de la transacción.
        Credit::query()->delete();
        Inflow::query()->delete();
    }

    private function clienteConCuota(string $nombre, float $monto, string $vence, array $etiquetas = []): Customer
    {
        $cliente = Customer::factory()->create(['full_name' => $nombre]);

        foreach ($etiquetas as $etiqueta) {
            $cliente->attachTag(Tag::findOrCreate($etiqueta, 'customer'));
        }

        $credito = Credit::factory()->create([
            'customer_id' => $cliente->id,
            'status' => 'active',
        ]);

        $credito->installments()->create([
            'number' => 1,
            'amount' => $monto,
            'remaining_balance' => $monto,
            'due_date' => $vence,
            'status' => 'pending',
        ]);

        return $cliente;
    }

    /**
     * Pago de cuota: es lo que cuenta la cobranza del informe.
     */
    private function cobro(Customer $cliente, float $monto, string $fecha, ?Credit $credito = null): void
    {
        $credito ??= $cliente->credits()->firstOrFail();

        $credito->paymentHistories()->create([
            'amount' => $monto,
            'payment_method' => 'cash',
            'payment_date' => $fecha,
            'previous_balance' => 1000,
            'new_balance' => 1000 - $monto,
        ]);
    }

    public function test_los_vencimientos_del_rango_por_etiqueta(): void
    {
        $this->clienteConCuota('Cliente Ventas', 100, '2026-10-10', ['Crédito de ventas']);
        $this->clienteConCuota('Cliente Empresa', 200, '2026-10-20', ['Empresa']);

        // Fuera del rango.
        $this->clienteConCuota('Cliente Noviembre', 999, '2026-11-10', ['Crédito de ventas']);

        // Un crédito cancelado no vence.
        $cancelado = Customer::factory()->create();
        $creditoCancelado = Credit::factory()->create(['customer_id' => $cancelado->id, 'status' => 'cancelled']);
        $creditoCancelado->installments()->create([
            'number' => 1, 'amount' => 500, 'remaining_balance' => 0,
            'due_date' => '2026-10-15', 'status' => 'cancelled',
        ]);

        $filas = collect(app(CreditsMonthSummary::class)->due('2026-10-01', '2026-10-31'))
            ->keyBy('tag');

        $this->assertSame(100.0, $filas['Crédito de ventas']['amount']);
        $this->assertSame(200.0, $filas['Empresa']['amount']);
        $this->assertSame(300.0, $filas->firstWhere('is_total', true)['amount']);
    }

    public function test_la_cobranza_cuenta_solo_los_pagos_de_cuota(): void
    {
        $conCredito = $this->clienteConCuota('Cliente Con Crédito', 100, '2026-10-10', ['Crédito de ventas']);

        $this->cobro($conCredito, 60, '2026-10-05');
        $this->cobro($conCredito, 500, '2026-09-30'); // fuera del rango

        // Un ingreso que NO es pago de cuota (venta de contado del mismo cliente):
        // antes se sumaba a la cobranza y no debe.
        Inflow::factory()->create([
            'customer_id' => $conCredito->id,
            'amount' => 540,
            'amount_paid' => 540,
            'date' => '2026-10-06',
            'invoice_number' => 'INV-CONTADO',
        ]);

        $filas = collect(app(CreditsMonthSummary::class)->collected('2026-10-01', '2026-10-31'))
            ->keyBy('tag');

        $this->assertSame(60.0, $filas['Crédito de ventas']['amount']);
        $this->assertSame(60.0, $filas->firstWhere('is_total', true)['amount']);
    }

    public function test_un_ingreso_de_venta_y_un_pago_de_cuota_no_se_suman_juntos(): void
    {
        // El caso reportado: el cliente entró 540 (otra cosa) y 80 (cuota) y el
        // informe mostraba 620.
        $cliente = $this->clienteConCuota('Cliente Dos Entradas', 80, '2026-10-20', ['Crédito de ventas']);

        Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'amount' => 540,
            'amount_paid' => 540,
            'date' => '2026-10-05',
            'invoice_number' => 'INV-VENTA',
        ]);

        $this->cobro($cliente, 80, '2026-10-06');

        $fila = collect(app(CreditsMonthSummary::class)->collected('2026-10-01', '2026-10-31'))
            ->firstWhere('tag', 'Crédito de ventas');

        $this->assertSame(80.0, $fila['amount']);
        $this->assertSame([['name' => 'Cliente Dos Entradas', 'amount' => 80.0]], $fila['customers']);
    }

    public function test_el_total_no_cuenta_dos_veces_al_cliente_con_dos_etiquetas(): void
    {
        $cliente = $this->clienteConCuota('Cliente Con Dos', 300, '2026-10-10', [
            'Crédito de ventas',
            'Empresa',
        ]);

        $this->cobro($cliente, 100, '2026-10-10');

        $vencimientos = collect(app(CreditsMonthSummary::class)->due('2026-10-01', '2026-10-31'));

        $this->assertSame(300.0, $vencimientos->firstWhere('tag', 'Crédito de ventas')['amount']);
        $this->assertSame(300.0, $vencimientos->firstWhere('tag', 'Empresa')['amount']);
        $this->assertSame(300.0, $vencimientos->firstWhere('is_total', true)['amount']);
    }

    public function test_los_clientes_sin_etiqueta_tienen_su_fila(): void
    {
        $this->clienteConCuota('Cliente Suelto', 80, '2026-10-15');

        $suelto = collect(app(CreditsMonthSummary::class)->due('2026-10-01', '2026-10-31'))
            ->firstWhere('tag', __('ui.widgets.no_tag'));

        $this->assertSame(80.0, $suelto['amount']);
    }

    public function test_sin_fechas_usa_el_mes_actual(): void
    {
        $this->clienteConCuota('Cliente De Hoy', 50, now()->startOfMonth()->addDays(3)->toDateString());

        $total = collect(app(CreditsMonthSummary::class)->due())->firstWhere('is_total', true);

        $this->assertSame(50.0, $total['amount']);
    }

    public function test_cada_fila_trae_el_detalle_de_sus_clientes(): void
    {
        $this->clienteConCuota('Ana Detalle', 100, '2026-10-10', ['Crédito de ventas']);
        $this->clienteConCuota('Beto Detalle', 50, '2026-10-12', ['Crédito de ventas']);

        $fila = collect(app(CreditsMonthSummary::class)->due('2026-10-01', '2026-10-31'))
            ->firstWhere('tag', 'Crédito de ventas');

        // Ordenado de mayor a menor.
        $this->assertSame(['Ana Detalle', 'Beto Detalle'], array_column($fila['customers'], 'name'));
        $this->assertSame([100.0, 50.0], array_column($fila['customers'], 'amount'));
    }

    public function test_la_cobranza_filtra_por_el_vendedor_del_credito(): void
    {
        // El vendedor vive en el crédito: es el que se usa para filtrar la cobranza.
        $ana = $this->clienteConCuota('Cliente de Ana', 100, '2026-10-10', ['Crédito de ventas']);
        $ana->credits()->first()->update(['salesperson' => 'Vendedor A']);

        $beto = $this->clienteConCuota('Cliente de Beto', 100, '2026-10-10', ['Crédito de ventas']);
        $beto->credits()->first()->update(['salesperson' => 'Vendedor B']);

        $this->cobro($ana, 60, '2026-10-05');
        $this->cobro($beto, 40, '2026-10-06');

        $resumen = app(CreditsMonthSummary::class);

        $this->assertSame(60.0, collect($resumen->collected('2026-10-01', '2026-10-31', 'Vendedor A'))
            ->firstWhere('is_total', true)['amount']);

        $this->assertSame(100.0, collect($resumen->collected('2026-10-01', '2026-10-31'))
            ->firstWhere('is_total', true)['amount']);
    }

    public function test_los_dos_widgets_se_renderizan_con_los_filtros_del_tablero(): void
    {
        $this->clienteConCuota('Cliente Visible', 120, '2026-10-10', ['Crédito de ventas']);

        $filtros = ['pageFilters' => ['startDate' => '2026-10-01', 'endDate' => '2026-10-31']];

        Livewire::test(CreditsDueByTagWidget::class, $filtros)
            ->assertOk()
            // El título traducido, no el nombre de la clase.
            ->assertSee(__('ui.widgets.credits_due_by_tag'))
            ->assertDontSee('Credits Due By Tag')
            ->assertSee('Crédito de ventas')
            ->assertSee('Total');

        Livewire::test(CreditsCollectedByTagWidget::class, $filtros)
            ->assertOk()
            ->assertSee('Total');
    }

    public function test_los_widgets_se_renderizan_sin_filtros(): void
    {
        Livewire::test(CreditsDueByTagWidget::class)->assertOk();
        Livewire::test(CreditsCollectedByTagWidget::class)->assertOk();
    }
}
