<?php

namespace App\Filament\Concerns;

/**
 * Hace que un Widget o una Página respeten su permiso de Shield (`View:<Clase>`).
 *
 * Filament deja las dos compuertas abiertas por defecto:
 *   - `Widget::canView()`   devuelve true
 *   - `Page::canAccess()`   devuelve true («custom pages allow access for all»)
 *
 * Por eso un usuario con los permisos desmarcados seguía viendo las tarjetas del tablero
 * y podía entrar a las páginas propias. Los recursos sí se ocultaban porque pasan por su
 * policy, y eso hacía que el problema pareciera solo de widgets.
 *
 * Con este trait, el permiso se llama igual que lo genera Shield para cada clase:
 * `View:CashFlowStatsWidget`, `View:DataTransfer`, `View:Dashboard`...
 */
trait ChecksPanelPermission
{
    protected static function hasPanelPermission(): bool
    {
        $usuario = auth()->user();

        if (! $usuario) {
            return false;
        }

        // El super administrador de Shield pasa por un Gate::before que le da todo.
        return $usuario->can('View:' . class_basename(static::class));
    }

    public static function canView(): bool
    {
        return static::hasPanelPermission();
    }

    public static function canAccess(): bool
    {
        return static::hasPanelPermission();
    }
}
