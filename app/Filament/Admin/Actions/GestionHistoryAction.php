<?php

namespace App\Filament\Admin\Actions;

use App\Filament\Admin\Resources\Client\Gestiones\GestionResource;
use App\Filament\Concerns\ChecksActionPermission;
use App\Support\Permissions\ActionPermissions;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * Abre la historia de gestiones del cliente: listar, editar y borrar.
 */
class GestionHistoryAction extends Action
{
    use ChecksActionPermission;

    public static function getDefaultName(): ?string
    {
        return 'historialGestiones';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('ui.gestion.history'))
            ->icon('heroicon-o-clock')
            ->color('gray')
            // Siempre disponible con el permiso: si estuviera solo cuando hay
            // gestiones, no habría forma de entrar a ver la historia vacía.
            ->visible(fn (): bool => (bool) static::permitido(ActionPermissions::GESTION_HISTORY))
            ->url(fn (Model $record): string => GestionResource::getUrl('index', [
                'customer' => $record->getKey(),
            ]));
    }
}
