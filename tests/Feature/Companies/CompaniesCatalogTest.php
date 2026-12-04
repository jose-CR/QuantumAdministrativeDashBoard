<?php

namespace Tests\Feature\Companies;

use App\Filament\Admin\Clusters\General\Pages\Companies;
use App\Models\User;
use App\Support\Catalogs\CompaniesCatalog;
use App\Support\Catalogs\DuplicateCompanyException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Empresas: el CRUD escribe un JSON, no la base de datos.
 *
 * Se apunta `quantum.companies.path` a un archivo temporal para no tocar el catálogo
 * real de la máquina.
 */
class CompaniesCatalogTest extends TestCase
{
    use DatabaseTransactions;

    private string $ruta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ruta = storage_path('framework/testing/companies-' . uniqid() . '/companies.json');
        config(['quantum.companies.path' => $this->ruta]);

        File::deleteDirectory(dirname($this->ruta));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->ruta));

        parent::tearDown();
    }

    private function editor(): User
    {
        $usuario = $this->admin();
        $usuario->givePermissionTo(['View:Companies', 'Update:Companies']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $usuario->fresh();
    }

    public function test_el_catalogo_arranca_vacio(): void
    {
        $this->assertSame([], app(CompaniesCatalog::class)->all());
        $this->assertTrue(File::exists($this->ruta), 'La pantalla no creó el archivo.');
    }

    public function test_guarda_nombre_y_activa_en_el_json(): void
    {
        $cantidad = app(CompaniesCatalog::class)->save([
            ['name' => 'Transportes El Sol', 'active' => true],
            ['name' => 'Baterías del Norte', 'active' => false],
        ], 'José');

        $this->assertSame(2, $cantidad);

        $datos = json_decode(File::get($this->ruta), true);
        // Ordenado por nombre: «Baterías…» antes que «Transportes…».
        $this->assertSame('Baterías del Norte', $datos['companies'][0]['name']);
        $this->assertFalse($datos['companies'][0]['active']);
        $this->assertSame('Transportes El Sol', $datos['companies'][1]['name']);
        $this->assertTrue($datos['companies'][1]['active']);
        $this->assertSame('José', $datos['edited_by']);
        $this->assertSame(1, $datos['version']);
    }

    public function test_la_version_sube_y_se_guarda_una_copia_que_no_se_pisa(): void
    {
        $catalogo = app(CompaniesCatalog::class);
        $catalogo->save([['name' => 'Primera', 'active' => true]], 'Ana');
        $catalogo->save([['name' => 'Segunda', 'active' => true]], 'Luis');

        $this->assertSame(2, $catalogo->meta()['version']);
        $this->assertSame('Luis', $catalogo->meta()['edited_by']);

        $versiones = $catalogo->versions();
        $this->assertCount(2, $versiones, 'No quedaron las dos versiones.');

        // La versión vieja conserva lo que tenía: la nueva no la sobrescribe.
        $vieja = json_decode(File::get($catalogo->versionsPath() . '/' . collect($versiones)->last()), true);
        $this->assertSame('Primera', $vieja['companies'][0]['name']);
    }

    public function test_descarta_nombres_vacios(): void
    {
        $cantidad = app(CompaniesCatalog::class)->save([
            ['name' => '  ', 'active' => true],
            ['name' => 'El Sol', 'active' => true],
        ]);

        $this->assertSame(1, $cantidad);
    }

    public function test_un_nombre_repetido_no_guarda_nada(): void
    {
        $catalogo = app(CompaniesCatalog::class);
        $catalogo->save([['name' => 'El Sol', 'active' => true]], 'Ana');
        $antes = File::get($this->ruta);

        try {
            $catalogo->save([
                ['name' => 'El Sol', 'active' => true],
                ['name' => 'EL SOL', 'active' => false],
            ], 'Luis');
            $this->fail('Se guardó una empresa repetida.');
        } catch (DuplicateCompanyException $error) {
            $this->assertSame(['El Sol'], $error->names());
        }

        $this->assertSame($antes, File::get($this->ruta), 'El archivo cambió aunque había un repetido.');
    }

    public function test_dos_filas_iguales_se_marcan_en_el_campo(): void
    {
        // El aviso en el campo lo da la validación del formulario (live), sin guardar.
        Livewire::actingAs($this->editor())
            ->test(Companies::class)
            ->fillForm([
                'companies' => [
                    ['name' => 'El Sol', 'active' => true],
                    ['name' => 'El Sol', 'active' => true],
                ],
            ])
            ->callAction('save')
            ->assertHasFormErrors();

        $this->assertSame([], app(CompaniesCatalog::class)->all());
    }

    public function test_si_otro_agrego_la_misma_empresa_avisa_y_no_duplica(): void
    {
        $editor = $this->editor();

        $componente = Livewire::actingAs($editor)
            ->test(Companies::class)
            ->fillForm(['companies' => [['name' => 'El Sol', 'active' => true]]]);

        // Otro administrador guarda la misma empresa con la pantalla abierta.
        app(CompaniesCatalog::class)->save([['name' => 'El Sol', 'active' => true]], 'Ana');

        $componente->callAction('save');

        $meta = app(CompaniesCatalog::class)->meta();

        $this->assertCount(1, app(CompaniesCatalog::class)->all(), 'Se duplicó la empresa.');
        $this->assertSame('Ana', $meta['edited_by']);
    }

    public function test_la_pantalla_guarda_y_anota_quien_edito(): void
    {
        $editor = $this->editor();

        Livewire::actingAs($editor)
            ->test(Companies::class)
            ->assertOk()
            ->fillForm([
                'companies' => [
                    ['name' => 'Taller Central', 'active' => true],
                ],
            ])
            ->callAction('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Taller Central', app(CompaniesCatalog::class)->all()[0]['name']);
        $this->assertSame($editor->name, app(CompaniesCatalog::class)->meta()['edited_by']);
    }

    public function test_sin_permiso_de_editar_no_se_guarda(): void
    {
        // Usuario normal: el super admin tiene todos los permisos por rol y no sirve
        // para comprobar que un botón no aparece.
        $usuario = User::factory()->create();
        $usuario->givePermissionTo('View:Companies');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Livewire::actingAs($usuario->fresh())
            ->test(Companies::class)
            ->assertOk()
            ->assertActionHidden('save');

        $this->assertFalse($usuario->can('Update:Companies'));
        $this->assertSame([], app(CompaniesCatalog::class)->all());
    }

    public function test_un_json_dañado_no_rompe_la_pantalla(): void
    {
        File::ensureDirectoryExists(dirname($this->ruta));
        File::put($this->ruta, '{ esto no es json');

        Livewire::actingAs($this->editor())
            ->test(Companies::class)
            ->assertOk()
            ->assertNotified(__('ui.general.save_failed'));
    }

    public function test_el_mensaje_de_guardado_concuerda_en_numero(): void
    {
        $editor = $this->editor();

        Livewire::actingAs($editor)
            ->test(Companies::class)
            ->fillForm(['companies' => [['name' => 'Una', 'active' => true]]])
            ->callAction('save')
            ->assertNotified('Guardado: 1 empresa');

        Livewire::actingAs($editor)
            ->test(Companies::class)
            ->fillForm(['companies' => [
                ['name' => 'Una', 'active' => true],
                ['name' => 'Otra', 'active' => true],
            ]])
            ->callAction('save')
            ->assertNotified('Guardado: 2 empresas');
    }

    public function test_sin_configuracion_usa_la_carpeta_de_storage(): void
    {
        // Regresión: con la clave en null, `(string) config(...)` daba ruta vacía y el
        // guardado fallaba con «mkdir(): Invalid path».
        config(['quantum.companies.path' => null]);

        $esperada = storage_path('app/private/catalogs/companies.json');

        $this->assertSame($esperada, app(CompaniesCatalog::class)->path());
    }
}
