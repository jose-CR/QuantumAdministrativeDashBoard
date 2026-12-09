<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Concerns\ChecksPanelPermission;
use App\Support\Credits\CreditsMonthSummary;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Cobrado en el rango, agrupado por ETIQUETA del cliente.
 *
 * Solo entran los créditos con huella digital; cada fila es un crédito con lo que
 * entró por caja en el rango (o el pago registrado si no hubo ingreso ese día).
 */
class CreditsCollectedWidget extends Widget
{
    use ChecksPanelPermission;

    use InteractsWithPageFilters;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.admin.widgets.credits-by-tag';

    public function render(): View
    {
        $filas = app(CreditsMonthSummary::class)->collectedByCredit(
            ($this->pageFilters ?? [])['startDate'] ?? null,
            ($this->pageFilters ?? [])['endDate'] ?? null,
        );

        return view($this->view, [
            'titulo' => __('ui.widgets.credits_collected_by_tag'),
            'vacio' => __('ui.widgets.collected_empty'),
            'tono' => 'cobrado',
            'rango' => $this->range(),
            'total' => round(collect($filas)->sum('amount'), 2),
            'grupos' => AgrupaCreditosPorEtiqueta::armar(
                $filas,
                // Cuántas cuotas se pagaron, no cuántos movimientos hubo.
                fn (int $cuotas): string => trans_choice('ui.widgets.installment_count', $cuotas),
                'installments',
            ),
        ]);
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
