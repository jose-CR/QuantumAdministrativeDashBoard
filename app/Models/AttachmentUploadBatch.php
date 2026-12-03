<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un grupo de fotos subidas por la misma persona dentro de la ventana de aviso.
 *
 * Existe para que cuatro imágenes seguidas sean un aviso y no cuatro, y para que el
 * historial siga estando en el panel aunque el usuario borre la campana.
 */
class AttachmentUploadBatch extends Model
{
    protected $fillable = [
        'uploader_id',
        'uploader_name',
        'count',
        'places',
        'notified_users',
        'first_at',
        'last_at',
    ];

    protected function casts(): array
    {
        return [
            'places' => 'array',
            'notified_users' => 'array',
            'first_at' => 'datetime',
            'last_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_id');
    }

    /**
     * Dónde se subieron las fotos, ya legibles («Ficha del cliente», «Inventario»).
     *
     * @return array<int, string>
     */
    public function placeLabels(): array
    {
        return collect($this->places ?? [])
            ->map(function (array $lugar): string {
                $etiqueta = (string) ($lugar['label'] ?? '');
                $nombre = (string) ($lugar['name'] ?? '');

                return trim($etiqueta . ($nombre !== '' ? ' · ' . $nombre : ''));
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Dirección del historial en el panel. Nula si la pantalla todavía no existe
     * (por ejemplo al correr una migración), para que el aviso no reviente.
     */
    public static function historyUrl(): ?string
    {
        try {
            return \App\Filament\Admin\Clusters\Notifications\Resources\UploadBatches\UploadBatchResource::getUrl(panel: 'admin');
        } catch (\Throwable) {
            return null;
        }
    }

    public function summary(): string
    {
        $lugares = $this->placeLabels();

        return $lugares === []
            ? __('ui.notifications.uploads_unknown_place')
            : implode(' · ', $lugares);
    }
}
