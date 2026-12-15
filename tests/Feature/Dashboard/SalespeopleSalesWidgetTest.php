<?php

namespace Tests\Feature\Dashboard;

use App\Filament\Admin\Widgets\SalespeopleSalesWidget;
use App\Models\Employee;
use App\Models\Inflow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Vendido por vendedor: suma los ingresos del rango por vendedor y solo
 * Francisco (VEN-001) y Roberto (VEN-002) llevan enlace al detalle.
 */
class SalespeopleSalesWidgetTest extends TestCase
{
    use DatabaseTransactions;

    private function vendedor(string $codigo, string $nombre): Employee
    {
        return Employee::query()->firstOrCreate(
            ['code' => $codigo],
            ['name' => $nombre, 'job_title' => 'vendedor', 'status' => Employee::STATUS_ACTIVE],
        );
    }

    private function ingreso(string $vendedor, float $monto, string $fecha = '2026-11-10'): Inflow
    {
        return Inflow::factory()->create([
            'salesperson' => $vendedor,
            'amount' => $monto,
            'date' => $fecha,
        ]);
    }

    public function test_suma_por_vendedor_y_solo_dos_tienen_enlace(): void
    {
        $this->actingAs($this->admin());
        filament()->setCurrentPanel(filament()->getPanel('admin'));

        $francisco = $this->vendedor('VEN-001', 'Francisco Salvador Funes Facundo');
        $roberto = $this->vendedor('VEN-002', 'Roberto Antonio Campos Osorio');

        $this->ingreso($francisco->name, 300);
        $this->ingreso($francisco->name, 150);
        $this->ingreso($roberto->name, 500);
        $this->ingreso('Quantum', 1000);

        $componente = Livewire::test(SalespeopleSalesWidget::class)
            ->assertOk()
            ->assertSee('Vendido por vendedor')
            ->assertSee($francisco->name)
            ->assertSee($roberto->name)
            ->assertSee('Quantum');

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

    public function test_los_dos_vendedores_salen_aunque_no_vendan_en_el_rango(): void
    {
        $this->actingAs($this->admin());
        filament()->setCurrentPanel(filament()->getPanel('admin'));

        $francisco = $this->vendedor('VEN-001', 'Francisco Salvador Funes Facundo');
        $roberto = $this->vendedor('VEN-002', 'Roberto Antonio Campos Osorio');

        Livewire::test(SalespeopleSalesWidget::class, ['pageFilters' => ['startDate' => '2026-11-01', 'endDate' => '2026-11-30']])
            ->assertOk()
            ->assertSee($francisco->name)
            ->assertSee($roberto->name);
    }
}
