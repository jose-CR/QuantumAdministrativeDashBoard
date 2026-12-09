<?php

namespace App\Filament\Admin\Actions;

use App\Filament\Concerns\ChecksActionPermission;
use App\Models\Credit;
use App\Support\Credits\CreditFingerprint;
use App\Support\Permissions\ActionPermissions;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

/**
 * Sella con su huella digital un crédito viejo (los nuevos la reciben al crearse).
 *
 * Se oculta cuando el crédito ya tiene huella: no hay nada que hacer.
 */
class CreateFingerprintAction extends Action
{
    use ChecksActionPermission;

    public static function getDefaultName(): ?string
    {
        return 'crearHuella';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('ui.fingerprint.action'))
            ->icon('heroicon-o-finger-print')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(fn (Model $record): string => __('ui.fingerprint.heading', ['id' => $record->getKey()]))
            ->modalDescription(__('ui.fingerprint.description'))
            ->modalSubmitActionLabel(__('ui.fingerprint.submit'))
            // Solo créditos sin huella y con el permiso del botón.
            ->visible(fn (Model $record): bool => $record instanceof Credit
                && ! CreditFingerprint::has($record)
                && (bool) static::permitido(ActionPermissions::CREATE_FINGERPRINT))
            ->action(function (Model $record): void {
                CreditFingerprint::assign($record);

                Notification::make()
                    ->title(__('ui.fingerprint.done_title'))
                    ->body(__('ui.fingerprint.done_body', ['id' => $record->getKey()]))
                    ->success()
                    ->send();

                $record->refresh();
            });
    }
}
