<?php

namespace Tests\Unit\Reports;

use App\Models\Credit;
use App\Models\Customer;
use App\Models\Inflow;
use App\Models\Installment;
use App\Livewire\CustomerStatement;
use App\Services\Reports\AccountStatementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regla if/else del estado de cuenta en la ficha:
 * crédito con saldo → créditos; sin crédito pero con facturas con saldo → facturas
 * pendientes; las dos → dos bloques; nada pendiente → «sin saldo» + historial.
 */
class AccountStatementPanelTest extends TestCase
{
    use DatabaseTransactions;

    private function service(): AccountStatementService
    {
        return app(AccountStatementService::class);
    }

    private function factura(Customer $cliente, float $amount, float $amount_paid, string $numero): Inflow
    {
        // El estado se pasa explícito: con 'paid' + amount_paid 0 el modelo lo
        // completa al total y la factura "pendiente" saldría pagada.
        return Inflow::factory()->create([
            'customer_id' => $cliente->id,
            'invoice_number' => $numero,
            'amount' => $amount,
            'amount_paid' => $amount_paid,
            'payment_status' => 'pending',
        ]);
    }

    private function creditoConSaldo(Customer $cliente, float $saldo): Credit
    {
        $credito = Credit::factory()->create([
            'customer_id' => $cliente->id,
            'status' => 'active',
            'pending_balance' => $saldo,
        ]);

        Installment::factory()->create([
            'credit_id' => $credito->id,
            'number' => 1,
            'status' => 'pending',
            'remaining_balance' => $saldo,
        ]);

        return $credito;
    }

    public function test_cliente_con_credito_con_saldo_muestra_creditos(): void
    {
        $cliente = Customer::factory()->create();
        $this->creditoConSaldo($cliente, 500);

        $datos = $this->service()->panel($cliente);

        $this->assertTrue($datos['tiene_creditos']);
        $this->assertFalse($datos['tiene_facturas']);
        $this->assertFalse($datos['sin_saldo']);
        $this->assertCount(1, $datos['creditos']);
        $this->assertArrayHasKey('facturado', $datos['resumen']);
    }

    public function test_cliente_sin_credito_con_facturas_pendientes(): void
    {
        $cliente = Customer::factory()->create();
        $this->factura($cliente, 100, 0, 'INV-PEND-1');

        $datos = $this->service()->panel($cliente);

        $this->assertTrue($datos['tiene_facturas']);
        $this->assertFalse($datos['tiene_creditos']);
        $this->assertFalse($datos['sin_saldo']);
        $this->assertCount(1, $datos['facturas_pendientes']);
        $this->assertSame('INV-PEND-1', $datos['facturas_pendientes'][0]['numero']);
    }

    public function test_cliente_con_ambos_muestra_los_dos_bloques(): void
    {
        $cliente = Customer::factory()->create();
        $this->creditoConSaldo($cliente, 500);
        $this->factura($cliente, 100, 0, 'INV-PEND-2');

        $datos = $this->service()->panel($cliente);

        $this->assertTrue($datos['tiene_creditos']);
        $this->assertTrue($datos['tiene_facturas']);
        $this->assertFalse($datos['sin_saldo']);
        $this->assertCount(1, $datos['creditos']);
        $this->assertCount(1, $datos['facturas_pendientes']);
    }

    public function test_cliente_sin_nada_pendiente_muestra_sin_saldo_e_historial(): void
    {
        $cliente = Customer::factory()->create();
        $this->factura($cliente, 100, 100, 'INV-PAGADA-1');

        $datos = $this->service()->panel($cliente);

        $this->assertTrue($datos['sin_saldo']);
        $this->assertFalse($datos['tiene_creditos']);
        $this->assertFalse($datos['tiene_facturas']);
        $this->assertCount(1, $datos['facturas_pagadas']);
        $this->assertSame(0.0, $datos['resumen']['saldo']);
    }

    public function test_el_resumen_suma_creditos_y_facturas(): void
    {
        $cliente = Customer::factory()->create();
        $this->creditoConSaldo($cliente, 500);
        $this->factura($cliente, 200, 50, 'INV-MIX-1');

        $datos = $this->service()->panel($cliente);

        // Facturado: 200 (la factura) + 500 (el crédito entra por su propia factura,
        // si la hubiera; aquí el crédito no tiene factura, así que solo la factura).
        $this->assertSame(200.0, $datos['resumen']['facturado']);
        $this->assertSame(50.0, $datos['resumen']['abonado']);
        $this->assertSame(150.0, $datos['resumen']['saldo']);
    }

    public function test_el_componente_renderiza_los_bloques(): void
    {
        $cliente = Customer::factory()->create();
        $this->creditoConSaldo($cliente, 500);
        $this->factura($cliente, 100, 0, 'INV-PEND-X');

        Livewire::test(CustomerStatement::class, ['record' => $cliente])
            ->assertOk()
            ->assertSee('Facturado')
            ->assertSee('Créditos')
            ->assertSee('Facturas pendientes')
            ->assertSee('INV-PEND-X');
    }
}
