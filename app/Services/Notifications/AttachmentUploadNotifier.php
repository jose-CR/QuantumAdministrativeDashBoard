<?php

namespace App\Services\Notifications;

use App\Models\Article;
use App\Models\ArticleUnit;
use App\Models\Attachment;
use App\Models\AttachmentUploadBatch;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\Inflow;
use App\Models\Outflow;
use App\Models\User;
use App\Notifications\AttachmentUploadedNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Avisa a los administradores cuando alguien de ventas sube una imagen.
 *
 * Reglas (las pidió el taller):
 *  - solo imágenes;
 *  - solo si quien sube tiene el rol de ventas;
 *  - nada de la caja: los adjuntos de ingresos y egresos no avisan;
 *  - si la misma persona sube varias dentro de la ventana (5 min por defecto) es UN
 *    aviso que se va actualizando, no uno por archivo;
 *  - va a los roles administrativos y al super administrador, nunca al que subió.
 */
class AttachmentUploadNotifier
{
    public function record(Attachment $attachment): void
    {
        if ($attachment->upload_notified_at) {
            return;
        }

        $uploader = $attachment->uploader;

        if (! $uploader || ! $this->debeAvisar($attachment, $uploader)) {
            return;
        }

        // Se marca antes de avisar: el mismo adjunto pasa por acá dos veces (al crear
        // la fila y cuando el archivo ya está en disco y se conoce el mime).
        $attachment->forceFill(['upload_notified_at' => now()])->saveQuietly();

        $batch = $this->batchFor($uploader);
        $batch->count++;
        $batch->last_at = now();
        $batch->places = $this->mergePlace($batch->places ?? [], $attachment);
        $batch->save();

        $this->notify($batch, $uploader);
    }

    private function debeAvisar(Attachment $attachment, User $uploader): bool
    {
        if (! $this->esImagen($attachment)) {
            return false;
        }

        $rol = config('quantum.notifications.sales_role', 'ventas');

        if (! $uploader->hasRole($rol)) {
            return false;
        }

        // Los adjuntos de caja son comprobantes de cobro o de gasto: no son fotos de
        // ventas y el taller pidió dejarlos fuera.
        return ! in_array($attachment->attachable_type, [Inflow::class, Outflow::class], true);
    }

    private function esImagen(Attachment $attachment): bool
    {
        $mime = $attachment->mime_type;

        // Al subir con el FileUpload la fila se crea antes de escribir el archivo, así
        // que el mime puede venir vacío: se resuelve del disco y, si el archivo todavía
        // no está, no se avisa (no es una foto que el taller pueda ver).
        if (blank($mime)) {
            try {
                $mime = $attachment->path
                    ? Storage::disk($attachment->disk)->mimeType($attachment->path)
                    : null;
            } catch (\Throwable) {
                $mime = null;
            }
        }

        return str_starts_with((string) $mime, 'image/');
    }

    /**
     * El grupo abierto de esa persona: se cierra al pasar la ventana sin subidas.
     */
    private function batchFor(User $uploader): AttachmentUploadBatch
    {
        $ventana = (int) config('quantum.notifications.group_minutes', 5);

        $abierto = AttachmentUploadBatch::query()
            ->where('uploader_id', $uploader->id)
            ->where('last_at', '>=', now()->subMinutes($ventana))
            ->latest('last_at')
            ->first();

        if ($abierto) {
            return $abierto;
        }

        return new AttachmentUploadBatch([
            'uploader_id' => $uploader->id,
            'uploader_name' => $uploader->name,
            'count' => 0,
            'places' => [],
            'notified_users' => [],
            'first_at' => now(),
        ]);
    }

    /**
     * @param  array<int, array{type: string, label: string, name?: string|null}>  $places
     * @return array<int, array{type: string, label: string, name: string|null}>
     */
    private function mergePlace(array $places, Attachment $attachment): array
    {
        $nuevo = [
            'type' => $this->tipoDeLugar($attachment),
            'label' => $this->etiquetaDeLugar($attachment),
            // El taller necesita saber de quién es la foto, no solo en qué pantalla
            // se subió.
            'name' => $this->nombreDelDuenio($attachment),
        ];

        $existe = collect($places)->contains(
            fn (array $lugar): bool => $lugar['type'] === $nuevo['type']
                && ($lugar['name'] ?? null) === $nuevo['name'],
        );

        if (! $existe) {
            $places[] = $nuevo;
        }

        return $places;
    }

    /**
     * Nombre legible del registro al que cuelga la foto (el cliente, el artículo…).
     */
    private function nombreDelDuenio(Attachment $attachment): ?string
    {
        $duenio = $attachment->attachable;

        return match (true) {
            $duenio instanceof Customer => $duenio->full_name,
            $duenio instanceof Credit => trim('#'.$duenio->getKey().' · '.($duenio->client?->full_name ?? '')),
            $duenio instanceof Installment => trim(($duenio->credit?->client?->full_name ?? '')),
            $duenio instanceof ArticleUnit => trim($duenio->article?->name ?? ''),
            $duenio instanceof Article => $duenio->name,
            default => null,
        };
    }

    private function tipoDeLugar(Attachment $attachment): string
    {
        return match (true) {
            $attachment->attachable_type === null => 'gallery',
            default => Str::snake(class_basename($attachment->attachable_type)),
        };
    }

    private function etiquetaDeLugar(Attachment $attachment): string
    {
        $clave = 'ui.notifications.places.' . $this->tipoDeLugar($attachment);
        $texto = __($clave);

        return $texto === $clave ? __('ui.notifications.places.other') : $texto;
    }

    private function notify(AttachmentUploadBatch $batch, User $uploader): void
    {
        $destinatarios = User::query()
            ->whereKeyNot($uploader->getKey())
            ->role(config('quantum.notifications.recipient_roles', ['super_admin', 'Administrativo']))
            ->get();

        $enviadas = $batch->notified_users ?? [];

        foreach ($destinatarios as $usuario) {
            $datos = (new AttachmentUploadedNotification($batch))->toDatabase($usuario);
            $existente = $enviadas[$usuario->id] ?? null;

            if ($existente && $this->actualizar($existente, $usuario, $datos)) {
                continue;
            }

            // Se crea la fila a mano (y no con notify()) para quedarse con el id y
            // poder actualizar el mismo aviso cuando llegue otra foto del grupo.
            $enviadas[$usuario->id] = $usuario->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => AttachmentUploadedNotification::class,
                'data' => $datos,
            ])->getKey();
        }

        $batch->notified_users = $enviadas;
        $batch->saveQuietly();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function actualizar(string $id, User $usuario, array $datos): bool
    {
        $fila = $usuario->notifications()->whereKey($id)->first();

        if (! $fila) {
            return false;
        }

        $fila->update(['data' => $datos, 'read_at' => null]);

        return true;
    }
}
