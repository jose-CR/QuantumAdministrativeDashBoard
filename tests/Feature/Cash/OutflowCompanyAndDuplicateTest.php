<?php

namespace Tests\Feature\Cash;

use App\Filament\Admin\Resources\Administration\Outflows\Pages\CreateOutflow;
use App\Filament\Admin\Resources\Administration\Outflows\Pages\EditOutflow;
use App\Filament\Admin\Resources\Administration\Outflows\Schemas\OutflowForm;
use App\Models\Outflow;
use App\Support\Catalogs\CompaniesCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Egresos: la empresa sale del catálogo JSON y una factura repetida (misma fecha,
 * empresa y número) no se puede cargar dos veces.
 */
class OutflowCompanyAndDuplicateTest extends TestCase
{
    use DatabaseTransactions;

    private string $ruta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ruta = storage_path('framework/testing/outflow-companies-' . uniqid() . '/companies.json');
        config(['quantum.companies.path' => $this->ruta]);
        File::deleteDirectory(dirname($this->ruta));

        app(CompaniesCatalog::class)->save([
            ['name' => 'ANDA', 'active' => true],
            ['name' => 'DLC', 'active' => false],
        ], 'Hermes');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->ruta));

        parent::tearDown();
    }

    private function egreso(array $cambios = []): Outflow
    {
        return Outflow::factory()->create(array_merge([
            'invoice_date' => '2026-12-01',
            'company' => 'ANDA',
            'invoice_code' => 'FAC-001',
        ], $cambios));
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'invoice_date' => '2026-12-01',
            'company' => 'ANDA',
            'invoice_code' => 'FAC-001',
            'quantity' => 1,
            'amount' => 100,
            'area' => 'Taller',
        ], $cambios);
    }

    public function test_el_select_de_empresa_trae_el_catalogo_y_marca_las_inactivas(): void
    {
        $opciones = OutflowForm::companyOptions();

        $this->assertArrayHasKey('ANDA', $opciones);
        $this->assertSame('ANDA', $opciones['ANDA']);
        $this->assertArrayHasKey('DLC · ' . __('ui.general.inactive'), $opciones);
        $this->assertSame('DLC', $opciones['DLC · ' . __('ui.general.inactive')]);
    }

    public function test_el_select_solo_ofrece_el_catalogo_en_nuevos_pero_tolera_la_empresa_actual(): void
    {
        // Egreso cargado antes del catálogo, con texto libre.
        $this->egreso(['company' => 'Ferretería La Vieja']);

        // Egresos nuevos: solo el catálogo, no arrastra empresas viejas de la base.
        $this->assertArrayNotHasKey('Ferretería La Vieja', OutflowForm::companyOptions());

        // Al editar ese egreso viejo, su empresa se sigue ofreciendo.
        $this->assertSame(
            'Ferretería La Vieja',
            OutflowForm::companyOptions('Ferretería La Vieja')['Ferretería La Vieja']
        );
    }

    public function test_una_factura_repetida_avisa_y_no_se_crea(): void
    {
        $this->egreso();

        Livewire::actingAs($this->admin())
            ->test(CreateOutflow::class)
            ->fillForm($this->datos())
            ->call('create')
            ->assertNotified(__('ui.outflows.duplicate_title'));

        $this->assertSame(1, Outflow::query()->where('invoice_code', 'FAC-001')->count());
    }

    public function test_la_misma_factura_en_otra_fecha_si_se_permite(): void
    {
        $this->egreso();

        Livewire::actingAs($this->admin())
            ->test(CreateOutflow::class)
            ->fillForm($this->datos(['invoice_date' => '2026-12-02']))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, Outflow::query()->where('invoice_code', 'FAC-001')->count());
    }

    public function test_el_numero_se_compara_sin_importar_mayusculas(): void
    {
        $this->egreso(['invoice_code' => 'fac-001']);

        $this->assertNotNull(Outflow::duplicateOf($this->datos()));
    }

    public function test_editar_un_egreso_no_lo_considera_duplicado_de_si_mismo(): void
    {
        $egreso = $this->egreso();

        Livewire::actingAs($this->admin())
            ->test(EditOutflow::class, ['record' => $egreso->getRouteKey()])
            ->fillForm($this->datos(['amount' => 250]))
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('250.00', $egreso->fresh()->amount);
    }

    public function test_editar_hacia_otra_factura_repetida_se_bloquea(): void
    {
        $primero = $this->egreso();
        $segundo = $this->egreso(['invoice_code' => 'FAC-002']);

        Livewire::actingAs($this->admin())
            ->test(EditOutflow::class, ['record' => $segundo->getRouteKey()])
            ->fillForm($this->datos(['invoice_code' => 'FAC-001']))
            ->call('save')
            ->assertNotified(__('ui.outflows.duplicate_title'));

        $this->assertSame('FAC-002', $segundo->fresh()->invoice_code);
        $this->assertNotNull($primero->fresh());
    }
}
