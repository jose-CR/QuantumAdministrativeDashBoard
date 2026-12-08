<?php

namespace Tests\Feature\Customers;

use App\Livewire\CustomerAttachments;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Installment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * El visor de adjuntos del cliente en tres grupos (créditos, cuotas y sueltos):
 * contar, borrar y no tocar lo de otro cliente.
 */
class CustomerAttachmentsTest extends TestCase
{
    use DatabaseTransactions;

    private function clienteConCredito(): array
    {
        $cliente = Customer::factory()->create();

        $credito = $cliente->credits()->create([
            'initial_amount' => 500,
            'financed_amount' => 500,
            'installments' => 1,
            'installment_amount' => 500,
            'total_amount' => 500,
            'pending_balance' => 500,
            'start_date' => today()->toDateString(),
            'payment_day' => 1,
            'status' => 'active',
        ]);

        $cuota = $credito->installments()->create([
            'number' => 1,
            'amount' => 500,
            'remaining_balance' => 500,
            'due_date' => today()->addMonth()->toDateString(),
            'status' => 'pending',
        ]);

        return [$cliente, $credito, $cuota];
    }

    // La subida se prueba en tests/Feature/Attachments/AttachFileTest.php: ahora
    // la hace la acción «Adjuntar archivo» con el FileUpload de Filament.

    public function test_los_tabs_cuentan_lo_que_corresponde(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito, $cuota] = $this->clienteConCredito();

        $credito->attachments()->create(['path' => 'a/uno.pdf', 'original_name' => 'uno.pdf']);
        $cuota->attachments()->create(['path' => 'a/dos.pdf', 'original_name' => 'dos.pdf']);
        $cliente->attachments()->create(['path' => 'a/tres.pdf', 'original_name' => 'tres.pdf']);

        $componente = Livewire::test(CustomerAttachments::class, ['record' => $cliente]);

        $this->assertSame(
            ['credits' => 1, 'installments' => 1, 'loose' => 1],
            $componente->instance()->counts,
        );
    }

    public function test_no_puede_borrar_el_adjunto_de_otro_cliente(): void
    {
        Storage::fake('attachments');

        [$cliente] = $this->clienteConCredito();
        [, $creditoAjeno] = $this->clienteConCredito();

        $ajeno = $creditoAjeno->attachments()->create([
            'path' => 'a/ajeno.pdf',
            'original_name' => 'ajeno.pdf',
        ]);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('delete', $ajeno->id);
    }

    public function test_el_borrado_pide_confirmacion_en_un_modal_y_no_en_el_navegador(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito] = $this->clienteConCredito();

        $credito->attachments()->create(['path' => 'a/borrar.pdf', 'original_name' => 'borrar.pdf']);

        $componente = Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('setTab', 'credits')
            ->assertOk();

        // El modal del panel, no el diálogo del navegador.
        $componente->assertSee('¿Eliminar este adjunto?');
        $componente->assertDontSee('wire:confirm', false);
    }

    public function test_el_visor_agrupa_por_comprobante_y_no_por_cuota(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito] = $this->clienteConCredito();

        // La cuota #1 ya la crea clienteConCredito().
        $cuotas = collect(range(2, 12))->map(fn (int $numero) => $credito->installments()->create([
            'number' => $numero,
            'amount' => 100,
            'remaining_balance' => 100,
            'due_date' => today()->addMonths($numero)->toDateString(),
            'status' => 'pending',
        ]));

        // Un comprobante que cubre las cuotas 10, 11 y 12: tres filas, un archivo.
        foreach ([10, 11, 12] as $numero) {
            $cuotas->firstWhere('number', $numero)->attachments()->create([
                'disk' => 'attachments',
                'path' => 'installment/13/comprobante-10-11-12.pdf',
                'original_name' => 'Cuota N° 10, 11, 12.pdf',
            ]);
        }

        $componente = Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('setTab', 'installments')
            ->assertOk();

        // Una sola tarjeta, con las tres cuotas en el título.
        $this->assertSame(1, $componente->instance()->counts['installments']);
        $componente->assertSee('Cuotas #10, #11, #12');
        $componente->assertSee('Cuota N° 10, 11, 12.pdf');
    }

    public function test_el_visor_ordena_por_numero_de_cuota(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito] = $this->clienteConCredito();

        // Cuotas 2 a 12 (la 1 ya existe) con un comprobante suelto en cada una.
        foreach (range(2, 12) as $numero) {
            $credito->installments()->create([
                'number' => $numero,
                'amount' => 100,
                'remaining_balance' => 100,
                'due_date' => today()->addMonths($numero)->toDateString(),
                'status' => 'pending',
            ]);
        }

        // Un comprobante para las cuotas 1 y 2, y otro para las 10, 11 y 12.
        foreach ([1, 2] as $numero) {
            $credito->installments()->where('number', $numero)->first()->attachments()->create([
                'disk' => 'attachments',
                'path' => 'installment/13/comprobante-1-2.pdf',
                'original_name' => 'Comprobante 1 y 2.pdf',
            ]);
        }

        foreach ([10, 11, 12] as $numero) {
            $credito->installments()->where('number', $numero)->first()->attachments()->create([
                'disk' => 'attachments',
                'path' => 'installment/13/comprobante-10-12.pdf',
                'original_name' => 'Comprobante 10 a 12.pdf',
            ]);
        }

        $grupos = Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('setTab', 'installments')
            ->instance()
            ->grupos;

        // Primero el tramo 1-2, después el 10-12: no por el texto del título.
        $this->assertSame('Comprobante 1 y 2.pdf', $grupos[0]['archivos']->first()->original_name);
        $this->assertSame('Comprobante 10 a 12.pdf', $grupos[1]['archivos']->first()->original_name);
    }

    public function test_borrar_el_comprobante_lo_saca_de_todas_las_cuotas(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito] = $this->clienteConCredito();
        $cuota = $credito->installments()->first();

        $adjunto = $cuota->attachments()->create([
            'disk' => 'attachments',
            'path' => 'installment/1/comprobante.pdf',
            'original_name' => 'comprobante.pdf',
        ]);

        $otra = $credito->installments()->create([
            'number' => 2,
            'amount' => 100,
            'remaining_balance' => 100,
            'due_date' => today()->addMonth()->toDateString(),
            'status' => 'pending',
        ]);

        $otra->attachments()->create([
            'disk' => 'attachments',
            'path' => 'installment/1/comprobante.pdf',
            'original_name' => 'comprobante.pdf',
        ]);

        Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('setTab', 'installments')
            ->call('delete', $adjunto->id)
            ->assertHasNoErrors();

        $this->assertSame(0, \App\Models\Attachment::query()->where('path', 'installment/1/comprobante.pdf')->count());
    }

    public function test_borra_un_adjunto_del_credito(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito] = $this->clienteConCredito();

        $adjunto = $credito->attachments()->create([
            'path' => 'a/borrar.pdf',
            'original_name' => 'borrar.pdf',
        ]);

        Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('setTab', 'credits')
            ->call('delete', $adjunto->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('attachments', ['id' => $adjunto->id]);
    }

    public function test_los_grupos_son_plegables_para_no_alargar_la_pagina(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito] = $this->clienteConCredito();
        $credito->attachments()->create(['path' => 'a/uno.pdf', 'original_name' => 'uno.pdf']);

        // Segundo crédito con su propio adjunto: dos grupos.
        $otro = $cliente->credits()->create([
            'initial_amount' => 200,
            'financed_amount' => 200,
            'installments' => 1,
            'installment_amount' => 200,
            'total_amount' => 200,
            'pending_balance' => 200,
            'start_date' => today()->toDateString(),
            'payment_day' => 1,
            'status' => 'active',
        ]);
        $otro->attachments()->create(['path' => 'a/dos.pdf', 'original_name' => 'dos.pdf']);

        $componente = Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('setTab', 'credits')
            ->assertOk();

        // Cada grupo es un <details> cerrado: con muchos grupos la sección no crece.
        $componente->assertSee('<details class="q-adj-grupo"', false);
        $componente->assertDontSee('<details class="q-adj-grupo" open', false);

        // El resumen suma el tab activo, no el total del cliente.
        $this->assertSame(2, $componente->instance()->resumen['cantidad']);
        $componente->assertSee('2 archivos');
    }

    public function test_un_solo_grupo_se_muestra_abierto(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito] = $this->clienteConCredito();
        $credito->attachments()->create(['path' => 'a/unico.pdf', 'original_name' => 'unico.pdf']);

        Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('setTab', 'credits')
            ->assertOk()
            ->assertSee('<details class="q-adj-grupo" open', false);
    }

    public function test_la_imagen_se_ve_en_un_modal_y_el_pdf_se_descarga(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito] = $this->clienteConCredito();

        $credito->attachments()->create([
            'path' => 'a/foto.jpg',
            'original_name' => 'foto.jpg',
            'mime_type' => 'image/jpeg',
        ]);

        $componente = Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('setTab', 'credits')
            ->assertOk();

        // La miniatura es un botón que abre la vista previa, no una descarga.
        $componente->assertSee('q-adj-thumb q-adj-thumb-clic', false);
        $componente->assertSee('q-adj-preview', false);
        $componente->assertSee(__('ui.attachments.preview'));
    }

    public function test_un_pdf_no_abre_vista_previa(): void
    {
        Storage::fake('attachments');

        [$cliente, $credito] = $this->clienteConCredito();

        $credito->attachments()->create([
            'path' => 'a/boleta.pdf',
            'original_name' => 'boleta.pdf',
            'mime_type' => 'application/pdf',
        ]);

        Livewire::test(CustomerAttachments::class, ['record' => $cliente])
            ->call('setTab', 'credits')
            ->assertOk()
            ->assertDontSee('q-adj-thumb q-adj-thumb-clic', false);
    }

    public function test_la_ficha_del_cliente_monta_los_adjuntos(): void
    {
        $cliente = Customer::factory()->create();

        $this->actingAs($this->admin());
        filament()->setCurrentPanel(filament()->getPanel('admin'));

        Livewire::test(\App\Filament\Admin\Resources\Client\Customers\Pages\ViewCustomer::class, [
            'record' => $cliente->getKey(),
        ])
            ->assertOk()
            ->assertSee('Adjuntos');
    }
}
