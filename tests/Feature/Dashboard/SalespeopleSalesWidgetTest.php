<?php

namespace Tests\Feature\Dashboard;

use App\Filament\Admin\Widgets\SalespeopleSalesWidget;
use App\Models\Employee;
use App\Models\Inflow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Vendido por vendedor: solo empleados ACTIVOS con código VEN (prefijo de
 * vendedor), con la suma de los ingresos del rango anotados a su nombre.
 * Únicamente Francisco (VEN-001) y Roberto (VEN-002) llevan enlace al detalle.
 */
class SalespeopleSalesWidgetTest extends TestCase
{
    use DatabaseTransactions;

    private function vendedor(string $codigo, string $nombre, string $estado = Employee::STATUS_ACTIVE): Employee
    {
        return Employee::query()->firstOrCreate(
            ['code' => $codigo],
            ['name' => $nombre, 'job_title' => 'vendedor', 'status' => $estado],
        );
    }

    private function ingreso(string $vendedor, float $monto, string $fecha = '2026-11-10', ?float $pagado = null): Inflow
    {
        return Inflow::factory()->create([
            'salesperson' => $vendedor,
            'amount' => $monto,
            'amount_paid' => $pagado ?? $monto,
            'date' => $fecha,
        ]);
    }

    public function test_suma_por_vendedor_y_solo_dos_tienen_enlace(): void
    {
        $this->actingAs($this->admin());
        filament()->setCurrentPanel(filament()->getPanel('admin'));

        $francisco = $this->vendedor('VEN-001', 'Francisco Salvador Funes Facundo');
        $roberto = $this->vendedor('VEN-002', 'Roberto Antonio Campos Osorio');
        $quantum = $this->vendedor('VEN-0001', 'Quantum');

        $this->ingreso($francisco->name, 300);
        $this->ingreso($francisco->name, 150);
        $this->ingreso($roberto->name, 500);
        $this->ingreso($quantum->name, 1000);

        $componente = Livewire::test(SalespeopleSalesWidget::class)
            ->assertOk()
            ->assertSee('Vendido por vendedor')
            ->assertSee($francisco->name)
            ->assertSee($roberto->name)
            ->assertSee($quantum->name);

        $html = $componente->html();

        // Francisco y Roberto: el nombre es enlace a Inflows filtrado por vendedor.
        $this->assertStringContainsString(
            'filters%5Bemployee%5D%5Bvalue%5D=' . rawurlencode($francisco->name),
            $html,
        );
        $this->assertStringContainsString(
            'filters%5Bemployee%5D%5Bvalue%5D=' . rawurlencode($roberto->name),
            $html,
        );

        // Quantum no tiene enlace.
        $this->assertStringNotContainsString(
            'filters%5Bemployee%5D%5Bvalue%5D=Quantum',
            $html,
        );

        // Los totales: Francisco 450, Roberto 500.
        $this->assertStringContainsString('450', $html);
        $this->assertStringContainsString('500', $html);
    }

    public function test_vendido_no_suma_lo_pendiente(): void
    {
        $this->actingAs($this->admin());
        filament()->setCurrentPanel(filament()->getPanel('admin'));

        $francisco = $this->vendedor('VEN-001', 'Francisco Salvador Funes Facundo');

        // Facturado 1.000 con 400 cobrados, y otra de 500 sin cobrar nada.
        $this->ingreso($francisco->name, 1000, '2026-11-10', 400);
        $this->ingreso($francisco->name, 500, '2026-11-11', 0);

        $html = Livewire::test(SalespeopleSalesWidget::class, [
            'pageFilters' => ['startDate' => '2026-11-01', 'endDate' => '2026-11-30'],
        ])
            ->assertOk()
            ->assertSee($francisco->name)
            ->html();

        // «Vendido» muestra 400 (lo cobrado), no 1.000 ni 1.500.
        $this->assertStringContainsString('400', $html);
        $this->assertStringNotContainsString('1,500', $html);
        $this->assertStringNotContainsString('1,000', $html);
    }

    public function test_solo_vendedores_activos_con_codigo_ven(): void
    {
        $this->actingAs($this->admin());
        filament()->setCurrentPanel(filament()->getPanel('admin'));

        $francisco = $this->vendedor('VEN-001', 'Francisco Salvador Funes Facundo');
        $roberto = $this->vendedor('VEN-002', 'Roberto Antonio Campos Osorio');
        $inactivo = $this->vendedor('VEN-0004', 'Roque Inactivo', Employee::STATUS_INACTIVE);

        $this->ingreso($francisco->name, 100, '2026-11-10');
        $this->ingreso($roberto->name, 50, '2026-11-10');
        $this->ingreso($inactivo->name, 700, '2026-11-10');
        $this->ingreso('Sin codigo', 900, '2026-11-10');

        Livewire::test(SalespeopleSalesWidget::class, ['pageFilters' => ['startDate' => '2026-11-01', 'endDate' => '2026-11-30']])
            ->assertOk()
            ->assertSee($francisco->name)
            ->assertSee($roberto->name)
            ->assertDontSee($inactivo->name)
            ->assertDontSee('Sin codigo');
    }
}
