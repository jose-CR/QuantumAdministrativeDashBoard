<?php

namespace App\Filament\Admin\Resources\Administration\Inflows\Tables;

use App\Filament\Admin\Resources\Administration\Inflows\InflowResource;
use App\Filament\Admin\Actions\ManageTagsAction;
use App\Filament\Concerns\TagsColumn;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Inflow;
use App\Models\Tag;
use App\Support\ChargeTypes;
use App\Support\CreditStatus;
use App\Support\DocumentTypes;
use App\Support\PaymentStatus;
use App\Support\TagTypes;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use App\Filament\Concerns\MonthFilter;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InflowsTable
{
    public static function configure(Table $table): Table
    {
        $editUrl = fn (Inflow $record): string => InflowResource::getUrl('edit', ['record' => $record]);

        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->label(__('resources.flow.inflow.cod_invoice'))
                    ->searchable(),
                
                TextColumn::make('document_type')
                    ->label(__('ui.document_types.label'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => DocumentTypes::label($state))
                    ->color(fn (?string $state): string => DocumentTypes::color($state)),

                TextColumn::make('date')
                    ->date()
                    ->label(__('resources.flow.inflow.date')),

                TextColumn::make('customer.full_name')
                    ->label(__('resources.flow.inflow.client'))
                    ->searchable(),

                TextColumn::make('amount')
                    ->money('usd')
                    ->label(__('resources.flow.inflow.amount'))
                    ->summarize(Sum::make()->label(__('ui.tables.total'))->money('usd')),

                TextColumn::make('amount_paid')
                    ->money('usd')
                    ->label(__('resources.flow.inflow.amount_paid'))
                    ->color(fn (Inflow $record): string => (float) $record->amount_paid > 0 ? 'success' : 'gray')
                    ->summarize(Sum::make()->label('Cobrado')->money('usd')),

                TextColumn::make('receivable')
                    ->money('usd')
                    ->label(__('resources.flow.inflow.receivable'))
                    ->color(fn (Inflow $record): string => (float) $record->receivable > 0 ? 'danger' : 'gray'),

                TextColumn::make('payment_method')
                    ->label(__('resources.flow.inflow.payment_method'))
                    ->formatStateUsing(fn (?string $state): string => PaymentStatus::methodLabel($state)),

                TextColumn::make('transfer_number')
                    ->label(__('resources.flow.inflow.transfer_number')),

                TextColumn::make('bank.name')
                    ->label(__('resources.clients.fields.bank')),

                TextColumn::make('transfer_date')
                    ->date()
                    ->label(__('resources.flow.inflow.transfer_date')),

                TextColumn::make('payment_status')
                    ->badge()
                    ->label(__('resources.flow.inflow.payment_status'))
                    ->formatStateUsing(fn (?string $state): string => PaymentStatus::label($state))
                    ->color(fn (?string $state): string => PaymentStatus::color($state)),

                TextColumn::make('charge_type')
                    ->label(__('ui.inflow.charge_type'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ChargeTypes::label($state))
                    ->color(fn (?string $state): string => ChargeTypes::color($state)),

                // El estado del crédito se lee del crédito: no se guarda en el ingreso.
                TextColumn::make('credit_id')
                    ->label(__('ui.inflow.credit'))
                    ->badge()
                    ->formatStateUsing(fn ($state, Inflow $record): string => $record->credit
                        ? '#' . $record->credit->id . ' · ' . CreditStatus::label($record->credit->status)
                        : '—')
                    ->color(fn (Inflow $record): string => $record->credit
                        ? CreditStatus::color($record->credit->status)
                        : 'gray')
                    // Oculta por defecto: las entradas viejas no tienen crédito y la
                    // columna solo mostraba guiones. Se activa desde el selector de
                    // columnas cuando se necesita.
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),

                TextColumn::make('salesperson')
                    ->label(__('resources.flow.inflow.salesperson'))
                    ->placeholder(__('ui.inflow.no_salesperson'))
                    ->searchable(),

                // Etiquetas del ingreso (tipo inflow). Se editan con la acción
                // «Etiquetas» del menú de cada fila. Oculta por defecto para no
                // ocupar ancho mientras no se usen.
                TagsColumn::make(TagTypes::INFLOW, __('ui.tags.plural'))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('items_count')
                    ->label(__('ui.tables.items'))
                    ->counts('items')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'info' : 'gray')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "{$state} artículo(s)" : '—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('attachments_count')
                    ->label(__('resources.flow.attachment'))
                    ->counts('attachments')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'gray')
                    ->formatStateUsing(fn (int $state) => $state > 0 ? "{$state} archivo(s)" : __('ui.tables.no_attachments')),
            ])
            ->filters([
                MonthFilter::make(Inflow::class, 'date'),

                SelectFilter::make('payment_status')
                    ->label(__('resources.flow.inflow.payment_status'))
                    ->options([
                        'pending' => __('resources.clients.statuses.pending'),
                        'partial' => __('resources.clients.statuses.partial'),
                        'paid' => __('resources.clients.statuses.paid'),
                    ]),

                SelectFilter::make('payment_method')
                    ->label(__('resources.flow.inflow.payment_method'))
                    ->options([
                        'cash' => __('resources.credits.clients.pay_installment.payment_methods.cash'),
                        'card' => __('resources.credits.clients.pay_installment.payment_methods.card'),
                        'transfer' => __('resources.credits.clients.pay_installment.payment_methods.transfer'),
                        'cheque' => __('resources.credits.clients.pay_installment.payment_methods.cheque'),
                        'quedan' => __('resources.credits.clients.pay_installment.payment_methods.quedan'),
                    ]),

                SelectFilter::make('document_type')
                    ->label(__('ui.document_types.label'))
                    ->options(DocumentTypes::options(DocumentTypes::inflow())),

                SelectFilter::make('charge_type')
                    ->label(__('ui.inflow.charge_type'))
                    ->options(ChargeTypes::options()),

                // Etiqueta del cliente: sirve para ver, por ejemplo, solo lo de mayoristas.
                SelectFilter::make('tag')
                    ->label(__('resources.clients.fields.tags.tags'))
                    ->multiple()
                    ->options(fn (): array => Tag::getWithType(TagTypes::CUSTOMER)->pluck('name', 'name')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['values'] ?? null)
                        ? $query->whereHas('customer', fn (Builder $cliente): Builder => $cliente
                            ->withAnyTags($data['values'], TagTypes::CUSTOMER))
                        : $query),

                // Empleado: se compara contra el vendedor anotado en la entrada. La
                // entrada guarda el nombre escrito, no el id del empleado.
                SelectFilter::make('employee')
                    ->label(__('models.employees.singular'))
                    ->options(fn (): array => Employee::query()->orderBy('name')->pluck('name', 'name')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereRaw('lower(salesperson) = ?', [mb_strtolower((string) $data['value'])])
                        : $query),

                Filter::make('rango')
                    ->label(__('ui.tables.date_range'))
                    ->form([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['desde'] ?? null, fn (Builder $q, $fecha) => $q->whereDate('date', '>=', $fecha))
                        ->when($data['hasta'] ?? null, fn (Builder $q, $fecha) => $q->whereDate('date', '<=', $fecha))),

                // Los parciales viejos no tienen monto cobrado: hay que revisarlos
                // a mano porque el dato no se registró nunca.
                Filter::make('parciales_sin_cobro')
                    ->label(__('ui.tables.partials_without_payment'))
                    ->query(fn (Builder $query): Builder => $query
                        ->where('payment_status', 'partial')
                        ->where('amount_paid', '<=', 0)),
            ])
            // Sin esto Postgres devuelve las filas en el orden que quiere y una
            // factura del 15 aparece entre las del 20.
            ->defaultSort('date', 'desc')
            ->persistSortInSession()
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->url($editUrl),
                    DeleteAction::make(),

                    Action::make('verAdjuntos')
                        ->label(__('resources.flow.attachment'))
                        ->icon('heroicon-o-paper-clip')
                        ->modalHeading(__('resources.flow.attachment'))
                        ->modalContent(fn (Inflow $record) => view('filament.modals.attachments', [
                            'attachments' => $record->attachments,
                        ]))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel(__('resources.flow.close')),

                    ManageTagsAction::make(TagTypes::INFLOW),
                ])
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
