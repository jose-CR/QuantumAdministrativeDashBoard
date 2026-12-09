<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Concerns\ChecksPanelPermission;
use App\Support\Credits\CreditsMonthSummary;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Cuotas que vencen en el rango, agrupadas por ETIQUETA del cliente.
 *
 * Solo entran los créditos con huella digital y cada crédito se identifica con ella.
 * Los grupos se pliegan igual que los adjuntos del cliente, así una etiqueta con
 * muchos créditos no alarga el tablero.
 */
class CreditsDueWidget extends Widget
{
    use ChecksPanelPermission;

    use InteractsWithPageFilters;

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.admin.widgets.credits-due';

    public function render(): View
    {
        $filas = app(CreditsMonthSummary::class)->dueByCredit(
            ($this->pageFilters ?? [])['startDate'] ?? null,
            ($this->pageFilters ?? [])['endDate'] ?? null,
        );

        $grupos = $this->agrupar($filas);

        return view($this->view, [
            'grupos' => $grupos,
            // Un cliente con dos etiquetas aparece en las dos: el total suma los
            // créditos distintos, no las filas.
            'total' => round(collect($filas)->sum('amount'), 2),
            'rango' => $this->range(),
        ]);
    }

    /**
     * Etiqueta → créditos (con su vendedor a la vista en cada fila).
     *
     * @param  array<int, array<string, mixed>>  $filas
     * @return array<int, array{etiqueta: string, total: float, creditos: int, filas: array<int, array<string, mixed>>}>
     */
    private function agrupar(array $filas): array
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
                $grupos[$etiqueta]['filas'][] = $fila;
            }
        }

        return collect($grupos)
            ->map(fn (array $grupo): array => array_merge($grupo, [
                'total' => round($grupo['total'], 2),
            ]))
            // La etiqueta que más vence primero; «Sin etiqueta» al final.
            ->sortBy(fn (array $grupo): array => [
                $grupo['etiqueta'] === __('ui.widgets.no_tag'),
                -$grupo['total'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{from: string, to: string}
     */
    private function range(): array
    {
        $desde = ($this->pageFilters ?? [])['startDate'] ?? null;
        $hasta = ($this->pageFilters ?? [])['endDate'] ?? null;

        return [
            'from' => $desde ? Carbon::parse($desde)->format('d/m/Y') : now()->startOfMonth()->format('d/m/Y'),
            'to' => $hasta ? Carbon::parse($hasta)->format('d/m/Y') : now()->endOfMonth()->format('d/m/Y'),
        ];
    }
}
