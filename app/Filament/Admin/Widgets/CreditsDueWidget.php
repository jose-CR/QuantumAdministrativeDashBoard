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
 * Los grupos se pliegan igual que los adjuntos del cliente.
 */
class CreditsDueWidget extends Widget
{
    use ChecksPanelPermission;

    use InteractsWithPageFilters;

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.admin.widgets.credits-by-tag';

    public function render(): View
    {
        $filas = app(CreditsMonthSummary::class)->dueByCredit(
            ($this->pageFilters ?? [])['startDate'] ?? null,
            ($this->pageFilters ?? [])['endDate'] ?? null,
        );

        return view($this->view, [
            'titulo' => __('ui.widgets.due_by_tag'),
            'vacio' => __('ui.widgets.due_empty'),
            'tono' => 'vencido',
            'rango' => $this->range(),
            'total' => round(collect($filas)->sum('amount'), 2),
            'grupos' => AgrupaCreditosPorEtiqueta::armar(
                $filas,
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
