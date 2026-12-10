<?php

namespace App\Filament\Admin\Resources\Administration\Outflows\Tables;

use App\Filament\Admin\Actions\ManageTagsAction;
use App\Filament\Admin\Resources\Administration\Outflows\OutflowResource;
use App\Filament\Concerns\TagsColumn;
use App\Models\Outflow;
use App\Support\DocumentTypes;
use App\Support\TagTypes;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use App\Filament\Concerns\MonthFilter;
use App\Models\Tag;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class OutflowsTable
{
    public static function configure(Table $table): Table
    {
        $editUrl = fn (Outflow $record): string => OutflowResource::getUrl('edit', ['record' => $record]);

        return $table
            ->columns([
                TextColumn::make('invoice_date')
                    ->date()
                    ->label(__('resources.flow.outflow.date')),

                TextColumn::make('company')
                    ->label(__('resources.flow.outflow.company'))
                    ->searchable(),

                TextColumn::make('document_type')
                    ->label(__('ui.document_types.label'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => DocumentTypes::label($state))
                    ->color(fn (?string $state): string => DocumentTypes::color($state)),

                TextColumn::make('invoice_code')
                    ->label(__('resources.flow.outflow.cod_invoice'))
                    ->searchable(),

                TextColumn::make('quantity')
                    ->label(__('resources.flow.outflow.quantity'))
                    ->summarize(Sum::make()->label(__('ui.tables.items'))),

                TextColumn::make('amount')
                    ->money('usd')
                    ->label(__('resources.flow.outflow.amount'))
                    // En Egresos el resumen es lo que se gastó: no hay «Cobrado».
                    ->summarize(Sum::make()->label(__('resources.flow.outflow.amount'))->money('usd')),

                TextColumn::make('source')->label(__('resources.flow.outflow.source')),

                TextColumn::make('area')
                    ->label(__('resources.flow.outflow.area'))
                    ->searchable(),

                // Etiquetas de la salida (motivo del gasto: combustible, repuesto,
                // garantía…). Son cosas que se inventan sobre la marcha; los estados
                // (abierto/cerrado) no van acá, se derivan.
                TagsColumn::make(TagTypes::OUTFLOW, __('resources.clients.fields.tags.tags')),

                TextColumn::make('items_count')
                    ->label(__('ui.tables.items'))
                    ->counts('items')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'info' : 'gray')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "{$state} artículo(s)" : '—'),

                TextColumn::make('attachments_count')
                    ->label(__('resources.flow.attachment'))
                    ->counts('attachments')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'gray')
                    ->formatStateUsing(fn (int $state) => $state > 0 ? "{$state} archivo(s)" : __('ui.tables.no_attachments')),
            ])
            ->filters([
                MonthFilter::make(Outflow::class, 'invoice_date'),

                SelectFilter::make('document_type')
                    ->label(__('ui.document_types.label'))
                    ->options(DocumentTypes::options(DocumentTypes::outflow())),

                // Rango de fechas: el filtro de mes no sirve para cortar una quincena
                // ni para comparar contra un cierre.
                Filter::make('rango')
                    ->label(__('ui.tables.date_range'))
                    ->form([
                        DatePicker::make('desde')->label(__('ui.tables.from')),
                        DatePicker::make('hasta')->label(__('ui.tables.to')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['desde'] ?? null, fn (Builder $consulta, $fecha): Builder => $consulta
                            ->whereDate('invoice_date', '>=', $fecha))
                        ->when($data['hasta'] ?? null, fn (Builder $consulta, $fecha): Builder => $consulta
                            ->whereDate('invoice_date', '<=', $fecha))),

                // Área y empresa se comparan sin mayúsculas: en la base conviven «Taller»
                // y «taller», «freund» y «Freund». Si no, el filtro esconde la mitad.
                SelectFilter::make('area')
                    ->label(__('resources.flow.outflow.area'))
                    ->multiple()
                    ->options(fn (): array => self::columnaNormalizada('area'))
                    ->query(fn (Builder $query, array $data): Builder => self::filtrarTexto($query, 'area', $data['values'] ?? [])),

                SelectFilter::make('company')
                    ->label(__('resources.flow.outflow.company'))
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => self::columnaNormalizada('company'))
                    ->query(fn (Builder $query, array $data): Builder => self::filtrarTexto($query, 'company', $data['values'] ?? [])),

                // Motivo del gasto (combustible, repuesto, garantía…).
                SelectFilter::make('tag')
                    ->label(__('resources.clients.fields.tags.tags'))
                    ->multiple()
                    ->options(fn (): array => Tag::getWithType(TagTypes::OUTFLOW)->pluck('name', 'name')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['values'] ?? null)
                        ? $query->withAnyTags($data['values'], TagTypes::OUTFLOW)
                        : $query),

                Filter::make('monto')
                    ->label(__('ui.tables.amount_range'))
                    ->form([
                        TextInput::make('desde')->label(__('ui.tables.amount_from'))->numeric(),
                        TextInput::make('hasta')->label(__('ui.tables.amount_to'))->numeric(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['desde'] ?? null, fn (Builder $consulta, $monto): Builder => $consulta
                            ->where('amount', '>=', $monto))
                        ->when($data['hasta'] ?? null, fn (Builder $consulta, $monto): Builder => $consulta
                            ->where('amount', '<=', $monto))),

                // Lo que mira la auditoría: egresos cargados a medias.
                SelectFilter::make('calidad')
                    ->label(__('ui.tables.data_quality'))
                    ->options([
                        'sin_adjunto' => __('ui.tables.quality_no_attachment'),
                        'sin_articulos' => __('ui.tables.quality_no_items'),
                        'sin_tipo' => __('ui.tables.quality_no_document_type'),
                        'sin_area' => __('ui.tables.quality_no_area'),
                        'fecha_invalida' => __('ui.tables.quality_bad_date'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => self::filtrarCalidad($query, $data['value'] ?? null)),

                SelectFilter::make('source')
                    ->label(__('resources.flow.outflow.source'))
                    ->options(fn (): array => self::columnaNormalizada('source'))
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereRaw('lower(trim(source)) = ?', [mb_strtolower((string) $data['value'])])
                        : $query),
            ])
            // Más reciente primero: la última compra es la que se mira.
            ->defaultSort('invoice_date', 'desc')
            ->persistSortInSession()
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->recordActions([
                EditAction::make()
                    ->url($editUrl),
                DeleteAction::make()
                    ->modalHeading(fn (Outflow $record): string => __('resources.flow.delete') . ' ' . $record->invoice_code),
                ManageTagsAction::make(TagTypes::OUTFLOW),

                Action::make('verAdjuntos')
                    ->label(__('resources.flow.see_attachment'))
                    ->icon('heroicon-o-paper-clip')
                    ->modalHeading(__('resources.flow.attachment'))
                    ->modalContent(fn (Outflow $record) => view('filament.modals.attachments', [
                        'attachments' => $record->attachments,
                    ]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('resources.flow.close')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Valores distintos de una columna, en minúsculas y legibles.
     *
     * En la base conviven «Taller» y «taller» como si fueran dos áreas: el filtro
     * muestra una sola opción y trae las dos.
     *
     * @return array<string, string>
     */
    private static function columnaNormalizada(string $columna): array
    {
        return DB::table('outflows')
            ->selectRaw("distinct lower(trim({$columna})) as valor")
            ->whereRaw("coalesce(trim({$columna}), '') <> ''")
            ->orderBy('valor')
            ->pluck('valor', 'valor')
            ->map(fn (string $valor): string => mb_convert_case($valor, MB_CASE_TITLE))
            ->all();
    }

    /**
     * Filtra por una o varias opciones de texto, sin distinguir mayúsculas.
     *
     * @param  array<int, mixed>  $valores
     */
    private static function filtrarTexto(Builder $query, string $columna, array $valores): Builder
    {
        $valores = array_values(array_filter($valores, fn ($valor): bool => filled($valor)));

        if ($valores === []) {
            return $query;
        }

        $marcas = implode(', ', array_fill(0, count($valores), '?'));

        return $query->whereRaw("lower(trim({$columna})) in ({$marcas})", $valores);
    }

    /**
     * Egresos con la carga incompleta: es lo que revisa la auditoría.
     */
    private static function filtrarCalidad(Builder $query, ?string $caso): Builder
    {
        return match ($caso) {
            'sin_adjunto' => $query->whereDoesntHave('attachments'),
            'sin_articulos' => $query->whereDoesntHave('items'),
            'sin_tipo' => $query->where(fn (Builder $sub): Builder => $sub
                ->whereNull('document_type')
                ->orWhere('document_type', '')),
            'sin_area' => $query->whereRaw("coalesce(trim(area), '') = ''"),
            // Una fecha del año 0026 se escapa de todos los cierres.
            'fecha_invalida' => $query->where('invoice_date', '<', '2000-01-01'),
            default => $query,
        };
    }
}
