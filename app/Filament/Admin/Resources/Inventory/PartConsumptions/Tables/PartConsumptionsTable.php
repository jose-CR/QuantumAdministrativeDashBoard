<?php

namespace App\Filament\Admin\Resources\Inventory\PartConsumptions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PartConsumptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label(__('resources.inventory.part_consumption.date'))
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('article.name')
                    ->label(__('resources.inventory.part_consumption.article'))
                    ->searchable(),

                TextColumn::make('quantity')
                    ->label(__('resources.inventory.part_consumption.quantity'))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('note')
                    ->label(__('resources.inventory.part_consumption.note'))
                    ->limit(40)
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label(__('resources.inventory.part_consumption.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
