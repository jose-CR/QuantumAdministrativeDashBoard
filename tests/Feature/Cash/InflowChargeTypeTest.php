<?php

namespace Tests\Feature\Cash;

use App\Filament\Admin\Resources\Administration\Inflows\Pages\ListInflows;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Inflow;
use App\Models\Outflow;
use App\Support\ChargeTypes;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Caja con vendedor opcional y cobro clasificado.
 *
 * El tipo de cobro es un hecho del momento; el estado del crédito se lee del crédito y
 * no se guarda en el ingreso (no se duplican los pagos de `payment_histories`).
 */
class InflowChargeTypeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Las páginas del panel necesitan el panel activo y un usuario con permiso.
        filament()->setCurrentPanel(filament()->getPanel('admin'));
        $this->actingAs($this->admin());
    }

    public function test_un_ingreso_se_guarda_sin_vendedor(): void
    {
        $ingreso = Inflow::factory()->create([
            'customer_id' => Customer::factory()->create()->id,
            'salesperson' => null,
        ]);

        $this->assertNull($ingreso->fresh()->salesperson);
    }

    public function test_el_cobro_se_clasifica_y_apunta_al_credito(): void
    {
        $cliente = Customer::factory()->create();
        $credito = Credit::factory()->create([
            'customer_id' => $cliente->id,
            'status' => 'active',
        ]);

        $ingreso = Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'salesperson' => null,
            'charge_type' => ChargeTypes::CREDITO,
            'credit_id' => $credito->id,
        ]);

        $ingreso->refresh();

        $this->assertSame(ChargeTypes::CREDITO, $ingreso->charge_type);

        // El estado sale del crédito, no de una columna del ingreso.
        $this->assertSame('active', $ingreso->credit_status);

        $credito->update(['status' => 'completed']);
        $this->assertSame('completed', $ingreso->fresh()->credit_status);
    }

    public function test_solo_los_cobros_de_credito_o_abono_piden_credito(): void
    {
        $this->assertTrue(ChargeTypes::needsCredit(ChargeTypes::CREDITO));
        $this->assertTrue(ChargeTypes::needsCredit(ChargeTypes::ABONO));
        $this->assertFalse(ChargeTypes::needsCredit(ChargeTypes::CONTADO));
        $this->assertFalse(ChargeTypes::needsCredit(ChargeTypes::OTRO));
    }

    public function test_los_tipos_de_cobro_se_traducen(): void
    {
        $this->assertSame(__('ui.charge_types.contado'), ChargeTypes::label(ChargeTypes::CONTADO));
        $this->assertSame(__('ui.charge_types.none'), ChargeTypes::label(null));
        $this->assertCount(4, ChargeTypes::options());
    }

    public function test_la_lista_de_ingresos_muestra_el_estado_del_credito(): void
    {
        $cliente = Customer::factory()->create();
        $credito = Credit::factory()->create(['customer_id' => $cliente->id, 'status' => 'active']);

        $ingreso = Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'salesperson' => null,
            'charge_type' => ChargeTypes::CREDITO,
            'credit_id' => $credito->id,
        ]);

        Livewire::test(ListInflows::class)
            ->loadTable()
            ->assertTableColumnStateSet('credit_id', $credito->id, record: $ingreso)
            ->assertTableColumnStateSet('charge_type', ChargeTypes::CREDITO, record: $ingreso);
    }

    public function test_las_etiquetas_de_egreso_guarda_el_motivo(): void
    {
        $egreso = Outflow::factory()->create();
        $egreso->syncTagsWithType(['combustible', 'repuesto'], 'outflow');

        $this->assertEqualsCanonicalizing(
            ['combustible', 'repuesto'],
            $egreso->fresh()->tagsWithType('outflow')->pluck('name')->all(),
        );
    }
}
