<?php

namespace Tests\Feature\Credits;

use App\Filament\Admin\Clusters\General\Pages\Companies;
use App\Filament\Admin\Resources\Credits\Loans\Pages\CreateLoans;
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

    public function test_abre_empresas(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Companies::class)->assertOk();
    }

    public function test_crea_credito_a_cliente_nuevo(): void
    {
        $this->actingAs($this->admin());

        $cliente = Customer::factory()->create(['full_name' => 'Cliente Nuevo Crédito']);

        Livewire::test(CreateLoans::class)
            ->fillForm([
                'customer_id' => $cliente->id,
                'initial_amount' => 1000,
                'down_payment' => 100,
                'installments' => 12,
                'start_date' => '2026-12-01',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $credito = \App\Models\Credit::query()->where('customer_id', $cliente->id)->first();

        $this->assertNotNull($credito, 'El crédito no se creó');
        $this->assertTrue(CreditFingerprint::has($credito), 'El crédito quedó sin huella');
        $this->assertTrue(CreditFingerprint::verify($credito), 'La huella no coincide');
    }
}
