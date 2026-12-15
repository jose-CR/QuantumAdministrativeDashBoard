<?php

namespace App\Filament\Admin\Resources\Inventory\PartConsumptions\Pages;

use App\Filament\Admin\Resources\Inventory\PartConsumptions\PartConsumptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPartConsumptions extends ListRecords
{
    protected static string $resource = PartConsumptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
