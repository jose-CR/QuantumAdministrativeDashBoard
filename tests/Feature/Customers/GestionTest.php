<?php

namespace Tests\Feature\Customers;

use App\Filament\Admin\Resources\Client\Customers\Pages\ViewCustomer;
use App\Filament\Admin\Resources\Client\Gestiones\GestionResource;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Gestion;
use App\Services\Customers\RegisterGestionService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Gestiones de cobranza del cliente.
 *
 * Crear se hace desde la ficha (solo el comentario: el teléfono es el del cliente y
 * la persona sale de los vendedores). La historia es el listado de gestiones del
 * cliente, donde se edita y se borra.
 */
class GestionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());

        filament()->setCurrentPanel(filament()->getPanel('admin'));
    }

    /**
     * Cliente con crédito activo: es donde viven los dos botones.
     */
    private function clienteConCreditoActivo(string $telefono = '7777-1234'): Customer
    {
        $cliente = Customer::factory()->create([
            'full_name' => 'María Gestión',
            'phone_primary' => $telefono,
        ]);

        $cliente->credits()->create([
            'initial_amount' => 500,
            'financed_amount' => 500,
            'installments' => 2,
            'installment_amount' => 250,
            'total_amount' => 500,
            'pending_balance' => 500,
            'start_date' => today()->toDateString(),
            'payment_day' => 1,
            'status' => 'active',
        ]);

        return $cliente;
    }

    private function vendedor(string $nombre = 'Ana Beltrán'): Employee
    {
        return Employee::query()->create([
            'code' => 'VEN-0001',
            'name' => $nombre,
            'job_title' => 'vendedor',
            'status' => Employee::STATUS_ACTIVE,
        ]);
    }

    public function test_la_ficha_muestra_los_dos_botones_de_gestion(): void
    {
        $cliente = $this->clienteConCreditoActivo();

        Livewire::test(ViewCustomer::class, ['record' => $cliente->getKey()])
            ->assertOk()
            ->assertSee(__('ui.gestion.new'))
            ->assertSee(__('ui.gestion.history'));
    }

    public function test_la_gestion_guarda_comentario_telefono_del_cliente_persona_y_fecha(): void
    {
        $cliente = $this->clienteConCreditoActivo('7777-1234');
        $this->vendedor('Ana Beltrán');

        Livewire::test(ViewCustomer::class, ['record' => $cliente->getKey()])
            ->callAction(TestAction::make('nuevaGestion')->schemaComponent(), [
                'persona' => 'Ana Beltrán',
                'comentario' => 'Se le llamó, prometió pagar el viernes.',
            ])
            ->assertHasNoActionErrors();

        $gestion = Gestion::query()->where('customer_id', $cliente->id)->sole();

        $this->assertSame('Se le llamó, prometió pagar el viernes.', $gestion->comentario);
        // El teléfono no se pregunta: es el del cliente.
        $this->assertSame('7777-1234', $gestion->numero_telefono);
        $this->assertSame('Ana Beltrán', $gestion->persona);
        // La fecha y hora salen del registro.
        $this->assertNotNull($gestion->created_at);
        $this->assertSame(today()->toDateString(), $gestion->created_at->toDateString());
    }

    public function test_el_comentario_es_obligatorio(): void
    {
        $cliente = $this->clienteConCreditoActivo();
        $this->vendedor();

        Livewire::test(ViewCustomer::class, ['record' => $cliente->getKey()])
            ->callAction(TestAction::make('nuevaGestion')->schemaComponent(), ['persona' => 'Ana Beltrán', 'comentario' => ''])
            ->assertHasActionErrors(['comentario']);

        $this->assertSame(0, Gestion::query()->count());
    }


    public function test_una_gestion_toma_el_telefono_del_cliente(): void
    {
        $cliente = Customer::factory()->create([
            'full_name' => 'Cliente Con Teléfono',
            'phone_primary' => '2222-3333',
        ]);

        $gestion = app(RegisterGestionService::class)->execute(
            $cliente,
            'Ana Beltrán',
            'Llamada de seguimiento.',
        );

        $this->assertSame('2222-3333', $gestion->numero_telefono);
        $this->assertSame($cliente->id, $gestion->customer_id);
    }

    public function test_sin_telefono_del_cliente_no_se_registra_la_gestion(): void
    {
        $cliente = Customer::factory()->create([
            'full_name' => 'Cliente Sin Teléfono',
            'phone_primary' => null,
        ]);

        $this->expectException(\App\Exceptions\BusinessRuleException::class);

        app(RegisterGestionService::class)->execute($cliente, 'Ana Beltrán', 'Intento sin número.');
    }

    public function test_la_historia_muestra_solo_las_gestiones_de_ese_cliente(): void
    {
        $cliente = $this->clienteConCreditoActivo();
        $otro = Customer::factory()->create(['full_name' => 'Otro Cliente']);

        Gestion::factory()->create([
            'customer_id' => $cliente->id,
            'persona' => 'Ana Beltrán',
            'comentario' => 'Gestión de María',
        ]);
        Gestion::factory()->create([
            'customer_id' => $otro->id,
            'persona' => 'Carlos Ruiz',
            'comentario' => 'Gestión de otro cliente',
        ]);

        $this->get(GestionResource::getUrl('index', ['customer' => $cliente->id]))
            ->assertOk()
            ->assertSee('Gestión de María')
            ->assertDontSee('Gestión de otro cliente');
    }

    public function test_la_gestion_se_puede_editar_y_borrar(): void
    {
        $cliente = $this->clienteConCreditoActivo();
        $gestion = Gestion::factory()->create([
            'customer_id' => $cliente->id,
            'persona' => 'Ana Beltrán',
            'comentario' => 'Comentario original',
        ]);

        Livewire::test(\App\Filament\Admin\Resources\Client\Gestiones\Pages\EditGestiones::class, [
            'record' => $gestion->getRouteKey(),
        ])
            ->fillForm(['comentario' => 'Comentario corregido'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Comentario corregido', $gestion->fresh()->comentario);

        $gestion->delete();

        $this->assertDatabaseMissing('gestiones', ['id' => $gestion->id]);
    }


    public function test_sin_permiso_los_botones_no_aparecen(): void
    {
        $cliente = $this->clienteConCreditoActivo();

        // Rol a medida: ve la ficha del cliente pero no tiene los dos permisos de
        // los botones (los permisos de rol no se quitan al usuario, se quitan al rol).
        $rol = \Spatie\Permission\Models\Role::query()->firstOrCreate([
            'name' => 'sin_gestiones',
            'guard_name' => 'web',
        ]);
        $rol->syncPermissions([
            'ViewAny:Customer',
            'View:Customer',
            'ViewAny:Gestion',
        ]);

        $operador = \App\Models\User::factory()->create();
        $operador->assignRole($rol);

        Livewire::actingAs($operador)
            ->test(ViewCustomer::class, ['record' => $cliente->getKey()])
            ->assertOk()
            // «Historial» no se usa como texto único: la ficha ya tiene secciones con
            // esa palabra (historial de pagos). El botón nuevo sí es inconfundible.
            ->assertDontSee(__('ui.gestion.new'));
    }

    public function test_el_boton_de_historial_lleva_a_las_gestiones_del_cliente(): void
    {
        $cliente = $this->clienteConCreditoActivo();

        $accion = \App\Filament\Admin\Actions\GestionHistoryAction::make()->record($cliente);

        $this->assertStringContainsString(
            'customer=' . $cliente->id,
            $accion->getUrl(),
        );
    }

    public function test_borrar_el_cliente_se_lleva_sus_gestiones(): void
    {
        // Sin créditos: un cliente con historial no se puede borrar (regla del modelo),
        // así que la cascada se comprueba en uno que sí se puede eliminar.
        $cliente = Customer::factory()->create();
        Gestion::factory()->create(['customer_id' => $cliente->id]);

        $cliente->delete();

        $this->assertSame(0, Gestion::query()->count());
    }
}
