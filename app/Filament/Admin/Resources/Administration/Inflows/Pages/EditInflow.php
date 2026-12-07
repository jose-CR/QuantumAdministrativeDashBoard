<?php

namespace App\Filament\Admin\Resources\Administration\Inflows\Pages;

use App\Filament\Admin\Resources\Administration\Inflows\InflowResource;
use App\Filament\Concerns\ChecksDuplicateInflow;
use App\Filament\Concerns\HasAttachmentsSync;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInflow extends EditRecord
{
    use ChecksDuplicateInflow;
    use HasAttachmentsSync;

    protected static string $resource = InflowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Al corregir la fecha, el cliente o el número, el ingreso no puede quedar igual
        // a otra factura ya cargada (se ignora a sí mismo).
        $this->assertNotDuplicated($data, $this->record->getKey());

        return $this->captureAttachments($data);
    }

    protected function afterSave(): void
    {
        $this->syncAttachments();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
