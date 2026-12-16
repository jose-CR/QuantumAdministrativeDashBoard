<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\Administration\Inflows\InflowResource;
use App\Filament\Concerns\ChecksPanelPermission;
use App\Models\Employee;
use App\Models\EmployeeSetting;
use App\Models\Inflow;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

/**
 * Vendido por vendedor en el rango.
 *
 * Lista solo a los empleados ACTIVOS con código de vendedor (prefijo VEN-):
 * suma lo COBRADO que cada uno tiene anotado (`inflows.amount_paid`) y los
 * ordena de mayor a menor. Las facturas pendientes no cuentan; lo que esté a
 * nombre de alguien sin ese código (o inactivo) no entra.
 *
 * Solo los vendedores con código VEN-001 y VEN-002 (Francisco Salvador Funes
 * Facundo y Roberto Antonio Campos Osorio) llevan el nombre como enlace al
 * detalle de sus ingresos en el listado de Inflows, filtrado por ese vendedor
 * y por el mismo rango de fechas.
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

        $vendedores = Employee::query()
            ->where('status', Employee::STATUS_ACTIVE)
            ->where('code', 'like', EmployeeSetting::salespersonPrefix() . '%')
            ->orderBy('name')
            ->get(['code', 'name']);

        $totales = Inflow::query()
            ->selectRaw('lower(trim(salesperson)) as clave, count(*) as ingresos, sum(amount_paid) as vendido')
            ->when($desde, fn ($query, string $date) => $query->whereDate('date', '>=', $date))
            ->when($hasta, fn ($query, string $date) => $query->whereDate('date', '<=', $date))
            ->groupByRaw('1')
            ->get()
            ->keyBy('clave');

        $filas = [];

        foreach ($vendedores as $vendedor) {
            $fila = $totales->get(mb_strtolower(trim($vendedor->name)));

            $filas[$vendedor->code] = [
                'nombre' => $vendedor->name,
                'ingresos' => (int) ($fila->ingresos ?? 0),
                'vendido' => round((float) ($fila->vendido ?? 0), 2),
                'url' => in_array($vendedor->code, self::LINKED_CODES, true)
                    ? $this->urlDetalle($vendedor->name, $desde, $hasta)
                    : null,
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
