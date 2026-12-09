<?php

namespace App\Filament\Admin\Resources\Client\Gestiones\Schemas;

use App\Support\DocumentHelper;
use App\Support\Salespeople;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GestionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->label(__('ui.gestion.customer'))
                    ->relationship('customer', 'full_name')
                    ->searchable()
                    ->preload()
                    ->required(),

                // Quién hizo la gestión: las personas con código de vendedor.
                Select::make('persona')
                    ->label(__('ui.gestion.persona'))
                    // El valor guardado se ofrece siempre: si el vendedor ya no está
                    // en la plantilla, la gestión vieja se sigue pudiendo editar.
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search, ?string $state): array => array_replace(
                        filled($state) ? [$state => $state] : [],
                        Salespeople::search($search),
                    ))
                    ->getOptionLabelUsing(fn (?string $value): ?string => $value)
                    ->native(false)
                    ->required(),

                TextInput::make('numero_telefono')
                    ->label(__('ui.gestion.phone'))
                    ->mask(fn () => DocumentHelper::mask('PHONE'))
                    ->required()
                    ->maxLength(25),

                Textarea::make('comentario')
                    ->label(__('ui.gestion.comment'))
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }
}
