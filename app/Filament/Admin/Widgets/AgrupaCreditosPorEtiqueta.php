<?php

namespace App\Filament\Admin\Widgets;

/**
 * Agrupa las filas de créditos por etiqueta del cliente.
 *
 * Un cliente con dos etiquetas aparece en los dos grupos (el total del widget suma
 * los créditos una sola vez). «Sin etiqueta» va siempre al final.
 */
final class AgrupaCreditosPorEtiqueta
{
    /**
     * @param  array<int, array<string, mixed>>  $filas
     * @param  callable(int): string  $cantidad  texto de la columna («3 cuotas», «2 pagos»)
     * @param  string  $campoCantidad  nombre del campo con la cuenta en la fila
     * @return array<int, array{etiqueta: string, total: float, creditos: int, filas: array<int, array<string, mixed>>}>
     */
    public static function armar(array $filas, callable $cantidad, string $campoCantidad): array
    {
        $grupos = [];

        foreach ($filas as $fila) {
            foreach ($fila['tags'] as $etiqueta) {
                $grupos[$etiqueta] ??= [
                    'etiqueta' => $etiqueta,
                    'total' => 0.0,
                    'creditos' => 0,
                    'filas' => [],
                ];

                $grupos[$etiqueta]['total'] += (float) $fila['amount'];
                $grupos[$etiqueta]['creditos']++;
                $grupos[$etiqueta]['filas'][] = $fila + [
                    // Las primas ya traen su propia etiqueta en la columna.
                    'cantidad' => $fila['cantidad'] ?? $cantidad((int) $fila[$campoCantidad]),
                ];
            }
        }

        return collect($grupos)
            ->map(fn (array $grupo): array => array_merge($grupo, [
                'total' => round($grupo['total'], 2),
            ]))
            ->sortBy(fn (array $grupo): array => [
                $grupo['etiqueta'] === __('ui.widgets.no_tag'),
                -$grupo['total'],
            ])
            ->values()
            ->all();
    }
}
