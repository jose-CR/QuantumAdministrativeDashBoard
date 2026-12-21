<?php

namespace Tests\Unit\Catalogs;

use App\Filament\Admin\Resources\Administration\Outflows\Schemas\OutflowForm;
use App\Models\Outflow;
use App\Support\Catalogs\AreasCatalog;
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

    public function test_las_opciones_del_formulario_suman_las_areas_que_ya_existen(): void
    {
        $this->withTempCatalog();

        Outflow::factory()->create([
            'invoice_code' => 'FAC-999',
            'area' => 'estructura metalica',
        ]);

        $opciones = OutflowForm::areaOptions();

        $this->assertArrayHasKey('Administración', $opciones);
        $this->assertArrayHasKey('Taller', $opciones);
        $this->assertArrayHasKey('estructura metalica', $opciones);
    }
}
