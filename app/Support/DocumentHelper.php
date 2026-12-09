<?php

namespace App\Support;

/**
 * Máscaras de los números que se escriben con guiones.
 *
 * El formato se aplica en el formulario (Filament `->mask()`), no en la base: lo
 * guardado es lo que la persona escribió. Un tipo sin máscara (pasaporte, carné)
 * devuelve null y el campo queda libre.
 */
class DocumentHelper
{
    public static function mask(?string $type): ?string
    {
        if ($type === null) {
            return null;
        }

        return match ($type) {
            'DUI' => '99999999-9',
            'NIT' => '9999-999999-999-9',
            // NRC de Hacienda: 6 dígitos, guion y el dígito de control.
            'NRC' => '999999-9',
            'PHONE' => '9999-9999',
            default => null,
        };
    }
}
