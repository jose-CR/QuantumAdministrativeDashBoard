<?php

namespace Tests\Feature\Credits;

use App\Filament\Admin\Resources\Client\Customers\Pages\ViewCustomer;
use App\Filament\Admin\Resources\Credits\Loans\Pages\CreateLoans;
use App\Models\Article;
use App\Models\Category;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Employee;
use App\Support\Salespeople;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * El vendedor del crédito: se elige de la lista de empleados vendedores, se guarda
 * como texto (igual que en caja) y se ve en el resumen del cliente.
 */
class CreditSalespersonTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());

        filament()->setCurrentPanel(filament()->getPanel('admin'));
    }

    private function vendedor(string $nombre = 'Ana Beltrán', string $codigo = 'VEN-0001'): Employee
    {
        return Employee::query()->create([
            'code' => $codigo,
            'name' => $nombre,
            'job_title' => 'vendedor',
            'status' => Employee::STATUS_ACTIVE,
        ]);
    }

    public function test_la_lista_de_vendedores_sale_de_los_empleados(): void
    {
        $this->vendedor('Ana Beltrán', 'VEN-0001');
        $this->vendedor('Carlos Ruiz', 'VEN-0002');

        $opciones = Salespeople::all();

        $this->assertArrayHasKey('Ana Beltrán', $opciones);
        $this->assertArrayHasKey('Carlos Ruiz', $opciones);
    }

    public function test_el_formulario_de_credito_tiene_el_campo_vendedor(): void
    {
        $this->vendedor();

        Livewire::test(CreateLoans::class)
            ->assertFormFieldExists('salesperson');
    }

    public function test_el_credito_guarda_quien_lo_vendio(): void
    {
        $this->vendedor();
        $cliente = Customer::factory()->create();

        $articulo = Article::query()->create([
            'category_id' => Category::factory()->create()->id,
            'name' => 'Batería de litio 60V',
            'tracking' => Article::TRACKING_NONE,
            'cash_price' => 1000,
            'stock' => 5,
        ]);

        Livewire::test(CreateLoans::class)
            ->fillForm([
                'customer_id' => $cliente->id,
                'items' => [
                    [
                        'item_type' => Article::class,
                        'item_id' => $articulo->id,
                        'price' => 1000,
                        'quantity' => 1,
                    ],
                ],
                'initial_amount' => 1000,
                'down_payment' => 100,
                'installments' => 3,
                'interest_type' => 'auto',
                'installment_amount' => 300,
                'periodicity' => 'monthly',
                'start_date' => today()->toDateString(),
                'payment_day' => 1,
                'salesperson' => 'Ana Beltrán',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $credito = Credit::query()->latest('id')->firstOrFail();

        $this->assertSame('Ana Beltrán', $credito->salesperson);
    }

    public function test_el_resumen_del_cliente_muestra_el_vendedor(): void
    {
        $this->vendedor();
        $cliente = Customer::factory()->create();

        $cliente->credits()->create([
            'initial_amount' => 1000,
            'down_payment' => 100,
            'financed_amount' => 900,
            'installments' => 3,
            'installment_amount' => 300,
            'total_amount' => 900,
            'pending_balance' => 900,
            'start_date' => today()->toDateString(),
            'payment_day' => 1,
            'status' => 'active',
            'salesperson' => 'Ana Beltrán',
        ]);

        Livewire::test(ViewCustomer::class, ['record' => $cliente->getKey()])
            ->assertOk()
            ->assertSee('Vendedor')
            ->assertSee('Ana Beltrán');
    }
}
