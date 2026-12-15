<?php

namespace App\Filament\Admin\Resources\Inventory\PartConsumptions\Schemas;

use App\Models\Article;
use App\Utils\Filament\FilamentSearch;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PartConsumptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Solo repuestos por cantidad: un vehículo serializado no se
                // "consume", se vende o se asigna a un crédito.
                FilamentSearch::searchable(
                    Select::make('article_id')
                        ->label(__('resources.inventory.part_consumption.article'))
                        ->required()
                        ->live(),
                    Article::query()->where('tracking', Article::TRACKING_NONE)->orderBy('name'),
                    ['name', 'sku'],
                    fn (Article $article): string => "{$article->full_name} (stock: {$article->stock})",
                ),

                TextInput::make('quantity')
                    ->label(__('resources.inventory.part_consumption.quantity'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(1)
                    ->required(),

                DatePicker::make('date')
                    ->label(__('resources.inventory.part_consumption.date'))
                    ->default(now()->toDateString())
                    ->required(),

                Textarea::make('note')
                    ->label(__('resources.inventory.part_consumption.note'))
                    ->columnSpanFull(),
            ]);
    }
}
