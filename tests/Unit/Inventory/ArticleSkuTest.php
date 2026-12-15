<?php

namespace Tests\Unit\Inventory;

use App\Models\Article;

/**
 * El código de los repuestos se genera solo (REP-0001, REP-0002…).
 */
class ArticleSkuTest extends InventoryTestCase
{
    public function test_genera_el_codigo_para_un_repuesto_sin_sku(): void
    {
        $articulo = $this->makeArticle($this->makeCategory(), [
            'name' => 'Freno de disco',
            'tracking' => Article::TRACKING_NONE,
        ]);

        $this->assertSame('REP-0001', $articulo->fresh()->sku);
    }

    public function test_el_codigo_sigue_la_serie(): void
    {
        $categoria = $this->makeCategory();

        $this->makeArticle($categoria, ['name' => 'Freno', 'tracking' => Article::TRACKING_NONE]);
        $segundo = $this->makeArticle($categoria, ['name' => 'Pastilla', 'tracking' => Article::TRACKING_NONE]);

        $this->assertSame('REP-0002', $segundo->fresh()->sku);
    }

    public function test_respeta_un_codigo_escrito_a_mano(): void
    {
        $articulo = $this->makeArticle($this->makeCategory(), [
            'name' => 'Cable de acelerador',
            'tracking' => Article::TRACKING_NONE,
            'sku' => 'CAB-99',
        ]);

        $this->assertSame('CAB-99', $articulo->fresh()->sku);
    }

    public function test_un_vehiculo_serializado_no_lleva_codigo(): void
    {
        $vehiculo = $this->makeArticle($this->makeCategory(), [
            'tracking' => Article::TRACKING_SERIAL,
        ]);

        $this->assertNull($vehiculo->fresh()->sku);
    }

    public function test_marca_stock_bajo_cuando_baja_del_minimo(): void
    {
        $articulo = $this->makeArticle($this->makeCategory(), [
            'name' => 'Batería 48V',
            'tracking' => Article::TRACKING_NONE,
            'stock' => 2,
            'min_stock' => 5,
        ]);

        $this->assertTrue($articulo->fresh()->isLowStock());
    }
}
