<?php

namespace Tests\Feature\Cash;

use App\Filament\Admin\Resources\Administration\Outflows\Pages\ListOutflows;
use App\Models\Attachment;
use App\Models\Outflow;
use App\Models\Tag;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Los filtros de Egresos: los de antes (mes, tipo de documento) y los que se
 * agregaron para la auditoría (área, empresa, etiqueta, monto, rango y calidad).
 */
class OutflowFiltersTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());
    }

    private function egreso(array $datos = []): Outflow
    {
        return Outflow::factory()->create($datos + [
            'invoice_code' => 'FAC-' . uniqid(),
            'invoice_date' => '2026-11-10',
        ]);
    }

    public function test_filtra_por_area_sin_distinguir_mayusculas(): void
    {
        // En la base conviven «Taller» y «taller»: el filtro tiene que traer las dos.
        $mayuscula = $this->egreso(['area' => 'Taller']);
        $minuscula = $this->egreso(['area' => 'taller']);
        $ajena = $this->egreso(['area' => 'Bodega']);

        Livewire::test(ListOutflows::class)
            ->filterTable('area', ['taller'])
            ->assertCanSeeTableRecords([$mayuscula, $minuscula])
            ->assertCanNotSeeTableRecords([$ajena]);
    }

    public function test_filtra_por_empresa(): void
    {
        $freund = $this->egreso(['company' => 'freund']);
        $otra = $this->egreso(['company' => 'Casa Rivas']);

        Livewire::test(ListOutflows::class)
            ->filterTable('company', ['freund'])
            ->assertCanSeeTableRecords([$freund])
            ->assertCanNotSeeTableRecords([$otra]);
    }

    public function test_filtra_por_rango_de_fechas(): void
    {
        $dentro = $this->egreso(['invoice_date' => '2026-11-15']);
        $fuera = $this->egreso(['invoice_date' => '2026-12-15']);

        Livewire::test(ListOutflows::class)
            ->filterTable('rango', ['desde' => '2026-11-01', 'hasta' => '2026-11-30'])
            ->assertCanSeeTableRecords([$dentro])
            ->assertCanNotSeeTableRecords([$fuera]);
    }

    public function test_filtra_por_monto(): void
    {
        $grande = $this->egreso(['amount' => 5000]);
        $chico = $this->egreso(['amount' => 50]);

        Livewire::test(ListOutflows::class)
            ->filterTable('monto', ['desde' => 1000])
            ->assertCanSeeTableRecords([$grande])
            ->assertCanNotSeeTableRecords([$chico]);
    }

    public function test_filtra_por_etiqueta_del_egreso(): void
    {
        $conEtiqueta = $this->egreso();
        $conEtiqueta->attachTag(Tag::findOrCreate('combustible', 'outflow'));

        $sinEtiqueta = $this->egreso();

        Livewire::test(ListOutflows::class)
            ->filterTable('tag', ['combustible'])
            ->assertCanSeeTableRecords([$conEtiqueta])
            ->assertCanNotSeeTableRecords([$sinEtiqueta]);
    }

    public function test_la_tabla_resume_el_total_de_egresos(): void
    {
        // Rango a futuro: los datos del taller no entran y el resumen es determinista.
        $this->egreso(['invoice_date' => '2030-01-10', 'amount' => 150.50]);
        $this->egreso(['invoice_date' => '2030-01-11', 'amount' => 349.50]);

        Livewire::test(ListOutflows::class)
            ->filterTable('rango', ['desde' => '2030-01-01', 'hasta' => '2030-01-31'])
            ->assertSee('500');
    }

    public function test_calidad_sin_factura_adjunta(): void
    {
        $conAdjunto = $this->egreso();

        // Por la relación: `attachable_type/_id` no están en $fillable, así que un
        // create() suelto los ignora y el adjunto queda sin dueño.
        $conAdjunto->attachments()->create([
            'original_name' => 'factura.pdf',
            'path' => 'outflows/factura.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);

        $sinAdjunto = $this->egreso();

        Livewire::test(ListOutflows::class)
            ->filterTable('calidad', 'sin_adjunto')
            ->assertCanSeeTableRecords([$sinAdjunto])
            ->assertCanNotSeeTableRecords([$conAdjunto]);
    }

    public function test_calidad_sin_tipo_de_documento(): void
    {
        $sinTipo = $this->egreso(['document_type' => null]);
        $conTipo = $this->egreso(['document_type' => 'ccf']);

        Livewire::test(ListOutflows::class)
            ->filterTable('calidad', 'sin_tipo')
            ->assertCanSeeTableRecords([$sinTipo])
            ->assertCanNotSeeTableRecords([$conTipo]);
    }

    public function test_calidad_fecha_invalida(): void
    {
        $errada = $this->egreso(['invoice_date' => '0026-12-08']);
        $buena = $this->egreso(['invoice_date' => '2026-11-10']);

        Livewire::test(ListOutflows::class)
            ->filterTable('calidad', 'fecha_invalida')
            ->assertCanSeeTableRecords([$errada])
            ->assertCanNotSeeTableRecords([$buena]);
    }
}
