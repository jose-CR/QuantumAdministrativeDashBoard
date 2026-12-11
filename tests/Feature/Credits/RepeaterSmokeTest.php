<?php

namespace Tests\Feature\Credits;

use App\Filament\Admin\Clusters\General\Pages\Companies;
use App\Filament\Admin\Resources\Credits\Loans\Pages\CreateLoans;
use App\Models\Article;
use App\Models\Customer;
use App\Support\Credits\CreditFingerprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Reproduce el error «getStateSnapshot() on null» al abrir los formularios con repeater.
 */
class RepeaterSmokeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_abre_crear_credito(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateLoans::class)->assertOk();
    }

    public function test_abre_crear_credito_desde_la_ficha_del_cliente(): void
    {
        $this->actingAs($this->admin());

        $cliente = Customer::factory()->create(['full_name' => 'Cliente Con Ficha']);
        $credito = \App\Models\Credit::factory()->create(['customer_id' => $cliente->id]);
        $credito->installments()->create([
            'number' => 1,
            'amount' => 100,
            'remaining_balance' => 100,
            'due_date' => '2026-12-10',
            'status' => 'pending',
        ]);

        // Así se llega desde el botón «Crear crédito» de la ficha: ?customer=ID
        Livewire::withQueryParams(['customer' => $cliente->id])
            ->test(CreateLoans::class)
            ->assertOk();
    }

    public function test_agregar_un_bien_no_rompe_el_formulario(): void
    {
        $this->actingAs($this->admin());

        $cliente = Customer::factory()->create(['full_name' => 'Cliente Agrega Bien']);
        $articulo = Article::factory()->create(['cash_price' => 900]);

        // El navegador agrega el ítem con una clave uuid y el repetidor era `live()`:
        // el servidor re-renderizaba con claves nuevas y sin esquema para ellas.
        Livewire::test(CreateLoans::class)
            ->fillForm(['customer_id' => $cliente->id])
            ->fillForm([
                'items' => [
                    'a1b2c3d4-0000-4000-8000-000000000001' => [
                        'item_type' => Article::class,
                        'item_id' => $articulo->id,
                        'quantity' => 1,
                        'price' => 900,
                    ],
                ],
            ])
            ->assertOk();
    }

    public function test_abre_empresas(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Companies::class)->assertOk();
    }

    public function test_crea_credito_a_cliente_nuevo(): void
    {
        $this->actingAs($this->admin());

        $cliente = Customer::factory()->create(['full_name' => 'Cliente Nuevo Crédito']);

        $articulo = Article::factory()->create(['cash_price' => 1000]);

        Livewire::test(CreateLoans::class)
            ->fillForm([
                'customer_id' => $cliente->id,
                'items' => [
                    [
                        'item_type' => Article::class,
                        'item_id' => $articulo->id,
                        'quantity' => 1,
                        'price' => 1000,
                    ],
                ],
                'initial_amount' => 1000,
                'down_payment' => 100,
                'installments' => 12,
                'interest_type' => 'auto',
                'installment_amount' => 75,
                'periodicity' => 'monthly',
                'payment_day' => 5,
                'start_date' => '2026-12-01',
                'status' => 'active',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $credito = \App\Models\Credit::query()->where('customer_id', $cliente->id)->first();

        $this->assertNotNull($credito, 'El crédito no se creó');
        $this->assertTrue(CreditFingerprint::has($credito), 'El crédito quedó sin huella');
        $this->assertTrue(CreditFingerprint::verify($credito), 'La huella no coincide');
    }
}
