<?php

namespace App\Filament\Admin\Resources\Client\Gestiones\Tables;

use App\Models\Gestion;
use App\Support\Salespeople;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GestionesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                // Fecha y hora en que se registró la gestión.
                TextColumn::make('created_at')
                    ->label(__('ui.gestion.date'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('persona')
                    ->label(__('ui.gestion.persona'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('numero_telefono')
                    ->label(__('ui.gestion.phone'))
                    ->searchable(),

                TextColumn::make('customer.full_name')
                    ->label(__('ui.gestion.customer'))
                    ->searchable()
                    ->toggleable()
                    ->visible(fn (): bool => ! request()->integer('customer')),

                TextColumn::make('comentario')
                    ->label(__('ui.gestion.comment'))
                    ->wrap()
                    ->limit(120),
            ])
            ->filters([
                SelectFilter::make('persona')
                    ->label(__('ui.gestion.persona'))
                    ->options(fn (): array => Salespeople::all()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
