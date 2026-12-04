<?php

namespace Tests\Feature\Notifications;

use App\Models\Attachment;
use App\Models\AttachmentUploadBatch;
use App\Models\Inflow;
use App\Models\User;
use App\Filament\Admin\Clusters\General\Pages\Companies;
use App\Filament\Admin\Clusters\General\Resources\UploadBatches\Pages\ListUploadBatches;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Aviso al panel cuando el área de ventas sube imágenes: un solo aviso por grupo de
 * fotos, a los administrativos y al super administrador, y nunca al que subió.
 *
 * Los adjuntos de caja (ingresos y egresos) quedan fuera a pedido del taller.
 */
class AttachmentUploadNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('attachments');

        Role::firstOrCreate(['name' => 'ventas', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function ventas(): User
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('ventas');

        return $usuario->fresh();
    }

    private function administrativo(): User
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('Administrativo');

        return $usuario->fresh();
    }

    private function subirImagen(User $usuario, ?string $archivo = null, mixed $duenio = null): Attachment
    {
        $this->actingAs($usuario);

        $ruta = 'fotos/' . ($archivo ?? uniqid() . '.jpg');
        Storage::disk('attachments')->put($ruta, 'contenido-de-prueba');

        $adjunto = new Attachment([
            'collection' => 'images',
            'disk' => 'attachments',
            'path' => $ruta,
            'original_name' => basename($ruta),
            'mime_type' => 'image/jpeg',
            'size' => 10,
        ]);

        if ($duenio) {
            $adjunto->attachable_type = $duenio::class;
            $adjunto->attachable_id = $duenio->getKey();
        }

        $adjunto->save();

        return $adjunto;
    }

    public function test_una_imagen_de_ventas_avisa_a_los_administrativos(): void
    {
        $vendedor = $this->ventas();
        $admin = $this->admin();
        $administrativo = $this->administrativo();

        $this->subirImagen($vendedor);

        $this->assertSame(1, $admin->notifications()->count(), 'El super admin no recibió el aviso.');
        $this->assertSame(1, $administrativo->notifications()->count(), 'El administrativo no recibió el aviso.');
        $this->assertSame(0, $vendedor->notifications()->count(), 'El que subió no debe avisarse a sí mismo.');
    }

    public function test_cuatro_imagenes_seguidas_son_un_solo_aviso(): void
    {
        $vendedor = $this->ventas();
        $admin = $this->admin();

        foreach (range(1, 4) as $n) {
            $this->subirImagen($vendedor, "foto-{$n}.jpg");
        }

        $this->assertSame(1, $admin->notifications()->count(), 'Cuatro fotos dejaron cuatro avisos.');

        $grupo = AttachmentUploadBatch::query()->where('uploader_id', $vendedor->id)->sole();
        $this->assertSame(4, $grupo->count);

        $titulo = $admin->notifications()->first()->data['title'];
        $this->assertStringContainsString('4', $titulo);
    }

    public function test_un_administrador_que_sube_no_genera_aviso(): void
    {
        $admin = $this->admin();

        $this->subirImagen($admin);

        $this->assertSame(0, AttachmentUploadBatch::query()->count());
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_los_adjuntos_de_caja_no_avisan(): void
    {
        $vendedor = $this->ventas();
        $admin = $this->admin();
        $entrada = Inflow::factory()->create();

        $this->subirImagen($vendedor, 'comprobante.jpg', $entrada);

        $this->assertSame(0, AttachmentUploadBatch::query()->count(), 'Un comprobante de caja no es una foto de ventas.');
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_el_grupo_queda_en_el_historial_con_su_ubicacion(): void
    {
        $vendedor = $this->ventas();
        $cliente = \App\Models\Customer::factory()->create();

        $this->subirImagen($vendedor, 'ficha-1.jpg', $cliente);

        $grupo = AttachmentUploadBatch::query()->sole();

        $this->assertSame($vendedor->name, $grupo->uploader_name);
        $this->assertSame(1, $grupo->count);
        $this->assertSame(
            [__('ui.notifications.places.customer') . ' · ' . $cliente->full_name],
            $grupo->placeLabels(),
        );
    }

    public function test_el_aviso_dice_de_que_cliente_es_la_foto(): void
    {
        $vendedor = $this->ventas();
        $admin = $this->admin();
        $cliente = \App\Models\Customer::factory()->create(['full_name' => 'María de los Ángeles López']);

        $this->subirImagen($vendedor, 'cliente.jpg', $cliente);

        $cuerpo = $admin->notifications()->first()->data['body'];

        $this->assertStringContainsString('María de los Ángeles López', $cuerpo);
        $this->assertStringContainsString(__('ui.notifications.places.customer'), $cuerpo);
    }

    public function test_la_imagen_guarda_quien_la_subio(): void
    {
        $vendedor = $this->ventas();

        $adjunto = $this->subirImagen($vendedor);

        $this->assertSame($vendedor->id, $adjunto->fresh()->uploaded_by_id);
        $this->assertNotNull($adjunto->fresh()->upload_notified_at);
    }

    public function test_el_historial_se_abre_y_muestra_el_grupo(): void
    {
        $vendedor = $this->ventas();
        $this->subirImagen($vendedor, 'historial.jpg');

        Livewire::actingAs($this->admin())
            ->test(ListUploadBatches::class)
            ->assertOk()
            ->assertSee($vendedor->name);
    }

    public function test_el_cluster_general_tiene_notificaciones_y_empresas(): void
    {
        $this->assertSame('General', \App\Filament\Admin\Clusters\General\GeneralCluster::getNavigationLabel());
        $this->assertSame(__('ui.general.notifications'), \App\Filament\Admin\Clusters\General\Resources\UploadBatches\UploadBatchResource::getNavigationLabel());

        Livewire::actingAs($this->admin())->test(Companies::class)->assertOk();
    }
}
