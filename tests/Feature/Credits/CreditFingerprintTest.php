<?php

namespace Tests\Feature\Credits;

use App\Filament\Admin\Resources\Client\Customers\Pages\ViewCustomer;
use App\Filament\Admin\Resources\Client\Customers\RelationManagers\CreditsRelationManager;
use App\Models\Credit;
use App\Models\Customer;
use App\Support\Credits\CreditFingerprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Huella digital del crédito.
 *
 * Se sella al crear el crédito, detecta cambios hechos por fuera de la aplicación y
 * no se rompe con los movimientos normales (pagos, estado).
 */
class CreditFingerprintTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());

        filament()->setCurrentPanel(filament()->getPanel('admin'));
    }

    private function credito(): Credit
    {
        return Credit::factory()->create([
            'customer_id' => Customer::factory()->create()->id,
            'status' => 'active',
            'initial_amount' => 1200,
            'down_payment' => 200,
            'financed_amount' => 1000,
            'installments' => 10,
            'installment_amount' => 100,
            'total_amount' => 1000,
            'pending_balance' => 1000,
            'start_date' => '2026-05-04',
            'payment_day' => 4,
        ]);
    }

    public function test_al_crear_el_credito_se_sella_solo(): void
    {
        $credito = $this->credito();

        $this->assertNotNull($credito->huella);
        $this->assertSame(64, strlen((string) $credito->huella));
        $this->assertTrue(CreditFingerprint::verify($credito->fresh()));
    }

    public function test_la_huella_detecta_un_cambio_hecho_por_fuera(): void
    {
        $credito = $this->credito();

        // Escritura directa a la base, sin pasar por el modelo: es lo que haría
        // alguien que "arregla" un monto a mano.
        DB::table('credits')->where('id', $credito->id)->update(['financed_amount' => 500]);

        $this->assertFalse(CreditFingerprint::verify($credito->fresh()));
    }

    public function test_un_pago_normal_no_rompe_la_huella(): void
    {
        $credito = $this->credito();
        $huellaOriginal = $credito->huella;

        // Pagar mueve saldo y estado, que NO forman parte de la huella.
        $credito->update(['pending_balance' => 900, 'status' => 'active']);

        $this->assertSame($huellaOriginal, $credito->fresh()->huella);
        $this->assertTrue(CreditFingerprint::verify($credito->fresh()));
    }

    public function test_corregir_un_monto_desde_el_panel_regenera_la_huella(): void
    {
        $credito = $this->credito();

        // Edición por el modelo (lo que hace el panel): es legítima.
        $credito->update(['financed_amount' => 1100]);

        $this->assertTrue(CreditFingerprint::verify($credito->fresh()));
    }

    public function test_el_boton_crear_huella_aparece_solo_sin_huella(): void
    {
        $credito = $this->credito();

        // Un crédito viejo: se borra la huella como si nunca se hubiera sellado.
        // La fecha se pone al día para que la fila salga en la primera página de la
        // tabla (ordena por fecha de inicio) y la acción se pueda encontrar.
        DB::table('credits')->where('id', $credito->id)->update([
            'huella' => null,
            'start_date' => today()->toDateString(),
        ]);
        $credito->refresh()->unsetRelation('customer');

        // Se prueba en la tabla de créditos de la ficha del cliente: ahí la fila del
        // crédito siempre está, sin depender de la paginación del listado general.
        $tabla = fn () => Livewire::test(CreditsRelationManager::class, [
            'ownerRecord' => $credito->customer,
            'pageClass' => ViewCustomer::class,
        ]);

        $tabla()
            ->assertTableActionVisible('crearHuella', $credito)
            ->callTableAction('crearHuella', $credito)
            ->assertHasNoTableActionErrors();

        $this->assertNotNull($credito->fresh()->huella);

        // Con la huella creada, el botón ya no se ofrece.
        $tabla()->assertTableActionHidden('crearHuella', $credito->fresh());
    }
}
