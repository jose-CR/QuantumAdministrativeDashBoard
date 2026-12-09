<?php

namespace App\Filament\Admin\Resources\Client\Gestiones\Pages;

use App\Filament\Admin\Resources\Client\Gestiones\GestionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGestiones extends EditRecord
{
    protected static string $resource = GestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Al guardar se vuelve a la historia del mismo cliente.
     */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index', ['customer' => $this->record->customer_id]);
    }
}
