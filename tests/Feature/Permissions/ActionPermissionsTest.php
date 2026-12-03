<?php

namespace Tests\Feature\Permissions;

use App\Filament\Admin\Actions\AccountStatementAction;
use App\Filament\Admin\Actions\AttachFileAction;
use App\Filament\Admin\Actions\CashReportAction;
use App\Filament\Admin\Actions\CustomerStatementAction;
use App\Filament\Admin\Actions\GeneratePayrollAction;
use App\Filament\Admin\Actions\ManageTagsAction;
use App\Filament\Admin\Actions\PayInstallmentAction;
use App\Filament\Admin\Actions\PayrollSettingsAction;
use App\Filament\Admin\Actions\PayslipsExcelAction;
use App\Filament\Admin\pages\DataTransfer;
use App\Filament\Admin\Resources\Client\Customers\Pages\ViewCustomer;
use App\Models\Customer;
use App\Models\Inflow;
use App\Models\PayrollPeriod;
use App\Models\User;
use App\Support\Permissions\ActionPermissions;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Los botones de acción del panel (los de app/Filament/Admin/Actions, más el alta de
 * crédito de la ficha del cliente) no se dibujan si el usuario no tiene el permiso.
 *
 * Filament no pregunta por permisos al pintar una Action, así que un rol sin la casilla
 * marcada seguía viendo el botón y podía abrir el formulario.
 */
class ActionPermissionsTest extends TestCase
{
    use DatabaseTransactions;

    /** @return array<string, array{0: callable}> */
    private function acciones(): array
    {
        return [
            'créditos vencidos' => [fn () => CustomerStatementAction::overdue()],
            'reporte de caja' => [fn () => CashReportAction::make()],
            'pagar cuota' => [fn () => PayInstallmentAction::make()],
            'etiquetas' => [fn () => ManageTagsAction::make('customer')],
            'ajustes de planilla' => [fn () => PayrollSettingsAction::make()],
            'boletas' => [fn () => PayslipsExcelAction::make()],
            'estado de cuenta' => [fn () => AccountStatementAction::make()->record(
                // El botón solo existe si el cliente ya tiene algo cobrado.
                Customer::factory()->has(Inflow::factory())->create(),
            )],
            'generar planilla' => [fn () => GeneratePayrollAction::make()->record($this->planilla())],
        ];
    }

    private function planilla(): PayrollPeriod
    {
        return PayrollPeriod::create([
            'label' => '2026-12 · primera quincena',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-15',
            'payment_date' => '2026-12-15',
            'type' => 'first',
            'status' => 'draft',
        ]);
    }

    public function test_sin_permisos_no_se_ve_ninguna_accion(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ($this->acciones() as $nombre => [$accion]) {
            $this->assertFalse($accion()->isVisible(), "Se veía la acción «{$nombre}» sin permiso.");
        }
    }

    public function test_con_el_permiso_la_accion_aparece(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(ActionPermissions::OVERDUE_STATEMENT);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($usuario->fresh());

        $this->assertTrue(CustomerStatementAction::overdue()->isVisible());
        $this->assertFalse(CashReportAction::make()->isVisible());
    }

    public function test_adjuntar_archivo_no_obliga_a_poder_editar_el_cliente(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(ActionPermissions::ATTACH_FILE);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $usuario = $usuario->fresh();

        $this->actingAs($usuario);

        $this->assertTrue(AttachFileAction::make()->isVisible(), 'Con Use:AttachFile se adjunta.');
        $this->assertFalse($usuario->can('Update:Customer'), 'Y no hace falta poder editar el cliente.');
    }

    public function test_el_super_administrador_ve_todas_las_acciones(): void
    {
        $this->actingAs($this->admin());

        foreach ($this->acciones() as $nombre => [$accion]) {
            $this->assertTrue($accion()->isVisible(), "El super admin no veía la acción «{$nombre}».");
        }
    }

    public function test_el_alta_de_credito_no_aparece_en_la_ficha_sin_permiso(): void
    {
        $cliente = Customer::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get("/admin/client/customers/{$cliente->id}")
            ->assertForbidden();

        // Un usuario que sí puede ver la ficha, pero no crear créditos: el botón no
        // se dibuja aunque el resto de la ficha funcione.
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(['ViewAny:Customer', 'View:Customer']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Livewire::actingAs($usuario->fresh())
            ->test(ViewCustomer::class, ['record' => $cliente->getRouteKey()])
            ->assertOk()
            ->assertActionHidden('createCredit');
    }

    public function test_la_transferencia_separa_excel_csv_e_importar(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo([
            'View:DataTransfer',
            ActionPermissions::EXPORT_EXCEL,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Livewire::actingAs($usuario->fresh())
            ->test(DataTransfer::class)
            ->assertOk()
            // Con solo el permiso de Excel: se monta la acción de Excel y no la de
            // CSV ni la de importar (las etiquetas «Excel»/«CSV» aparecen en otros
            // textos de la pantalla, así que se afirma por nombre de acción).
            ->assertSee("export-customers", escape: false)
            ->assertDontSee("export-csv-customers", escape: false)
            ->assertDontSee("import-customers", escape: false);

        $usuario->givePermissionTo(ActionPermissions::EXPORT_CSV);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Livewire::actingAs($usuario->fresh())
            ->test(DataTransfer::class)
            ->assertSee("export-csv-customers", escape: false)
            ->assertDontSee("import-customers", escape: false);
    }
}
