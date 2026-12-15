<?php

namespace App\Filament\Admin\Resources\Inventory\PartConsumptions;

use App\Filament\Admin\Resources\Inventory\PartConsumptions\Pages\CreatePartConsumption;
use App\Filament\Admin\Resources\Inventory\PartConsumptions\Pages\EditPartConsumption;
use App\Filament\Admin\Resources\Inventory\PartConsumptions\Pages\ListPartConsumptions;
use App\Filament\Admin\Resources\Inventory\PartConsumptions\Schemas\PartConsumptionForm;
use App\Filament\Admin\Resources\Inventory\PartConsumptions\Tables\PartConsumptionsTable;
use App\Models\PartConsumption;
use App\Support\Filament\HasTranslatedLabels;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PartConsumptionResource extends Resource
{
    use HasTranslatedLabels;

    protected static function getTranslationKey(): string
    {
        return 'models.inventory.part_consumption';
    }

    protected static ?string $model = PartConsumption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $recordTitleAttribute = 'id';

    protected static string|\UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'inventory/part-consumptions';

    public static function form(Schema $schema): Schema
    {
        return PartConsumptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartConsumptionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getNavigationGroup(): string
    {
        return __('models.others.inventory');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartConsumptions::route('/'),
            'create' => CreatePartConsumption::route('/create'),
            'edit' => EditPartConsumption::route('/{record}/edit'),
        ];
    }
}
