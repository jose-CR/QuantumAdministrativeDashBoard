<?php

namespace App\Filament\Admin\Resources\Administration\Inflows\Pages;

use App\Filament\Admin\Resources\Administration\Inflows\InflowResource;
use App\Filament\Concerns\ChecksDuplicateInflow;
use App\Filament\Concerns\HasAttachmentsSync;
use App\Filament\Concerns\SyncsFormTags;
use App\Support\TagTypes;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInflow extends EditRecord
{
    use ChecksDuplicateInflow;
    use HasAttachmentsSync;
    use SyncsFormTags;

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

        return $this->captureAttachments($this->captureFormTags($data));
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Las etiquetas del ingreso, para que el campo abra con las que ya tiene.
        return array_merge($data, $this->formTagsFor(TagTypes::INFLOW));
    }

    protected function afterSave(): void
    {
        $this->syncAttachments();
        $this->syncFormTags(TagTypes::INFLOW);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
