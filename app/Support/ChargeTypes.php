<?php

namespace App\Support;

/**
 * Qué clase de cobro es un ingreso.
 *
 * Es una clasificación **del momento** y por eso va como lista cerrada y no como
 * etiqueta: no cambia con el tiempo. El estado del crédito (abierto o cerrado) no vive
 * acá: se lee del crédito, que se recalcula con los pagos.
 */
final class ChargeTypes
{
    public const CONTADO = 'contado';
    public const CREDITO = 'credito';
    public const ABONO = 'abono';
    public const OTRO = 'otro';

    public static function all(): array
    {
        return [self::CONTADO, self::CREDITO, self::ABONO, self::OTRO];
    }

    public static function options(): array
    {
        return collect(self::all())
            ->mapWithKeys(fn (string $tipo): array => [$tipo => self::label($tipo)])
            ->all();
    }

    public static function label(?string $tipo): string
    {
        if (blank($tipo)) {
            return __('ui.charge_types.none');
        }

        $clave = 'ui.charge_types.' . $tipo;
        $texto = __($clave);

        return $texto === $clave ? (string) $tipo : $texto;
    }

    public static function color(?string $tipo): string
    {
        return match ($tipo) {
            self::CONTADO => 'success',
            self::CREDITO => 'info',
            self::ABONO => 'warning',
            self::OTRO => 'gray',
            default => 'gray',
        };
    }

    /**
     * Los que se cobran contra un crédito: solo ahí tiene sentido elegir cuál.
     */
    public static function needsCredit(?string $tipo): bool
    {
        return in_array($tipo, [self::CREDITO, self::ABONO], true);
    }
}
