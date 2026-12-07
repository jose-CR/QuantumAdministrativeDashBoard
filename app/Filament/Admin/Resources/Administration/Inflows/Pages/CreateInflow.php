<?php

namespace App\Filament\Admin\Resources\Administration\Inflows\Pages;

use App\Filament\Admin\Resources\Administration\Inflows\InflowResource;
use App\Filament\Concerns\ChecksDuplicateInflow;
use App\Filament\Concerns\HasAttachmentsSync;
use Filament\Resources\Pages\CreateRecord;

class CreateInflow extends CreateRecord
{
    use ChecksDuplicateInflow;
    use HasAttachmentsSync;

    protected static string $resource = InflowResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Misma fecha, cliente y número de factura que otro ingreso: se avisa y no se crea.
        $this->assertNotDuplicated($data);

        return $this->captureAttachments($data);
    }

    protected function afterCreate(): void
    {
        $this->syncAttachments();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
