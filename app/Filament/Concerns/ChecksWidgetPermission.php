<?php

namespace App\Filament\Concerns;

/**
 * Un widget se muestra solo si el usuario tiene su permiso (`View:NombreDelWidget`).
 *
 * Filament deja `Widget::canView()` en `true` por defecto, así que sin esto un usuario
 * sin permisos seguía viendo todos los widgets del tablero aunque en Shield estuvieran
 * desmarcados. Los módulos sí se ocultaban porque pasan por su policy.
 */
trait ChecksWidgetPermission
{
    public static function canView(): bool
    {
        $usuario = auth()->user();

        if (! $usuario) {
            return false;
        }

        // El super administrador de Shield pasa por un Gate::before que le da todo.
        return $usuario->can('View:' . class_basename(static::class));
    }
}
