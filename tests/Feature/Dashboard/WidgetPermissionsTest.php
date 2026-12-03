<?php

namespace Tests\Feature\Dashboard;

use App\Filament\Admin\Widgets\ArticlesStatsWidget;
use App\Filament\Admin\Widgets\CashFlowStatsWidget;
use App\Filament\Admin\Widgets\CashInvoicesWidget;
use App\Filament\Admin\Widgets\CreditsCollectedByTagWidget;
use App\Filament\Admin\Widgets\CreditsDueByTagWidget;
use App\Filament\Admin\Widgets\CreditsStatsWidget;
use App\Filament\Admin\Widgets\CustomersStatsWidget;
use App\Filament\Admin\Widgets\OverdueCreditsWidget;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Los widgets del tablero se ocultan con sus permisos (`View:NombreDelWidget`).
 *
 * Filament deja `canView()` en true; sin la comprobación, un usuario con los módulos
 * desmarcados seguía viendo todas las tarjetas del tablero.
 */
class WidgetPermissionsTest extends TestCase
{
    use DatabaseTransactions;

    /** @return array<int, class-string> */
    private function widgets(): array
    {
        return [
            CashFlowStatsWidget::class,
            CreditsStatsWidget::class,
            CustomersStatsWidget::class,
            ArticlesStatsWidget::class,
            OverdueCreditsWidget::class,
            CreditsDueByTagWidget::class,
            CreditsCollectedByTagWidget::class,
            CashInvoicesWidget::class,
        ];
    }

    public function test_sin_permisos_no_se_ve_ningun_widget(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);

        foreach ($this->widgets() as $widget) {
            $this->assertFalse($widget::canView(), "Se veía {$widget} sin permiso.");
        }
    }

    public function test_con_un_permiso_se_ve_solo_ese_widget(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo('View:CashFlowStatsWidget');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($usuario->fresh());

        $this->assertTrue(CashFlowStatsWidget::canView());
        $this->assertFalse(CreditsStatsWidget::canView());
        $this->assertFalse(OverdueCreditsWidget::canView());
    }

    public function test_el_super_administrador_ve_todos_los_widgets(): void
    {
        $this->actingAs($this->admin());

        foreach ($this->widgets() as $widget) {
            $this->assertTrue($widget::canView(), "El super admin no veía {$widget}.");
        }
    }
}
