<?php

namespace App\Support\Credits;

use App\Models\Credit;

/**
 * Huella digital de un crédito.
 *
 * Sella la identidad financiera del crédito para que se note si alguien la cambia
 * por fuera del panel: se calcula un HMAC-SHA256 con la clave de la aplicación, así
 * que no se puede reconstruir con solo conocer los datos.
 *
 * Qué sella (y qué NO):
 *  - sí: el cliente, los montos, el plazo y la fecha de inicio;
 *  - no: el saldo, el estado ni los pagos. Si incluyera esos valores, la huella se
 *    rompería sola cada vez que alguien paga una cuota.
 *
 * Las modificaciones hechas desde el panel regeneran la huella (son legítimas); una
 * edición por fuera de la aplicación deja la huella vieja y no cuadra.
 */
final class CreditFingerprint
{
    /** Campos que forman la huella, en orden fijo. */
    public const CAMPOS = [
        'id',
        'customer_id',
        'initial_amount',
        'down_payment',
        'financed_amount',
        'installments',
        'start_date',
        'total_amount',
    ];

    /**
     * Huella del crédito tal como está ahora.
     */
    public static function make(Credit $credit): string
    {
        return hash_hmac('sha256', self::payload($credit), self::key());
    }

    /**
     * ¿La huella guardada coincide con los datos actuales?
     *
     * Un crédito sin huella devuelve false: todavía no se selló.
     */
    public static function verify(Credit $credit): bool
    {
        $guardada = (string) $credit->huella;

        if ($guardada === '') {
            return false;
        }

        return hash_equals($guardada, self::make($credit));
    }

    public static function has(Credit $credit): bool
    {
        return filled($credit->huella);
    }

    /**
     * Sella el crédito si todavía no tiene huella.
     */
    public static function assign(Credit $credit): bool
    {
        if (self::has($credit)) {
            return false;
        }

        // `forceFill` porque `huella` no es asignable desde formularios: solo la
        // escribe esta clase.
        $credit->forceFill(['huella' => self::make($credit)])->saveQuietly();

        return true;
    }

    /**
     * Vuelve a sellar (después de una corrección hecha desde el panel).
     */
    public static function refresh(Credit $credit): void
    {
        $credit->forceFill(['huella' => self::make($credit)])->saveQuietly();
    }

    /**
     * Texto sellado, con los valores normalizados para que no dependa del formato:
     * los montos van con dos decimales y la fecha sin hora.
     */
    private static function payload(Credit $credit): string
    {
        $valores = [
            (string) $credit->getKey(),
            (string) $credit->customer_id,
            self::monto($credit->initial_amount),
            self::monto($credit->down_payment),
            self::monto($credit->financed_amount),
            (string) (int) $credit->installments,
            $credit->start_date?->toDateString() ?? '',
            self::monto($credit->total_amount),
        ];

        return implode('|', $valores);
    }

    private static function monto(mixed $valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }

    /**
     * Clave del sello: la de la aplicación. Sin ella el HMAC no se puede reproducir.
     */
    private static function key(): string
    {
        return (string) config('app.key');
    }
}
