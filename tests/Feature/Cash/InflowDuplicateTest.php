<?php

namespace Tests\Feature\Cash;

use App\Filament\Admin\Resources\Administration\Inflows\Pages\CreateInflow;
use App\Filament\Admin\Resources\Administration\Inflows\Pages\EditInflow;
use App\Models\Customer;
use App\Models\Inflow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Ingresos: la factura repetida (misma fecha, cliente y número) no se carga dos veces.
 */
class InflowDuplicateTest extends TestCase
{
    use DatabaseTransactions;

    private function cliente(): Customer
    {
        return Customer::factory()->create(['full_name' => 'María López']);
    }

    private function ingreso(Customer $cliente, array $cambios = []): Inflow
    {
        return Inflow::factory()->create(array_merge([
            'invoice_number' => 'FAC-100',
            'date' => '2026-12-01',
            'customer_id' => $cliente->id,
            'payment_status' => 'paid',
            'amount_paid' => 100,
        ], $cambios));
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(Customer $cliente, array $cambios = []): array
    {
        return array_merge([
            'invoice_number' => 'FAC-100',
            'date' => '2026-12-01',
            'customer_id' => $cliente->id,
            'amount' => 100,
            'amount_paid' => 100,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ], $cambios);
    }

    public function test_detecta_la_factura_igual(): void
    {
        $cliente = $this->cliente();
        $this->ingreso($cliente);

        $this->assertNotNull(Inflow::duplicateOf($this->datos($cliente)));
    }

    public function test_el_numero_se_compara_sin_mayusculas(): void
    {
        $cliente = $this->cliente();
        $this->ingreso($cliente, ['invoice_number' => 'fac-100']);

        $this->assertNotNull(Inflow::duplicateOf($this->datos($cliente)));
    }

    public function test_otro_cliente_con_el_mismo_numero_si_se_permite(): void
    {
        $primero = $this->cliente();
        $segundo = Customer::factory()->create();
        $this->ingreso($primero);

        $this->assertNull(Inflow::duplicateOf($this->datos($segundo)));
    }

    public function test_otra_fecha_con_el_mismo_numero_si_se_permite(): void
    {
        $cliente = $this->cliente();
        $this->ingreso($cliente);

        $this->assertNull(Inflow::duplicateOf($this->datos($cliente, ['date' => '2026-12-02'])));
    }

    public function test_una_factura_repetida_avisa_y_no_se_crea(): void
    {
        $cliente = $this->cliente();
        $this->ingreso($cliente);

        Livewire::actingAs($this->admin())
            ->test(CreateInflow::class)
            ->fillForm($this->datos($cliente))
            ->call('create')
            ->assertNotified(__('ui.inflows.duplicate_title'));

        $this->assertSame(1, Inflow::query()->where('invoice_number', 'FAC-100')->count());
    }

    public function test_editar_un_ingreso_no_lo_compara_consigo_mismo(): void
    {
        $cliente = $this->cliente();
        $ingreso = $this->ingreso($cliente);

        Livewire::actingAs($this->admin())
            ->test(EditInflow::class, ['record' => $ingreso->getRouteKey()])
            ->fillForm($this->datos($cliente, ['amount' => 150, 'amount_paid' => 150]))
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('150.00', $ingreso->fresh()->amount);
    }

    public function test_editar_hacia_una_factura_repetida_se_bloquea(): void
    {
        $cliente = $this->cliente();
        $primero = $this->ingreso($cliente);
        $segundo = $this->ingreso($cliente, ['invoice_number' => 'FAC-200']);

        Livewire::actingAs($this->admin())
            ->test(EditInflow::class, ['record' => $segundo->getRouteKey()])
            ->fillForm($this->datos($cliente))
            ->call('save')
            ->assertNotified(__('ui.inflows.duplicate_title'));

        $this->assertSame('FAC-200', $segundo->fresh()->invoice_number);
        $this->assertNotNull($primero->fresh());
    }
}
