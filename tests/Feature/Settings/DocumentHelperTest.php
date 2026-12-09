<?php

namespace Tests\Feature\Settings;

use App\Filament\Admin\Resources\Administration\Employees\Pages\CreateEmployee;
use App\Filament\Admin\Resources\Client\Customers\Pages\CreateCustomer;
use App\Support\DocumentHelper;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Máscaras de los números con guiones (DUI, NIT, NRC y teléfono).
 *
 * Los formularios se revisan de verdad: se busca la máscara en el HTML que genera
 * Filament (`x-mask="…"`), así si alguien quita el `->mask()` la prueba falla.
 */
class DocumentHelperTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());

        filament()->setCurrentPanel(filament()->getPanel('admin'));
    }

    public function test_cada_tipo_tiene_su_mascara(): void
    {
        $this->assertSame('99999999-9', DocumentHelper::mask('DUI'));
        $this->assertSame('9999-999999-999-9', DocumentHelper::mask('NIT'));
        $this->assertSame('999999-9', DocumentHelper::mask('NRC'));
        $this->assertSame('9999-9999', DocumentHelper::mask('PHONE'));

        // Pasaporte y carné no tienen formato fijo.
        $this->assertNull(DocumentHelper::mask('PASSPORT'));
        $this->assertNull(DocumentHelper::mask('RES CARNET'));
        $this->assertNull(DocumentHelper::mask(null));
    }

    public function test_el_empleado_tiene_mascara_de_documento_y_telefono(): void
    {
        Livewire::test(CreateEmployee::class)
            ->assertOk()
            ->fillForm(['document_type' => 'DUI'])
            ->assertSeeHtml('x-mask="99999999-9"')
            ->assertSeeHtml('x-mask="9999-9999"');
    }

    public function test_el_cliente_tiene_mascara_en_documento_nrc_y_telefonos(): void
    {
        Livewire::test(CreateCustomer::class)
            ->assertOk()
            ->fillForm(['document_type' => 'DUI'])
            ->assertSeeHtml('x-mask="99999999-9"')
            ->assertSeeHtml('x-mask="999999-9"')
            ->assertSeeHtml('x-mask="9999-9999"');
    }
}
