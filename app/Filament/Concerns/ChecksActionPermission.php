<?php

namespace App\Filament\Concerns;

/**
 * Deja que una acción del panel se oculte cuando el usuario no tiene el permiso.
 *
 * Filament no pregunta por permisos al dibujar una `Action`: el botón aparece aunque
 * el rol no tenga la casilla marcada. Igual que con widgets y páginas, el permiso se
 * nombra como lo genera Shield (`Create:Credit`, `View:Inflow`...) y se declara en la
 * propia acción con `->visible(fn () => static::permitido('...'))`.
 */
trait ChecksActionPermission
{
    protected static function permitido(string $permiso): bool
    {
        $usuario = auth()->user();

        if (! $usuario) {
            return false;
        }

        // El super administrador de Shield pasa por un Gate::before que le da todo.
        return $usuario->can($permiso);
    }
}
