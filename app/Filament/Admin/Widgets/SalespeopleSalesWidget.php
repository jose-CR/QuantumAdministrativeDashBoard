<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\Administration\Inflows\InflowResource;
use App\Filament\Concerns\ChecksPanelPermission;
use App\Models\Employee;
use App\Models\Inflow;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Collection;

/**
 * Vendido por vendedor en el rango.
 *
 * Suma los ingresos que cada vendedor tiene anotados (`inflows.salesperson`)
 * y los lista de mayor a menor. Solo los vendedores con código VEN-001 y
 * VEN-002 (Francisco Salvador Funes Facundo y Roberto Antonio Campos Osorio)
 * llevan el nombre como enlace al detalle de sus ingresos en el listado de
 * Inflows, filtrado por ese vendedor y por el mismo rango de fechas.
 *
 * Esos dos aparecen siempre en la lista, aunque en el rango no hayan vendido.
 */
class SalespeopleSalesWidget extends TableWidget
{
    use ChecksPanelPermission;

    use InteractsWithPageFilters;

    /** Códigos de empleado cuyos vendedores abren el detalle de sus ingresos. */
    public const LINKED_CODES = ['VEN-001', 'VEN-002'];

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('ui.widgets.salespeople_sales'))
            ->description(__('ui.widgets.salespeople_sales_help'))
            ->records(fn (): array => $this->filas())
            ->columns([
                TextColumn::make('nombre')
                    ->label(__('ui.widgets.salesperson'))
                    ->weight('bold')
                    ->url(fn (array $record): ?string => $record['url'])
                    ->color(fn (array $record): ?string => $record['url'] ? 'primary' : null)
                    ->icon(fn (array $record): ?string => $record['url'] ? 'heroicon-m-arrow-top-right-on-square' : null)
                    ->iconPosition('after'),

                TextColumn::make('ingresos')
                    ->label(__('ui.widgets.inflow_count'))
                    ->numeric(),

                TextColumn::make('vendido')
                    ->label(__('ui.widgets.sold'))
                    ->money('usd')
                    ->weight('bold'),
            ])
            ->paginated(false);
    }

    /**
     * @return array<string, array{nombre: string, ingresos: int, vendido: float, url: ?string}>
     */
    private function filas(): array
    {
        $desde = ($this->pageFilters ?? [])['startDate'] ?? null;
        $hasta = ($this->pageFilters ?? [])['endDate'] ?? null;

        $porNombre = Inflow::query()
            ->selectRaw("coalesce(nullif(trim(salesperson), ''), ?) as vendedor, count(*) as ingresos, sum(amount) as vendido", [__('ui.widgets.no_salesperson')])
            ->when($desde, fn ($query, string $date) => $query->whereDate('date', '>=', $date))
            ->when($hasta, fn ($query, string $date) => $query->whereDate('date', '<=', $date))
            ->groupByRaw('1')
            ->get()
            ->keyBy('vendedor');

        // Los dos vendedores con detalle salen siempre, aunque no tengan ingresos en el rango.
        $vinculados = Employee::query()
            ->whereIn('code', self::LINKED_CODES)
            ->pluck('name', 'code');

        $conCodigo = [];

        foreach ($vinculados as $codigo => $nombre) {
            $conCodigo[$nombre] = $codigo;
        }

        $nombres = collect($porNombre->keys())
            ->merge(array_values($vinculados->all()))
            ->unique()
            ->values();

        $filas = [];

        foreach ($nombres as $nombre) {
            $fila = $porNombre->get($nombre);
            $vinculado = isset($conCodigo[$nombre]);

            $clave = $vinculado ? $conCodigo[$nombre] : 's-' . md5($nombre);

            $filas[$clave] = [
                'nombre' => $nombre,
                'ingresos' => (int) ($fila->ingresos ?? 0),
                'vendido' => round((float) ($fila->vendido ?? 0), 2),
                'url' => $vinculado ? $this->urlDetalle($nombre, $desde, $hasta) : null,
            ];
        }

        return collect($filas)
            ->sortBy([
                fn (array $a, array $b) => $b['vendido'] <=> $a['vendido'],
                fn (array $a, array $b) => strcasecmp($a['nombre'], $b['nombre']),
            ])
            ->all();
    }

    private function urlDetalle(string $nombre, ?string $desde, ?string $hasta): string
    {
        return InflowResource::getUrl('index', [
            'filters' => [
                'employee' => ['value' => $nombre],
                'rango' => ['desde' => $desde, 'hasta' => $hasta],
            ],
        ]);
    }
}
