<?php

namespace Tests\Unit\Inventory;

use App\Models\Article;
use App\Models\PartConsumption;
use Illuminate\Validation\ValidationException;

/**
 * Una salida de repuesto descuenta stock sin ser una venta: es el caso del
 * mecánico que toma una pieza para una reparación.
 */
class PartConsumptionTest extends InventoryTestCase
{
    private function repuesto(int $stock = 10): Article
    {
        return $this->makeArticle($this->makeCategory(), [
            'name' => 'Amortiguador delantero',
            'tracking' => Article::TRACKING_NONE,
            'cash_price' => 30,
            'stock' => $stock,
        ]);
    }

    public function test_consumir_descuenta_stock(): void
    {
        $repuesto = $this->repuesto(stock: 10);

        PartConsumption::query()->create([
            'article_id' => $repuesto->id,
            'quantity' => 3,
            'date' => today(),
        ]);

        $this->assertSame(7, $repuesto->fresh()->stock);
    }

    public function test_borrar_devuelve_el_stock(): void
    {
        $repuesto = $this->repuesto(stock: 10);

        $consumo = PartConsumption::query()->create([
            'article_id' => $repuesto->id,
            'quantity' => 4,
            'date' => today(),
        ]);

        $this->assertSame(6, $repuesto->fresh()->stock);

        $consumo->delete();

        $this->assertSame(10, $repuesto->fresh()->stock);
    }

    public function test_cambiar_cantidad_ajusta_la_diferencia(): void
    {
        $repuesto = $this->repuesto(stock: 10);

        $consumo = PartConsumption::query()->create([
            'article_id' => $repuesto->id,
            'quantity' => 2,
            'date' => today(),
        ]);

        $consumo->update(['quantity' => 5]);

        $this->assertSame(5, $repuesto->fresh()->stock);
    }

    public function test_no_deja_sacar_mas_de_lo_que_hay(): void
    {
        $repuesto = $this->repuesto(stock: 3);

        $this->expectException(ValidationException::class);

        PartConsumption::query()->create([
            'article_id' => $repuesto->id,
            'quantity' => 4,
            'date' => today(),
        ]);
    }

    public function test_no_mueve_stock_de_un_articulo_serializado(): void
    {
        $vehiculo = $this->makeArticle($this->makeCategory(), [
            'tracking' => Article::TRACKING_SERIAL,
        ]);

        PartConsumption::query()->create([
            'article_id' => $vehiculo->id,
            'quantity' => 1,
            'date' => today(),
        ]);

        $this->assertSame(0, $vehiculo->fresh()->stock);
    }
}
