<?php

namespace App\Filament\Admin\Resources\Inventory\PartConsumptions\Pages;

use App\Filament\Admin\Resources\Inventory\PartConsumptions\PartConsumptionResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPartConsumption extends EditRecord
{
    protected static string $resource = PartConsumptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('notifications.inventory.part_consumption.delete.title'))
                        ->body(__('notifications.inventory.part_consumption.delete.body'))
                ),
        ];
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('notifications.inventory.part_consumption.update.title'))
            ->body(__('notifications.inventory.part_consumption.update.body'));
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
