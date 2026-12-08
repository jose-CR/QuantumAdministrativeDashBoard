<?php

namespace Tests\Feature\Credits;

use App\Filament\Admin\Resources\Credits\Loans\Pages\ListLoans;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Article;
use App\Models\ArticleUnit;
use App\Models\Category;
use App\Models\Installment;
use App\Services\Credits\ReturnCreditService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Devolución del bien: el crédito queda «Devuelto» en el historial, con las cuotas
 * impagas canceladas y el saldo en cero. Nada se borra.
 */
class ReturnCreditTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());

        filament()->setCurrentPanel(filament()->getPanel('admin'));
    }

    private function creditoConCuotas(Customer $cliente, int $pagadas = 1): Credit
    {
        $credito = Credit::factory()->create([
            'customer_id' => $cliente->id,
            'status' => 'active',
            'installments' => 3,
            'installment_amount' => 100,
            'total_amount' => 300,
            'pending_balance' => 300,
        ]);

        for ($numero = 1; $numero <= 3; $numero++) {
            $estaPagada = $numero <= $pagadas;

            $credito->installments()->create([
                'number' => $numero,
                'amount' => 100,
                'remaining_balance' => $estaPagada ? 0 : 100,
                'due_date' => today()->subMonths(3 - $numero)->toDateString(),
                'status' => $estaPagada ? 'paid' : 'pending',
                'paid_at' => $estaPagada ? now() : null,
            ]);
        }

        return $credito;
    }

    public function test_la_devolucion_deja_el_credito_devuelto_y_las_impagas_canceladas(): void
    {
        $cliente = Customer::factory()->create();
        $credito = $this->creditoConCuotas($cliente, pagadas: 1);

        app(ReturnCreditService::class)->execute($credito, '2026-12-01', 'Falla del motor');

        $credito->refresh();

        $this->assertSame('returned', $credito->status);
        $this->assertSame('2026-12-01', $credito->returned_at->toDateString());
        $this->assertSame('Falla del motor', $credito->return_reason);
        $this->assertSame('0.00', $credito->pending_balance);

        // La cuota pagada queda como estaba: ese dinero entró.
        $this->assertSame('paid', $credito->installments()->where('number', 1)->value('status'));

        // Las impagas se cancelan y no dejan saldo.
        $this->assertSame(
            2,
            $credito->installments()->where('status', 'cancelled')->count(),
        );

        // Lo que quedó sin pagar se guarda: 2 cuotas de 100.
        $this->assertSame(2, (int) $credito->return_unpaid_installments);
        $this->assertSame('200.00', $credito->return_unpaid_amount);
        $this->assertSame(
            '0.00',
            number_format((float) $credito->installments()->sum('remaining_balance'), 2, '.', ''),
        );
    }

    public function test_el_credito_devuelto_no_cuenta_como_vencido_ni_como_activo(): void
    {
        $cliente = Customer::factory()->create();
        $credito = $this->creditoConCuotas($cliente, pagadas: 0);

        // Antes de devolverlo estaba vencido.
        $this->assertTrue(Credit::query()->overdue()->whereKey($credito->id)->exists());

        app(ReturnCreditService::class)->execute($credito);

        $this->assertFalse(Credit::query()->overdue()->whereKey($credito->id)->exists());
        $this->assertNull($cliente->fresh()->activeCredit);
    }

    public function test_la_unidad_devuelta_vuelve_a_estar_disponible(): void
    {
        $cliente = Customer::factory()->create();
        $credito = $this->creditoConCuotas($cliente);

        $unidad = ArticleUnit::factory()->create(['status' => 'sold']);
        $credito->items()->create([
            'item_type' => ArticleUnit::class,
            'item_id' => $unidad->id,
            'price' => 900,
            'quantity' => 1,
        ]);

        app(ReturnCreditService::class)->execute($credito);

        $this->assertSame('available', $unidad->fresh()->status);
    }

    public function test_el_stock_de_un_articulo_por_cantidad_se_repone_una_sola_vez(): void
    {
        $cliente = Customer::factory()->create();
        $credito = $this->creditoConCuotas($cliente);

        $articulo = Article::query()->create([
            'category_id' => Category::factory()->create()->id,
            'name' => 'Batería 60V',
            'tracking' => Article::TRACKING_NONE,
            'cash_price' => 100,
            'stock' => 10,
        ]);

        $credito->items()->create([
            'item_type' => Article::class,
            'item_id' => $articulo->id,
            'price' => 100,
            'quantity' => 2,
        ]);

        // Al entrar al crédito salieron 2 del stock.
        $this->assertSame(8, (int) $articulo->fresh()->stock);

        app(ReturnCreditService::class)->execute($credito);

        $this->assertSame(10, (int) $articulo->fresh()->stock);

        // Si después se borra el crédito devuelto, el stock no se suma otra vez.
        $credito->items()->get()->each(fn ($item) => $item->delete());

        $this->assertSame(10, (int) $articulo->fresh()->stock);
    }

    public function test_un_credito_ya_cerrado_no_se_puede_devolver(): void
    {
        $cliente = Customer::factory()->create();
        $credito = $this->creditoConCuotas($cliente);
        $credito->update(['status' => 'completed']);

        $this->expectException(\App\Exceptions\BusinessRuleException::class);

        app(ReturnCreditService::class)->execute($credito);
    }

    public function test_la_accion_de_la_tabla_registra_la_devolucion(): void
    {
        $cliente = Customer::factory()->create();
        $credito = $this->creditoConCuotas($cliente);

        Livewire::test(ListLoans::class)
            ->callTableAction('returnCredit', $credito, [
                'returned_at' => '2026-12-05',
                'return_reason' => 'El cliente devolvió la moto',
            ])
            ->assertHasNoTableActionErrors();

        $credito->refresh();

        $this->assertSame('returned', $credito->status);
        $this->assertSame('El cliente devolvió la moto', $credito->return_reason);
    }
}
