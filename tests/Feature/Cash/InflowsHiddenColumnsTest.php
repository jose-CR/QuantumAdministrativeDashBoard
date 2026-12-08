<?php

namespace Tests\Feature\Cash;

use App\Filament\Admin\Resources\Administration\Inflows\Pages\ListInflows;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Columnas de la tabla de ingresos que arrancan ocultas.
 *
 * Crédito, etiquetas y artículos no se usan en la mayoría de las entradas (las
 * viejas ni siquiera tienen el dato), así que ocupan ancho para mostrar guiones.
 * Siguen disponibles: se prenden desde el selector de columnas.
 */
class InflowsHiddenColumnsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());

        filament()->setCurrentPanel(filament()->getPanel('admin'));
    }

    public function test_las_columnas_poco_usadas_arrancan_ocultas(): void
    {
        $componente = Livewire::test(ListInflows::class)->assertOk();

        // `assertTableColumnHidden` mira `hidden()`; para una columna plegable lo que
        // importa es que arranque apagada en el administrador de columnas.
        foreach (['credit_id', 'items_count', 'tags_inflow'] as $columna) {
            $this->assertTrue(
                $componente->instance()->getTable()->getColumn($columna)->isToggledHidden(),
                "La columna {$columna} debería arrancar oculta.",
            );
        }
    }

    public function test_las_columnas_ocultas_siguen_disponibles(): void
    {
        // Ocultas por defecto, no eliminadas: se prenden desde «Columnas».
        Livewire::test(ListInflows::class)
            ->assertTableColumnExists('credit_id')
            ->assertTableColumnExists('items_count')
            ->assertTableColumnExists('tags_inflow');
    }
}
