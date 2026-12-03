<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Los parámetros de empleados: una sola fila que se ajusta desde el panel.
 *
 * Guarda el prefijo del código de vendedor (`VEN-`), que antes era una constante en el
 * código: cambiarlo obligaba a editar PHP y desplegar.
 */
class EmployeeSetting extends Model
{
    /** Lo que se usa si todavía no hay fila guardada. */
    public const DEFAULT_SALESPERSON_PREFIX = 'VEN-';

    protected $fillable = [
        'salesperson_code_prefix',
        'updated_by',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'salesperson_code_prefix' => self::DEFAULT_SALESPERSON_PREFIX,
        ]);
    }

    /**
     * Prefijo vigente, normalizado: en mayúsculas y terminado en guion, para que el
     * código quede siempre `VEN-0001` y no `ven0001` o `VEN0001`.
     */
    public static function salespersonPrefix(): string
    {
        return static::normalizePrefix(static::current()->salesperson_code_prefix);
    }

    public static function normalizePrefix(?string $prefix): string
    {
        $limpio = strtoupper(trim((string) $prefix));
        $limpio = rtrim($limpio, '-');

        return $limpio === ''
            ? self::DEFAULT_SALESPERSON_PREFIX
            : $limpio . '-';
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
