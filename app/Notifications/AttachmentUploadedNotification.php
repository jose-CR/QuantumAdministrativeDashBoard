<?php

namespace App\Notifications;

use App\Models\AttachmentUploadBatch;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

/**
 * Aviso al panel: alguien del área de ventas subió fotos.
 *
 * Va solo al canal de base de datos (la campana). No manda correo: el taller no tiene
 * SMTP configurado y no lo pidió.
 */
class AttachmentUploadedNotification extends Notification
{
    public function __construct(private readonly AttachmentUploadBatch $batch) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $cantidad = $this->batch->count;
        $titulo = $cantidad === 1
            ? __('ui.notifications.uploads_one', ['name' => $this->batch->uploader_name])
            : __('ui.notifications.uploads_many', ['count' => $cantidad, 'name' => $this->batch->uploader_name]);

        return FilamentNotification::make()
            ->title($titulo)
            ->body($this->batch->summary())
            ->icon('heroicon-o-photo')
            ->color('info')
            ->actions(array_filter([
                ($url = $this->batch::historyUrl()) === null ? null : Action::make('ver')
                    ->label(__('ui.notifications.see_history'))
                    ->url($url)
                    ->markAsRead(),
            ]))
            ->getDatabaseMessage();
    }
}
