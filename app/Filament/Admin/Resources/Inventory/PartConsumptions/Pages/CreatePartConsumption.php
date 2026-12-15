<?php

namespace App\Filament\Admin\Resources\Inventory\PartConsumptions\Pages;

use App\Filament\Admin\Resources\Inventory\PartConsumptions\PartConsumptionResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreatePartConsumption extends CreateRecord
{
    protected static string $resource = PartConsumptionResource::class;

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('notifications.inventory.part_consumption.create.title'))
            ->body(__('notifications.inventory.part_consumption.create.body'));
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
