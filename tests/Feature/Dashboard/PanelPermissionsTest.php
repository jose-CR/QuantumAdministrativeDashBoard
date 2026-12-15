<?php

namespace Tests\Feature\Dashboard;

use App\Filament\Admin\pages\Apps;
use App\Filament\Admin\pages\Dashboard;
use App\Filament\Admin\pages\DataTransfer;
use App\Filament\Admin\Widgets\ArticlesStatsWidget;
use App\Filament\Admin\Widgets\CashFlowIncomesWidget;
use App\Filament\Admin\Widgets\CashFlowOutflowsWidget;
use App\Filament\Admin\Widgets\OutflowsByAreaWidget;
use App\Filament\Admin\Widgets\SalespeopleSalesWidget;
use App\Filament\Admin\Widgets\CashInvoicesWidget;
use App\Filament\Admin\Widgets\CreditsCollectedWidget;
use App\Filament\Admin\Widgets\CreditsDueWidget;
use App\Filament\Admin\Widgets\CreditsStatsWidget;
use App\Filament\Admin\Widgets\CustomersStatsWidget;
use App\Filament\Admin\Widgets\OverdueCreditsWidget;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Widgets y páginas se ocultan con su permiso de Shield (`View:<Clase>`).
 *
 * Filament deja `Widget::canView()` y `Page::canAccess()` en true; sin la comprobación,
 * un usuario con los módulos desmarcados seguía viendo las tarjetas del tablero y
 * podía entrar a las páginas propias.
 */
class PanelPermissionsTest extends TestCase
{
    use DatabaseTransactions;

    /** @return array<int, class-string> */
    private function widgets(): array
    {
        return [
            CashFlowIncomesWidget::class,
            SalespeopleSalesWidget::class,
            CashFlowOutflowsWidget::class,
            OutflowsByAreaWidget::class,
            CreditsStatsWidget::class,
            CustomersStatsWidget::class,
            ArticlesStatsWidget::class,
            OverdueCreditsWidget::class,
            CreditsDueWidget::class,
            CreditsCollectedWidget::class,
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
        $usuario->givePermissionTo('View:CashFlowIncomesWidget');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($usuario->fresh());

        $this->assertTrue(CashFlowIncomesWidget::canView());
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

    /** @return array<int, class-string> */
    private function paginas(): array
    {
        return [Dashboard::class, Apps::class, DataTransfer::class];
    }

    public function test_las_paginas_respetan_sus_permisos(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);

        foreach ($this->paginas() as $pagina) {
            $this->assertFalse($pagina::canAccess(), "Se entraba a {$pagina} sin permiso.");
        }

        $usuario->givePermissionTo('View:Apps');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($usuario->fresh());

        $this->assertTrue(Apps::canAccess());
        $this->assertFalse(DataTransfer::canAccess());
    }

    public function test_el_super_administrador_entra_a_las_paginas(): void
    {
        $this->actingAs($this->admin());

        foreach ($this->paginas() as $pagina) {
            $this->assertTrue($pagina::canAccess(), "El super admin no entraba a {$pagina}.");
        }
    }
}
