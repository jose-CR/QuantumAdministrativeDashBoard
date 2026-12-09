<?php

namespace Tests\Unit\Credits;

use App\Filament\Admin\Widgets\CreditsCollectedWidget;
use App\Filament\Admin\Widgets\CreditsDueWidget;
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
     * Cobro de una cuota: el pago en el crédito y el ingreso de caja del mismo día.
     *
     * Es lo que ve el informe: caja por `monto`, crédito por `$aplicado` (por
     * defecto lo mismo). Sirve para el caso en que en caja entró más de lo que se
     * aplicó al crédito.
     */
    private function cobro(
        Customer $cliente,
        float $monto,
        string $fecha,
        ?Credit $credito = null,
        ?float $aplicado = null,
        ?string $tipoCobro = null,
    ): void {
        $credito ??= $cliente->credits()->firstOrFail();
        $aplicado ??= $monto;

        $credito->paymentHistories()->create([
            'amount' => $aplicado,
            'payment_method' => 'cash',
            'payment_date' => $fecha,
            'previous_balance' => 1000,
            'new_balance' => 1000 - $aplicado,
        ]);

        Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'amount' => $monto,
            'amount_paid' => $monto,
            'date' => $fecha,
            'charge_type' => $tipoCobro,
            'invoice_number' => 'INV-' . uniqid(),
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

    public function test_un_ingreso_que_no_es_pago_del_credito_no_entra(): void
    {
        // El caso del arrendamiento: el cliente tiene una cuota de 80 y además un
        // arrendamiento de 540. Solo cuenta el día en que el crédito registró pago.
        $conCredito = $this->clienteConCuota('Cliente Con Crédito', 80, '2026-10-10', ['Crédito de ventas']);

        $this->cobro($conCredito, 80, '2026-10-05');
        $this->cobro($conCredito, 500, '2026-09-30'); // fuera del rango

        Inflow::factory()->create([
            'customer_id' => $conCredito->id,
            'amount' => 540,
            'amount_paid' => 540,
            'date' => '2026-10-20',
            'invoice_number' => 'INV-ARRENDAMIENTO',
        ]);

        $fila = app(CreditsMonthSummary::class)->collectedByCredit('2026-10-01', '2026-10-31')[0];

        $this->assertSame(80.0, $fila['amount']);
        $this->assertSame(1, $fila['payments']);
    }

    public function test_la_caja_puede_estar_unos_dias_despues_del_pago(): void
    {
        // El caso de Gabriela: pago de 800 el 03/11 y en caja 750 el 05/11.
        $cliente = $this->clienteConCuota('Cliente Pago Tardío', 98, '2026-10-10', ['Crédito de ventas']);

        $credito = $cliente->credits()->first();

        $credito->paymentHistories()->create([
            'amount' => 800,
            'payment_method' => 'cash',
            'payment_date' => '2026-11-03',
            'previous_balance' => 800,
            'new_balance' => 0,
        ]);

        Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'amount' => 750,
            'amount_paid' => 750,
            'date' => '2026-11-05',
            'invoice_number' => 'INV-TARDIO',
        ]);

        $fila = collect(app(CreditsMonthSummary::class)->collectedByCredit('2026-11-01', '2026-11-30'))
            ->firstWhere('customer', 'Cliente Pago Tardío');

        // Manda la caja (750), no lo que dice el pago (800).
        $this->assertSame(750.0, $fila['amount']);
    }

    public function test_un_ingreso_marcado_con_la_etiqueta_prima_va_a_su_grupo(): void
    {
        $cliente = $this->clienteConCuota('Cliente Con Cuota', 80, '2026-10-10', ['Crédito de ventas']);
        $this->cobro($cliente, 80, '2026-10-05');

        // Cliente sin crédito, con un ingreso marcado como Prima (el caso de la prima de 400).
        $sinCredito = Customer::factory()->create(['full_name' => 'Cliente Solo Prima']);
        $ingreso = Inflow::factory()->create([
            'customer_id' => $sinCredito->id,
            'amount' => 400,
            'amount_paid' => 400,
            'date' => '2026-10-07',
            'invoice_number' => 'INV-PRIMA',
            'description' => 'PRIMA DE BICIMOTO ELECTRICA',
        ]);

        $ingreso->attachTag(Tag::findOrCreate('Prima', 'inflow'));

        $filas = collect(app(CreditsMonthSummary::class)->collectedByCredit('2026-10-01', '2026-10-31'));

        $prima = $filas->firstWhere('customer', 'Cliente Solo Prima');

        $this->assertNotNull($prima);
        $this->assertSame(400.0, $prima['amount']);
        $this->assertSame([__('ui.widgets.prima')], $prima['tags']);
        $this->assertSame('', $prima['huella']);

        // La cuota del otro cliente sigue en su etiqueta normal, no en Prima.
        $this->assertContains('Crédito de ventas', $filas->firstWhere('customer', 'Cliente Con Cuota')['tags']);
    }

    public function test_los_creditos_de_empresas_entran_aunque_no_haya_caja(): void
    {
        // Una empresa que paga por transferencia: el pago está en el crédito pero la
        // caja del mes no tiene el ingreso.
        $empresa = Customer::factory()->create(['full_name' => 'Empresa Pagadora S.A de C.V']);
        $empresa->attachTag(Tag::findOrCreate('Empresa', 'customer'));

        $credito = Credit::factory()->create([
            'customer_id' => $empresa->id,
            'status' => 'active',
        ]);
        $credito->forceFill(['huella' => null])->saveQuietly();

        $credito->paymentHistories()->create([
            'amount' => 300,
            'payment_method' => 'cash',
            'payment_date' => '2026-11-23',
            'previous_balance' => 300,
            'new_balance' => 0,
        ]);

        $fila = collect(app(CreditsMonthSummary::class)->collectedByCredit('2026-11-01', '2026-11-30'))
            ->firstWhere('customer', 'Empresa Pagadora S.A de C.V');

        $this->assertNotNull($fila);
        $this->assertSame(300.0, $fila['amount']);
    }

    public function test_una_cuota_de_caja_sin_pago_registrado_si_cuenta(): void
    {
        // El caso de José Lisandro: la cuota de 200 entró por caja y nadie registró el
        // pago en el crédito.
        $cliente = $this->clienteConCuota('Cliente Cuota Sin Pago', 200, '2026-10-10', ['Crédito de ventas']);

        Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'amount' => 200,
            'amount_paid' => 200,
            'date' => '2026-10-16',
            'invoice_number' => 'INV-CUOTA-200',
            'description' => 'Cuota N° 3 de 30 por compra de motocicleta eléctrica',
        ]);

        $fila = collect(app(CreditsMonthSummary::class)->collectedByCredit('2026-10-01', '2026-10-31'))
            ->firstWhere('customer', 'Cliente Cuota Sin Pago');

        $this->assertNotNull($fila);
        $this->assertSame(200.0, $fila['amount']);
    }

    public function test_un_pago_sin_ingreso_en_el_rango_no_suma(): void
    {
        // El caso de Claudia: pago de 250 el 30/11 pero sin ingreso de caja en noviembre.
        $cliente = $this->clienteConCuota('Cliente Sin Caja', 250, '2026-10-10', ['Crédito de ventas']);
        $credito = $cliente->credits()->first();

        $credito->paymentHistories()->create([
            'amount' => 250,
            'payment_method' => 'cash',
            'payment_date' => '2026-11-30',
            'previous_balance' => 250,
            'new_balance' => 0,
        ]);

        $this->assertSame(
            [],
            app(CreditsMonthSummary::class)->collectedByCredit('2026-11-01', '2026-11-30'),
        );
    }

    public function test_un_credito_sin_cobros_en_el_rango_no_genera_fila(): void
    {
        $conCobro = $this->clienteConCuota('Cliente Que Paga', 80, '2026-10-10', ['Crédito de ventas']);
        $this->clienteConCuota('Cliente Que No Paga', 80, '2026-10-10', ['Crédito de ventas']);

        $this->cobro($conCobro, 80, '2026-10-05');

        $filas = collect(app(CreditsMonthSummary::class)->collectedByCredit('2026-10-01', '2026-10-31'))->keyBy('customer');

        $this->assertSame(80.0, $filas['Cliente Que Paga']['amount']);
        $this->assertArrayNotHasKey('Cliente Que No Paga', $filas->all());
    }

    public function test_la_cuota_manda_sobre_otros_ingresos_del_cliente(): void
    {
        // 540 de venta el 05 y 80 de cuota el 06: solo cuenta el día de la cuota.
        $cliente = $this->clienteConCuota('Cliente Dos Entradas', 80, '2026-10-20', ['Crédito de ventas']);

        Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'amount' => 540,
            'amount_paid' => 540,
            'date' => '2026-10-05',
            'invoice_number' => 'INV-VENTA',
        ]);

        $this->cobro($cliente, 80, '2026-10-06');

        $fila = app(CreditsMonthSummary::class)->collectedByCredit('2026-10-01', '2026-10-31')[0];

        $this->assertSame(80.0, $fila['amount']);
        $this->assertSame([$cliente->full_name], [$fila['customer']]);
    }

    public function test_si_en_caja_entro_mas_de_lo_aplicado_el_informe_muestra_la_caja(): void
    {
        // Caso reportado: entraron 110 por la cancelación y al crédito se aplicaron 90.
        $cliente = $this->clienteConCuota('Cliente Caja 110', 90, '2026-10-20', ['Créditos Cancelados']);

        $this->cobro($cliente, 110, '2026-10-12', aplicado: 90);

        $fila = collect(app(CreditsMonthSummary::class)->collected('2026-10-01', '2026-10-31'))
            ->firstWhere('tag', 'Créditos Cancelados');

        $this->assertSame(110.0, $fila['amount']);
    }

    public function test_un_cliente_sin_credito_no_entra_a_la_cobranza(): void
    {
        $sinCredito = Customer::factory()->create(['full_name' => 'Solo Contado']);

        Inflow::factory()->create([
            'customer_id' => $sinCredito->id,
            'amount' => 540,
            'amount_paid' => 540,
            'date' => '2026-10-06',
            'invoice_number' => 'INV-SIN-CREDITO',
        ]);

        $this->assertSame([], app(CreditsMonthSummary::class)->collectedByCredit('2026-10-01', '2026-10-31'));
    }

    public function test_un_ingreso_marcado_como_credito_cuenta_aunque_el_pago_sea_otro_dia(): void
    {
        $cliente = $this->clienteConCuota('Cliente Marcado', 80, '2026-10-20', ['Crédito de ventas']);

        Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'amount' => 80,
            'amount_paid' => 80,
            'date' => '2026-10-03',
            'charge_type' => 'credito',
            'invoice_number' => 'INV-MARCADO',
        ]);

        $this->cobro($cliente, 80, '2026-10-20');

        $fila = collect(app(CreditsMonthSummary::class)->collected('2026-10-01', '2026-10-31'))
            ->firstWhere('tag', 'Crédito de ventas');

        $this->assertSame(160.0, $fila['amount']);
    }

    public function test_la_cobranza_por_credito_usa_la_caja_y_cuenta_las_cuotas(): void
    {
        // Caso real: en caja entraron 110 y al crédito se aplicaron 90 (una cuota).
        $cliente = $this->clienteConCuota('Cliente Caja 110', 90, '2026-10-20', ['Créditos Cancelados']);
        $credito = $cliente->credits()->first();

        // La cuota queda pagada ese día (es lo que se cuenta).
        $credito->installments()->update([
            'status' => 'paid',
            'paid_at' => '2026-10-12',
            'remaining_balance' => 0,
        ]);

        $credito->paymentHistories()->create([
            'amount' => 90,
            'payment_method' => 'cash',
            'payment_date' => '2026-10-12',
            'previous_balance' => 90,
            'new_balance' => 0,
        ]);

        Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'amount' => 110,
            'amount_paid' => 110,
            'date' => '2026-10-12',
            'invoice_number' => 'INV-CAJA-110',
        ]);

        $fila = app(CreditsMonthSummary::class)->collectedByCredit('2026-10-01', '2026-10-31')[0];

        // El monto es el de caja; la cantidad es la de cuotas pagadas.
        $this->assertSame(110.0, $fila['amount']);
        $this->assertSame(1, $fila['installments']);
        $this->assertSame([$cliente->full_name], array_column([['n' => $fila['customer']]], 'n'));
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
        $cliente = $this->clienteConCuota('Cliente Visible', 120, '2026-10-10', ['Crédito de ventas']);

        // Un cobro en el rango: sin movimiento, el widget de cobranza sale vacío y no
        // hay fila de Total que mostrar.
        $this->cobro($cliente, 60, '2026-10-10');

        $filtros = ['pageFilters' => ['startDate' => '2026-10-01', 'endDate' => '2026-10-31']];

        Livewire::test(CreditsDueWidget::class, $filtros)
            ->assertOk()
            // El título traducido, no el nombre de la clase.
            ->assertSee(__('ui.widgets.due_by_tag'))
            ->assertDontSee('Credits Due By Tag')
            ->assertSee('Crédito de ventas')
            ->assertSee('Total');

        Livewire::test(CreditsCollectedWidget::class, $filtros)
            ->assertOk()
            ->assertSee('Total');
    }

    public function test_los_widgets_se_renderizan_sin_filtros(): void
    {
        Livewire::test(CreditsDueWidget::class)->assertOk();
        Livewire::test(CreditsCollectedWidget::class)->assertOk();
    }
}
