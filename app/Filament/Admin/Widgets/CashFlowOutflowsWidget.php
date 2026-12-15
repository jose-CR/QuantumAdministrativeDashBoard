<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Concerns\ChecksPanelPermission;
use App\Models\Inflow;
use App\Models\Outflow;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/**
 * Flujo de caja — parte de EGRESOS.
 *
 * Muestra lo que salió en el rango y el Balance del período (entradas menos
 * salidas). La parte de ingresos vive en CashFlowIncomesWidget.
 */
class CashFlowOutflowsWidget extends StatsOverviewWidget
{
    use ChecksPanelPermission;

    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected ?string $pollingInterval = null;

    protected function getHeading(): ?string
    {
        return __('ui.widgets.expenses');
    }

    protected function getStats(): array
    {
        $entradas = (float) $this->inRange(Inflow::class, 'date');
        $salidas = (float) $this->inRange(Outflow::class, 'invoice_date');
        $balance = $entradas - $salidas;

        return [
            Stat::make(__('ui.widgets.outflows'), $this->money($salidas))
                ->description(__('ui.widgets.outflows_desc'))
                ->color('danger'),

            Stat::make(__('ui.widgets.balance'), $this->money($balance))
                ->description(__('ui.widgets.balance_desc'))
                ->color($balance >= 0 ? 'success' : 'danger'),
        ];
    }

    /**
     * @param  class-string<Inflow|Outflow>  $model
     */
    private function inRange(string $model, string $dateColumn, string $sumColumn = 'amount'): float
    {
        return (float) $model::query()
            ->when(
                ($this->pageFilters ?? [])['startDate'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate($dateColumn, '>=', $date),
            )
            ->when(
                ($this->pageFilters ?? [])['endDate'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate($dateColumn, '<=', $date),
            )
            ->sum($sumColumn);
    }

    private function money(float $amount): string
    {
        return Number::currency($amount, 'USD');
    }
}
