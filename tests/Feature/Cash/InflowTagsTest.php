<?php

namespace Tests\Feature\Cash;

use App\Filament\Admin\Resources\Administration\Inflows\Pages\CreateInflow;
use App\Filament\Admin\Resources\Administration\Inflows\Pages\EditInflow;
use App\Models\Customer;
use App\Models\Inflow;
use App\Models\Tag;
use App\Support\TagTypes;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Etiquetas en los ingresos: se ponen en el formulario y quedan con tipo «inflow»,
 * sin tocar las del cliente ni las de egresos.
 */
class InflowTagsTest extends TestCase
{
    use DatabaseTransactions;

    private function datos(Customer $cliente, array $cambios = []): array
    {
        return array_merge([
            'invoice_number' => 'FAC-500',
            'date' => '2026-12-05',
            'customer_id' => $cliente->id,
            'amount' => 250,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'amount_paid' => 250,
        ], $cambios);
    }

    public function test_un_ingreso_guarda_sus_etiquetas(): void
    {
        $cliente = Customer::factory()->create();

        Livewire::actingAs($this->admin())
            ->test(CreateInflow::class)
            ->fillForm($this->datos($cliente, ['tags' => ['factura', 'garantía']]))
            ->call('create')
            ->assertHasNoFormErrors();

        $ingreso = Inflow::query()->where('invoice_number', 'FAC-500')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['factura', 'garantía'],
            $ingreso->tagsWithType(TagTypes::INFLOW)->pluck('name')->all(),
        );

        // El campo no es una columna: no debe quedar intentando guardarse.
        $this->assertArrayNotHasKey('tags', $ingreso->getAttributes());
    }

    public function test_las_etiquetas_del_ingreso_no_tocan_las_del_cliente(): void
    {
        $cliente = Customer::factory()->create();
        $cliente->attachTag(Tag::findOrCreate('mayorista', TagTypes::CUSTOMER));

        Livewire::actingAs($this->admin())
            ->test(CreateInflow::class)
            ->fillForm($this->datos($cliente, ['tags' => ['factura']]))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(
            ['mayorista'],
            $cliente->fresh()->tagsWithType(TagTypes::CUSTOMER)->pluck('name')->all(),
        );

        $this->assertSame(0, $cliente->fresh()->tagsWithType(TagTypes::INFLOW)->count());
    }

    public function test_al_editar_se_reemplazan_las_etiquetas_del_ingreso(): void
    {
        $cliente = Customer::factory()->create();

        $ingreso = Inflow::factory()->create([
            'invoice_number' => 'FAC-500',
            'date' => '2026-12-05',
            'customer_id' => $cliente->id,
            'payment_status' => 'paid',
            'amount_paid' => 250,
        ]);
        $ingreso->syncTagsWithType(['vieja'], TagTypes::INFLOW);

        Livewire::actingAs($this->admin())
            ->test(EditInflow::class, ['record' => $ingreso->getRouteKey()])
            ->fillForm($this->datos($cliente, ['tags' => ['factura', 'revisada']]))
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing(
            ['factura', 'revisada'],
            $ingreso->fresh()->tagsWithType(TagTypes::INFLOW)->pluck('name')->all(),
        );
    }
}
