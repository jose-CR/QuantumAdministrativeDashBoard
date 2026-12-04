<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class Attachment extends Model
{
    protected $fillable = [
        'collection',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'uploaded_by_id',
        'upload_notified_at',
    ];

    protected $appends = [
        'url',
        'extension',
        'is_image',
        'formatted_size',
    ];

    protected static function booted(): void
    {
        // Quién subió el archivo: la tabla no lo guardaba y el aviso a los
        // administradores necesita saber si fue alguien de ventas.
        static::creating(function (Attachment $attachment) {
            $attachment->uploaded_by_id ??= auth()->id();
        });

        static::created(function (Attachment $attachment) {
            app(\App\Services\Notifications\AttachmentUploadNotifier::class)->record($attachment);
        });

        static::deleting(function (Attachment $attachment) {
            // Un comprobante que paga varias cuotas es un solo archivo con varias
            // filas: se borra del disco recién cuando no queda ninguna otra.
            $compartido = static::query()
                ->where('disk', $attachment->disk)
                ->where('path', $attachment->path)
                ->whereKeyNot($attachment->getKey())
                ->exists();

            if (! $compartido) {
                Storage::disk($attachment->disk)->delete($attachment->path);
            }
        });
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    public function getUrlAttribute(): string
    {
        return URL::temporarySignedRoute(
            'attachments.show',
            now()->addMinutes(30),
            ['attachment' => $this->id],
        );
    }

    public function getExtensionAttribute(): string
    {
        return pathinfo($this->original_name, PATHINFO_EXTENSION);
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with($this->mime_type ?? '', 'image/');
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->size;

        if ($bytes < 1024) {
            return "{$bytes} B";
        }

        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return number_format($bytes / 1024 / 1024, 1) . ' MB';
    }
}