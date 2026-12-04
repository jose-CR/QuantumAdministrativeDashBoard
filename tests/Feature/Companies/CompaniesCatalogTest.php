<?php

namespace Tests\Feature\Companies;

use App\Filament\Admin\Clusters\General\Pages\Companies;
use App\Models\User;
use App\Support\Catalogs\CompaniesCatalog;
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

        $this->ruta = storage_path('framework/testing/companies-' . uniqid() . '.json');
        config(['quantum.companies.path' => $this->ruta]);

        if (File::exists($this->ruta)) {
            File::delete($this->ruta);
        }
    }

    protected function tearDown(): void
    {
        foreach ([$this->ruta, $this->ruta . '.bak', $this->ruta . '.tmp'] as $archivo) {
            if (File::exists($archivo)) {
                File::delete($archivo);
            }
        }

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
        $catalogo = app(CompaniesCatalog::class);
        $cantidad = $catalogo->save([
            ['name' => 'Transportes El Sol', 'active' => true],
            ['name' => 'Baterías del Norte', 'active' => false],
        ]);

        $this->assertSame(2, $cantidad);

        $datos = json_decode(File::get($this->ruta), true);
        $this->assertSame('Transportes El Sol', $datos['companies'][0]['name']);
        $this->assertTrue($datos['companies'][0]['active']);
        $this->assertFalse($datos['companies'][1]['active']);
        $this->assertSame(CompaniesCatalog::VERSION, $datos['version']);
    }

    public function test_descarta_nombres_vacios_y_repetidos(): void
    {
        $cantidad = app(CompaniesCatalog::class)->save([
            ['name' => '  ', 'active' => true],
            ['name' => 'El Sol', 'active' => true],
            ['name' => 'el sol', 'active' => false],
        ]);

        $this->assertSame(1, $cantidad);
        $this->assertSame('El Sol', app(CompaniesCatalog::class)->all()[0]['name']);
    }

    public function test_deja_un_respaldo_del_anterior(): void
    {
        $catalogo = app(CompaniesCatalog::class);
        $catalogo->save([['name' => 'Primera', 'active' => true]]);
        $catalogo->save([['name' => 'Segunda', 'active' => true]]);

        $this->assertTrue(File::exists($this->ruta . '.bak'));
        $respaldo = json_decode(File::get($this->ruta . '.bak'), true);
        $this->assertSame('Primera', $respaldo['companies'][0]['name']);
    }

    public function test_la_pantalla_guarda_desde_el_formulario(): void
    {
        Livewire::actingAs($this->editor())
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
    }

    public function test_sin_permiso_de_editar_no_se_guarda(): void
    {
        // Usuario normal: el super admin tiene todos los permisos por rol y no sirve
        // para comprobar que un botón no aparece.
        $usuario = User::factory()->create();
        $usuario->givePermissionTo('View:Companies');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // El botón no se dibuja y el permiso no existe: no hay forma de guardar.
        // (Llamar la acción escondida revienta, así que se afirma la invisibilidad.)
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
}
