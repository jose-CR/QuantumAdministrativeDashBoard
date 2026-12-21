<?php

namespace Tests\Unit\Catalogs;

use App\Filament\Admin\Resources\Administration\Outflows\Schemas\OutflowForm;
use App\Support\Catalogs\AreasCatalog;
use App\Support\Catalogs\DuplicateCompanyException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AreasCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function withTempCatalog(): AreasCatalog
    {
        $dir = sys_get_temp_dir() . '/areas-catalog-' . uniqid();
        mkdir($dir, 0777, true);
        config()->set('quantum.areas.path', $dir . '/areas.json');

        return app(AreasCatalog::class);
    }

    public function test_lee_la_plantilla_y_ofrece_las_dos_areas_iniciales(): void
    {
        $catalogo = $this->withTempCatalog();

        $this->assertSame(['Administración', 'Taller'], $catalogo->all());
        $this->assertSame(
            ['Administración' => 'Administración', 'Taller' => 'Taller'],
            $catalogo->options()
        );
    }

    public function test_el_formulario_solo_ofrece_el_catalogo_para_egresos_nuevos(): void
    {
        $this->withTempCatalog();

        // Sin valor actual: solo lo del JSON, no arrastra áreas viejas de la base.
        $opciones = OutflowForm::areaOptions();

        $this->assertSame(['Administración', 'Taller'], array_values($opciones));
    }

    public function test_al_editar_un_egreso_viejo_su_area_sigue_disponible(): void
    {
        $this->withTempCatalog();

        $opciones = OutflowForm::areaOptions('estructura metalica');

        $this->assertArrayHasKey('Administración', $opciones);
        $this->assertArrayHasKey('Taller', $opciones);
        $this->assertArrayHasKey('estructura metalica', $opciones);
    }

    public function test_save_guarda_la_lista_y_sube_la_version(): void
    {
        $catalogo = $this->withTempCatalog();

        $catalogo->save(['Bodega', 'Administración']);

        $this->assertSame(['Administración', 'Bodega'], $catalogo->all());
        $this->assertSame(1, $catalogo->meta()['version']);
    }

    public function test_save_rechaza_areas_repetidas(): void
    {
        $catalogo = $this->withTempCatalog();

        $this->expectException(DuplicateCompanyException::class);

        $catalogo->save(['Taller', 'taller']);
    }
}
