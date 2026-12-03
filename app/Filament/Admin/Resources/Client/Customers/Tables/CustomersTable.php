<?php

namespace App\Filament\Admin\Resources\Client\Customers\Tables;

use App\Support\Permissions\ActionPermissions;

use App\Filament\Admin\Actions\PayInstallmentAction;
use App\Filament\Admin\Actions\RefinanceCreditAction;
use App\Models\Customer;
use App\Support\ActividadesEconomicas;
use App\Support\ElSalvadorCatalogo;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use App\Filament\Concerns\TagsColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Notifications\Notification;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use App\Models\Tag;
use App\Support\TagTypes;
use Illuminate\Database\Eloquent\Builder;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('full_name')
                    ->label(__('resources.clients.fields.full_name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('document_type')
                    ->label(__('resources.clients.fields.document_type.document_type'))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('document_number')
                    ->label(__('resources.clients.fields.document_number'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                TagsColumn::make(TagTypes::CUSTOMER, __('resources.clients.fields.tags.tags')),

                TextColumn::make('email')
                    ->label(__('resources.users.email'))
                    ->searchable(),

                TextColumn::make('phone_primary')
                    ->label(__('resources.clients.fields.phones'))
                    ->formatStateUsing(
                        fn ($state, $record) => collect([
                            $state,
                            $record->phone_secondary,
                        ])
                            ->filter()
                            ->implode(' / ')
                    ),

                TextColumn::make('phone_secondary')
                    ->label(__('resources.clients.fields.phone_secondary'))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('nrc')
                    ->label(__('resources.clients.fields.enterprise.nrc'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('economic_activity')
                    ->label(__('resources.clients.fields.enterprise.economic_activity'))
                    ->formatStateUsing(
                        fn ($state) => ActividadesEconomicas::activityName($state)
                    )
                    ->searchable(),

                TextColumn::make('department')
                    ->label(__('resources.clients.fields.enterprise.location'))
                    ->formatStateUsing(
                        fn ($state, $record) => ElSalvadorCatalogo::locationLabel(
                            $record->department,
                            $record->municipality,
                            $record->district
                        )
                    )
                    ->searchable(),

                TextColumn::make('municipality')
                    ->label(__('resources.clients.fields.enterprise.municipality'))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('district')
                    ->label(__('resources.clients.fields.enterprise.distric'))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('address')
                    ->label(__('resources.clients.fields.address'))
                    ->searchable(),

                TextColumn::make('created_at')
                    ->label(__('resources.clients.fields.enterprise.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label(__('resources.clients.fields.enterprise.updated_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->groups([
                Group::make('document_type')
                    ->label(__('resources.clients.fields.document_type.document_type')),
            ])
            ->defaultGroup('document_type')
            ->filters([
                SelectFilter::make('tag')
                    ->label(__('resources.clients.fields.tags.tags'))
                    ->multiple()
                    ->options(fn () => Tag::getWithType(TagTypes::CUSTOMER)->pluck('name', 'name'))
                    ->query(fn (Builder $query, array $data): Builder => filled($data['values'] ?? null)
                        ? $query->withAnyTags($data['values'], TagTypes::CUSTOMER)
                        : $query),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()
                        // La cascada de la base se lleva créditos, cuotas, pagos y
                        // alertas: borrar un cliente con historial es perder la plata.
                        ->modalDescription(fn (Customer $record): ?string => $record->canBeDeleted()
                            ? null
                            : __('notifications.clients.delete.blocked_modal'))
                        ->before(function (DeleteAction $action, Customer $record): void {
                            if ($record->canBeDeleted()) {
                                return;
                            }

                            $resumen = $record->deletionSummary();

                            Notification::make()
                                ->title(__('notifications.clients.delete.blocked_title'))
                                ->body(__('notifications.clients.delete.blocked_body', [
                                    'credits' => $resumen['credits'],
                                    'invoices' => $resumen['invoices'],
                                    'list' => $record->creditsBlockingDeletion()
                                        ->map(fn (array $credito): string => '#' . $credito['id'])
                                        ->take(5)
                                        ->implode(', '),
                                ]))
                                ->danger()
                                ->send();

                            $action->halt();
                        }),
                    PayInstallmentAction::make(),
                    RefinanceCreditAction::make(),
                    Action::make('createCredit')
                        // Mismo permiso que la ficha: sin Create:Credit el alta no se
                        // dibuja ni en la fila del cliente.
                        ->visible(fn (): bool => auth()->user()?->can(ActionPermissions::CREATE_CREDIT) ?? false)
                        ->url(fn (Customer $record): string => route(
                            'filament.admin.resources.credits.loans.create',
                            [
                                'customer' => $record->id,
                            ],
                        )),
                ])
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        // En lote se frena si CUALQUIERA tiene historial: borrar la
                        // mitad en silencio es peor que no borrar nada.
                        ->before(function (DeleteBulkAction $action, \Illuminate\Support\Collection $records): void {
                            $bloqueados = $records->reject(fn ($record) => $record->canBeDeleted());

                            if ($bloqueados->isEmpty()) {
                                return;
                            }

                            Notification::make()
                                ->title(__('notifications.clients.delete.blocked_title'))
                                ->body($bloqueados->take(5)->pluck('full_name')->implode(', '))
                                ->danger()
                                ->send();

                            $action->halt();
                        }),
                ]),
            ]);
    }
}
