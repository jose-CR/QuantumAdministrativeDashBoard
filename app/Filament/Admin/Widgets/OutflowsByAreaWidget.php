<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Concerns\ChecksPanelPermission;
use App\Models\Outflow;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

/**
 * Egresos por área en el rango.
 *
 * Agrupa los gastos y compras de `outflows` por área (sin distinguir
 * mayúsculas: «Taller» y «taller» son la misma). Lo que no tiene área va al
 * final como «Sin área». Es el reflejo de SalespeopleSalesWidget del lado de
 * los ingresos.
 */
class OutflowsByAreaWidget extends TableWidget
{
    use ChecksPanelPermission;

    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('ui.widgets.outflows_by_area'))
            ->description(__('ui.widgets.outflows_by_area_help'))
            ->records(fn (): array => $this->filas())
            ->columns([
                TextColumn::make('area')
                    ->label(__('ui.widgets.area'))
                    ->weight('bold'),

                TextColumn::make('egresos')
                    ->label(__('ui.widgets.outflow_count'))
                    ->numeric(),

                TextColumn::make('monto')
                    ->label(__('ui.widgets.amount'))
                    ->money('usd')
                    ->weight('bold'),
            ])
            ->paginated(false);
    }

    /**
     * @return array<string, array{area: string, egresos: int, monto: float}>
     */
    private function filas(): array
    {
        $desde = ($this->pageFilters ?? [])['startDate'] ?? null;
        $hasta = ($this->pageFilters ?? [])['endDate'] ?? null;

        return Outflow::query()
            ->selectRaw("coalesce(lower(trim(area)), '') as clave, count(*) as egresos, sum(amount) as monto")
            ->when($desde, fn ($query, string $date) => $query->whereDate('invoice_date', '>=', $date))
            ->when($hasta, fn ($query, string $date) => $query->whereDate('invoice_date', '<=', $date))
            ->groupByRaw('1')
            ->orderByDesc('monto')
            ->get()
            ->mapWithKeys(function (object $fila): array {
                $sinArea = $fila->clave === '';

                return [
                    $sinArea ? 'sin-area' : 'a-' . md5($fila->clave) => [
                        'area' => $sinArea ? __('ui.widgets.no_area') : mb_convert_case($fila->clave, MB_CASE_TITLE),
                        'egresos' => (int) $fila->egresos,
                        'monto' => round((float) $fila->monto, 2),
                    ],
                ];
            })
            ->all();
    }
}
