<?php

namespace Tests\Feature\Settings;

use App\Filament\Admin\Resources\Administration\Inflows\Pages\CreateInflow;
use App\Filament\Admin\Resources\Administration\Outflows\Pages\CreateOutflow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Con campos vacíos el formulario tiene que decir CUÁL campo falta y en español.
 *
 * Las traducciones de validación venían con los idiomas cambiados en la base
 * (`language_lines`), así que el mensaje salía «The número de factura field is required.».
 */
class ValidationMessagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_un_ingreso_vacio_dice_que_campo_falta(): void
    {
        $componente = Livewire::actingAs($this->admin())->test(CreateInflow::class);
        $componente->call('create');

        $errores = $componente->errors()->toArray();

        $this->assertArrayHasKey('data.invoice_number', $errores);
        $this->assertStringContainsString('obligatorio', $errores['data.invoice_number'][0]);
        $this->assertStringContainsString('número de factura', $errores['data.invoice_number'][0]);
        $this->assertStringNotContainsString('field is required', $errores['data.invoice_number'][0]);
    }

    public function test_un_egreso_vacio_dice_que_campo_falta(): void
    {
        $componente = Livewire::actingAs($this->admin())->test(CreateOutflow::class);
        $componente->call('create');

        $errores = $componente->errors()->toArray();

        $this->assertArrayHasKey('data.company', $errores);
        $this->assertStringContainsString('obligatorio', $errores['data.company'][0]);
        $this->assertStringContainsString('empresa', $errores['data.company'][0]);
    }
}
