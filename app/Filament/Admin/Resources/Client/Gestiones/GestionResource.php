<?php

namespace App\Filament\Admin\Resources\Client\Gestiones;

use App\Filament\Admin\Resources\Client\Gestiones\Pages\EditGestiones;
use App\Filament\Admin\Resources\Client\Gestiones\Pages\ListGestiones;
use App\Filament\Admin\Resources\Client\Gestiones\Schemas\GestionForm;
use App\Filament\Admin\Resources\Client\Gestiones\Tables\GestionesTable;
use App\Models\Gestion;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GestionResource extends Resource
{
    protected static ?string $model = Gestion::class;

    /**
     * Se entra desde la ficha del cliente (botones «Nueva gestión» e «Historial»),
     * no desde el menú: en el menú no tendría sentido sin el cliente elegido.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    protected static ?string $slug = 'client/gestiones';

    public static function form(Schema $schema): Schema
    {
        return GestionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GestionesTable::configure($table);
    }

    /**
     * Historia del cliente: `?customer=12` deja solo las gestiones de ese cliente.
     * Sin el parámetro se ven todas (útil para revisar el taller completo).
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $cliente = (int) request()->integer('customer');

        return $cliente > 0
            ? $query->where('customer_id', $cliente)
            : $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGestiones::route('/'),
            'edit' => EditGestiones::route('/{record}/edit'),
        ];
    }
}
