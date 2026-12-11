<?php

namespace Tests\Feature\Credits;

use App\Filament\Admin\Resources\Credits\Loans\Pages\CreateLoans;
use App\Filament\Admin\Resources\Credits\Loans\Pages\EditLoans;
use App\Models\Article;
use App\Models\Credit;
use App\Models\Customer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cuando una regla de negocio corta el guardado, el usuario TIENE que verla.
 *
 * El servicio habla de `installment_amount`; si el panel manda esa clave sin el
 * prefijo `data.`, Filament no la pinta y el formulario se queda mudo: se pulsa
 * Guardar y no pasa nada. Eso fue lo que pasó con el crédito del cliente 78
 * (60 cuotas de 200 sobre 4.000 financiados).
 */
class AlertaDeReglaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_la_regla_de_las_cuotas_se_ve_en_el_campo_de_la_cuota(): void
    {
        $this->actingAs($this->admin());

        $cliente = Customer::factory()->create();
        $credito = Credit::factory()->create([
            'customer_id' => $cliente->id,
            'initial_amount' => 4500,
            'down_payment' => 500,
            'financed_amount' => 4000,
            'installments' => 60,
            'installment_amount' => 200,
            'interest_type' => 'auto',
            'interest_rate' => 3.33,
            'total_amount' => 12000,
            'total_interest' => 8000,
            'pending_balance' => 4000,
            'periodicity' => 'monthly',
            'payment_day' => 28,
            'start_date' => '2026-10-07',
            'status' => 'active',
        ]);

        $articulo = Article::factory()->create(['cash_price' => 4500]);
        $credito->items()->create([
            'item_type' => Article::class,
            'item_id' => $articulo->id,
            'quantity' => 1,
            'price' => 4500,
        ]);

        Livewire::test(EditLoans::class, ['record' => $credito->getRouteKey()])
            ->fillForm(['down_payment' => 1000])
            ->call('save')
            ->assertHasFormErrors(['installment_amount']);

        $this->assertSame(
            '500.00',
            number_format((float) $credito->fresh()->down_payment, 2, '.', ''),
            'El crédito no debía guardarse: la regla tenía que cortarlo.',
        );
    }

    public function test_el_alta_tambien_muestra_la_regla(): void
    {
        $this->actingAs($this->admin());

        $cliente = Customer::factory()->create();
        $articulo = Article::factory()->create(['cash_price' => 4500]);

        Livewire::test(CreateLoans::class)
            ->fillForm([
                'customer_id' => $cliente->id,
                'items' => [
                    [
                        'item_type' => Article::class,
                        'item_id' => $articulo->id,
                        'quantity' => 1,
                        'price' => 4500,
                    ],
                ],
                'initial_amount' => 4500,
                'down_payment' => 1000,
                'installments' => 60,
                'interest_type' => 'auto',
                'installment_amount' => 200,
                'periodicity' => 'monthly',
                'payment_day' => 28,
                'start_date' => '2026-10-07',
            ])
            ->call('create')
            ->assertHasFormErrors(['installment_amount']);

        $this->assertSame(
            0,
            Credit::query()->where('customer_id', $cliente->id)->count(),
            'No debía crearse el crédito.',
        );
    }
}
