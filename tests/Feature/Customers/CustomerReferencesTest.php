<?php

namespace Tests\Feature\Customers;

use App\Filament\Admin\Resources\Client\Customers\Pages\ViewCustomer;
use App\Filament\Admin\Resources\Client\Customers\RelationManagers\ReferencesRelationManager;
use App\Models\Customer;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Las referencias del cliente se cargan desde la ficha (página de solo lectura), así que
 * esa tabla tiene que permitir crear: antes no mostraba el botón.
 */
class CustomerReferencesTest extends TestCase
{
    use DatabaseTransactions;

    private function referencias(Customer $cliente)
    {
        return Livewire::actingAs($this->admin())->test(ReferencesRelationManager::class, [
            'ownerRecord' => $cliente,
            'pageClass' => ViewCustomer::class,
        ]);
    }

    public function test_la_ficha_del_cliente_muestra_el_boton_de_agregar_referencia(): void
    {
        $cliente = Customer::factory()->create();

        $this->referencias($cliente)
            ->assertOk()
            ->assertSee(__('ui.clients.add_reference'));
    }

    public function test_se_puede_crear_una_referencia_desde_la_ficha(): void
    {
        $cliente = Customer::factory()->create();

        // «create» es una acción del encabezado de la TABLA, no de la página.
        $this->referencias($cliente)->callAction(TestAction::make('create')->table(), [
            'full_name' => 'María López',
            'reference_type' => 'family',
            'relationship' => 'hermana',
            'phone' => '7777-1234',
            'occupation' => 'Comerciante',
            'address' => 'Barrio El Centro',
        ])->assertHasNoActionErrors();

        $referencia = $cliente->references()->firstOrFail();

        $this->assertSame('María López', $referencia->full_name);
        $this->assertSame('family', $referencia->reference_type);
        $this->assertSame('hermana', $referencia->relationship);
        $this->assertSame('7777-1234', $referencia->phone);
        $this->assertSame($cliente->id, $referencia->customer_id);
    }

    public function test_la_referencia_exige_nombre_y_telefono(): void
    {
        $cliente = Customer::factory()->create();

        $this->referencias($cliente)
            ->callAction(TestAction::make('create')->table(), ['reference_type' => 'friend'])
            ->assertHasActionErrors(['full_name', 'phone']);

        $this->assertSame(0, $cliente->references()->count());
    }
}
