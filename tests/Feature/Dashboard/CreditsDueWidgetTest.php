<?php

namespace Tests\Feature\Dashboard;

use App\Filament\Admin\Widgets\CreditsDueWidget;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Tag;
use App\Support\Credits\CreditsMonthSummary;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Widget «Cuotas que vencen en el rango, por etiqueta».
 *
 * Solo entran los créditos con huella; la tabla se agrupa por etiqueta del cliente y
 * cada crédito se identifica con los primeros caracteres de su huella.
 */
class CreditsDueWidgetTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());

        filament()->setCurrentPanel(filament()->getPanel('admin'));
    }

    private function creditoConCuota(
        string $nombre,
        float $monto,
        string $vence,
        array $etiquetas = [],
        bool $conHuella = true,
        ?string $vendedor = null,
        string $statusCuota = 'pending',
    ): Credit {
        $cliente = Customer::factory()->create(['full_name' => $nombre]);

        foreach ($etiquetas as $etiqueta) {
            $cliente->attachTag(Tag::findOrCreate($etiqueta, 'customer'));
        }

        $saldo = $statusCuota === 'paid' ? 0.0 : $monto;

        $credito = Credit::factory()->create([
            'customer_id' => $cliente->id,
            'status' => 'active',
            'installments' => 1,
            'installment_amount' => $monto,
            'total_amount' => $monto,
            'pending_balance' => $saldo,
            'salesperson' => $vendedor,
        ]);

        $credito->installments()->create([
            'number' => 1,
            'amount' => $monto,
            'remaining_balance' => $saldo,
            'due_date' => $vence,
            'status' => $statusCuota,
        ]);

        if (! $conHuella) {
            \Illuminate\Support\Facades\DB::table('credits')->where('id', $credito->id)->update(['huella' => null]);
        }

        return $credito->fresh();
    }

    public function test_solo_entran_los_creditos_con_huella(): void
    {
        $this->creditoConCuota('Con Huella', 100, '2026-11-10', ['Crédito de ventas']);
        $this->creditoConCuota('Sin Huella', 500, '2026-11-12', ['Crédito de ventas'], conHuella: false);

        $filas = app(CreditsMonthSummary::class)->dueByCredit('2026-11-01', '2026-11-30');

        $this->assertCount(1, $filas);
        $this->assertSame('Con Huella', $filas[0]['customer']);
        $this->assertSame(100.0, $filas[0]['amount']);
    }

    public function test_la_fila_trae_la_huella_y_las_etiquetas_del_cliente(): void
    {
        $credito = $this->creditoConCuota('Ana Etiquetas', 250, '2026-11-15', ['Empresa', 'Crédito de ventas']);

        $fila = app(CreditsMonthSummary::class)->dueByCredit('2026-11-01', '2026-11-30')[0];

        $this->assertSame($credito->huella, $fila['huella']);
        $this->assertEqualsCanonicalizing(['Empresa', 'Crédito de ventas'], $fila['tags']);
        $this->assertSame(1, $fila['installments']);
    }

    public function test_el_widget_agrupa_por_etiqueta_y_muestra_la_huella(): void
    {
        $this->creditoConCuota('Cliente Ventas', 300, '2026-11-10', ['Crédito de ventas'], vendedor: 'Ana Beltrán');
        $this->creditoConCuota('Cliente Empresa', 200, '2026-11-20', ['Empresa']);

        $huella = Credit::query()->whereHas('customer', fn ($q) => $q->where('full_name', 'Cliente Ventas'))
            ->value('huella');

        Livewire::test(CreditsDueWidget::class, [
            'pageFilters' => ['startDate' => '2026-11-01', 'endDate' => '2026-11-30'],
        ])
            ->assertOk()
            ->assertSee('Crédito de ventas')
            ->assertSee('Empresa')
            ->assertSee(substr((string) $huella, 0, 8))
            ->assertSee('Cliente Ventas')
            ->assertSee('Ana Beltrán');
    }

    public function test_un_credito_sin_etiqueta_va_a_su_propio_grupo(): void
    {
        $this->creditoConCuota('Cliente Suelto', 80, '2026-11-18');

        $filas = app(CreditsMonthSummary::class)->dueByCredit('2026-11-01', '2026-11-30');

        $this->assertSame([__('ui.widgets.no_tag')], $filas[0]['tags']);
    }

    public function test_solo_entran_cuotas_por_pagar_pending_y_late(): void
    {
        $this->creditoConCuota('Cliente Pendiente', 100, '2026-11-10', ['Crédito de ventas']);
        $this->creditoConCuota('Cliente Atrasado', 150, '2026-11-12', ['Crédito de ventas'], statusCuota: 'late');
        $this->creditoConCuota('Cliente Pagado', 200, '2026-11-14', ['Crédito de ventas'], statusCuota: 'paid');
        $this->creditoConCuota('Cliente Cancelado', 300, '2026-11-16', ['Crédito de ventas'], statusCuota: 'cancelled');

        $filas = app(CreditsMonthSummary::class)->dueByCredit('2026-11-01', '2026-11-30');

        $this->assertCount(2, $filas);
        $this->assertEqualsCanonicalizing(
            ['Cliente Pendiente', 'Cliente Atrasado'],
            array_column($filas, 'customer'),
        );
    }
}
