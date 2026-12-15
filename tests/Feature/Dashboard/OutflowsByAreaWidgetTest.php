<?php

namespace Tests\Feature\Dashboard;

use App\Filament\Admin\Widgets\OutflowsByAreaWidget;
use App\Models\Outflow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Egresos por área: agrupa los gastos del rango por área sin distinguir
 * mayúsculas («Taller» y «taller» son la misma) y deja «Sin área» al final.
 */
class OutflowsByAreaWidgetTest extends TestCase
{
    use DatabaseTransactions;

    private function egreso(float $monto, ?string $area, string $fecha = '2026-11-10'): Outflow
    {
        return Outflow::factory()->create([
            'amount' => $monto,
            'area' => $area,
            'invoice_date' => $fecha,
        ]);
    }

    public function test_agrupa_por_area_sin_distinguir_mayusculas(): void
    {
        $this->actingAs($this->admin());
        filament()->setCurrentPanel(filament()->getPanel('admin'));

        $this->egreso(120, 'Taller');
        $this->egreso(80, 'taller');
        $this->egreso(500, 'Ventas');
        $this->egreso(40, '');

        $componente = Livewire::test(OutflowsByAreaWidget::class, [
            'pageFilters' => ['startDate' => '2026-11-01', 'endDate' => '2026-11-30'],
        ])
            ->assertOk()
            ->assertSee('Egresos por área')
            ->assertSee('Taller')
            ->assertSee('Ventas')
            ->assertSee('Sin área');

        $html = $componente->html();

        // Taller tiene que aparecer una sola vez (juntó «Taller» y «taller»),
        // con 2 egresos y 200 de monto.
        $this->assertSame(1, substr_count($html, 'Taller'));
        $this->assertStringContainsString('200', $html);
        $this->assertStringContainsString('500', $html);
    }

    public function test_respeta_el_rango_de_fechas(): void
    {
        $this->actingAs($this->admin());
        filament()->setCurrentPanel(filament()->getPanel('admin'));

        $this->egreso(100, 'Taller', '2026-10-15');
        $this->egreso(250, 'Taller', '2026-11-10');

        Livewire::test(OutflowsByAreaWidget::class, [
            'pageFilters' => ['startDate' => '2026-11-01', 'endDate' => '2026-11-30'],
        ])
            ->assertOk()
            ->assertSee('250')
            ->assertDontSee('350');
    }
}
