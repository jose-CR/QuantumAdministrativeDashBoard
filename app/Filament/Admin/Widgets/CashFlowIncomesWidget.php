<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Concerns\ChecksPanelPermission;
use App\Models\Inflow;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/**
 * Flujo de caja — parte de INGRESOS.
 *
 * Antes «Flujo de caja» mezclaba entradas y salidas en un solo bloque. Este
 * widget trae solo lo que entró en el rango: Entradas, Cobrado y Por cobrar.
 * Las salidas viven en CashFlowOutflowsWidget.
 */
class CashFlowIncomesWidget extends StatsOverviewWidget
{
    use ChecksPanelPermission;

    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getHeading(): ?string
    {
        return __('ui.widgets.incomes');
    }

    protected function getStats(): array
    {
        $entradas = (float) $this->inflows()->sum('amount');
        $cobrado = (float) $this->inflows()->sum('amount_paid');

        return [
            Stat::make(__('ui.widgets.inflows'), $this->money($entradas))
                ->description(__('ui.widgets.inflows_desc'))
                ->color('success'),

            Stat::make(__('ui.widgets.collected'), $this->money($cobrado))
                ->description(__('ui.widgets.collected_desc'))
                ->color('info'),

            Stat::make(__('ui.widgets.receivable'), $this->money($entradas - $cobrado))
                ->description(__('ui.widgets.receivable_desc'))
                ->color('warning'),
        ];
    }

    /**
     * @return Builder<Inflow>
     */
    private function inflows(): Builder
    {
        return Inflow::query()
            ->when(
                ($this->pageFilters ?? [])['startDate'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('date', '>=', $date),
            )
            ->when(
                ($this->pageFilters ?? [])['endDate'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('date', '<=', $date),
            );
    }

    private function money(float $amount): string
    {
        return Number::currency($amount, 'USD');
    }
}
