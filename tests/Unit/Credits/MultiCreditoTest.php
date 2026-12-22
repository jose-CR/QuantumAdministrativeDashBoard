<?php

namespace Tests\Unit\Credits;

use App\Filament\Admin\Actions\PayInstallmentAction;
use App\Filament\Admin\Actions\RefinanceCreditAction;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Installment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use ReflectionMethod;
use Tests\TestCase;

class MultiCreditoTest extends TestCase
{
    use DatabaseTransactions;

    private function clienteConCreditosActivos(int $activos = 2, int $cuotasPorCredito = 2): Customer
    {
        $cliente = Customer::factory()->create();

        for ($i = 0; $i < $activos; $i++) {
            $credito = Credit::factory()->create([
                'customer_id' => $cliente->id,
                'status' => 'active',
                'pending_balance' => 1000,
            ]);

            for ($n = 1; $n <= $cuotasPorCredito; $n++) {
                Installment::factory()->create([
                    'credit_id' => $credito->id,
                    'number' => $n,
                    'status' => 'pending',
                    'remaining_balance' => 500,
                ]);
            }
        }

        return $cliente->refresh();
    }

    public function test_active_credits_devuelve_todos_los_activos_ordenados(): void
    {
        $cliente = $this->clienteConCreditosActivos(activos: 2);

        // Un tercero ya completado no debe aparecer.
        Credit::factory()->create([
            'customer_id' => $cliente->id,
            'status' => 'completed',
            'pending_balance' => 0,
        ]);

        $ids = $cliente->activeCredits()->pluck('id')->all();

        $this->assertCount(2, $ids);
        $this->assertSame($ids, collect($ids)->sort()->values()->all());
    }

    public function test_active_credit_devuelve_el_mas_reciente_de_forma_determinista(): void
    {
        $cliente = $this->clienteConCreditosActivos(activos: 2);

        $activos = $cliente->activeCredits()->pluck('id')->all();
        $esperado = max($activos);

        $this->assertSame($esperado, $cliente->activeCredit->id);
    }

    public function test_pagar_cuota_ofrece_las_cuotas_de_todos_los_creditos_activos(): void
    {
        $cliente = $this->clienteConCreditosActivos(activos: 2, cuotasPorCredito: 2);

        $impagas = PayInstallmentAction::unpaidInstallmentsFor($cliente);

        $this->assertCount(4, $impagas);
        $this->assertCount(2, $impagas->pluck('credit_id')->unique());

        // La cuota elegida se resuelve al crédito correcto.
        $primera = $impagas->first();

        $this->assertSame(
            $primera->credit_id,
            PayInstallmentAction::creditForInstallment($primera->id)->id
        );
    }

    public function test_pagar_cuota_sobre_un_credito_solo_ofrece_sus_cuotas(): void
    {
        $cliente = $this->clienteConCreditosActivos(activos: 2, cuotasPorCredito: 1);

        $credito = $cliente->activeCredits()->first();

        $impagas = PayInstallmentAction::unpaidInstallmentsFor($credito);

        $this->assertCount(1, $impagas);
        $this->assertSame($credito->id, $impagas->first()->credit_id);
    }

    public function test_refinanciar_lista_todos_los_refinanciables(): void
    {
        $cliente = $this->clienteConCreditosActivos(activos: 2);

        $refinanciables = $this->refinanciables($cliente);

        $this->assertCount(2, $refinanciables);
    }

    public function test_refinanciar_descarta_completados_y_sin_saldo(): void
    {
        $cliente = $this->clienteConCreditosActivos(activos: 1);

        Credit::factory()->create([
            'customer_id' => $cliente->id,
            'status' => 'completed',
            'pending_balance' => 100,
        ]);

        Credit::factory()->create([
            'customer_id' => $cliente->id,
            'status' => 'active',
            'pending_balance' => 0,
        ]);

        $refinanciables = $this->refinanciables($cliente);

        $this->assertCount(1, $refinanciables);
    }

    /**
     * `refinanciables` es un método protegido de la acción; se invoca por reflexión
     * porque es lo que decide si el selector de crédito aparece o no.
     */
    private function refinanciables(Customer $cliente): \Illuminate\Support\Collection
    {
        $metodo = new ReflectionMethod(RefinanceCreditAction::class, 'refinanciables');

        return $metodo->invoke(RefinanceCreditAction::make(), $cliente);
    }
}
