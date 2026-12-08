<?php

namespace App\Filament\Admin\Resources\Administration\Inflows\Pages;

use App\Filament\Admin\Resources\Administration\Inflows\InflowResource;
use App\Filament\Concerns\ChecksDuplicateInflow;
use App\Filament\Concerns\HasAttachmentsSync;
use App\Filament\Concerns\SyncsFormTags;
use App\Support\TagTypes;
use Filament\Resources\Pages\CreateRecord;

class CreateInflow extends CreateRecord
{
    use ChecksDuplicateInflow;
    use HasAttachmentsSync;
    use SyncsFormTags;

    protected static string $resource = InflowResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Misma fecha, cliente y número de factura que otro ingreso: se avisa y no se crea.
        $this->assertNotDuplicated($data);

        return $this->captureAttachments($this->captureFormTags($data));
    }

    protected function afterCreate(): void
    {
        $this->syncAttachments();
        $this->syncFormTags(TagTypes::INFLOW);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
