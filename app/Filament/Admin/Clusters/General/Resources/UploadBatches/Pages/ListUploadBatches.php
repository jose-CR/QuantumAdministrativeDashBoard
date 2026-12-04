<?php

namespace App\Filament\Admin\Clusters\General\Resources\UploadBatches\Pages;

use App\Filament\Admin\Clusters\General\Resources\UploadBatches\UploadBatchResource;
use Filament\Resources\Pages\ListRecords;

class ListUploadBatches extends ListRecords
{
    protected static string $resource = UploadBatchResource::class;

    public function getTitle(): string
    {
        return __('ui.general.notifications');
    }

    public function getSubheading(): ?string
    {
        return __('ui.general.notifications_help');
    }
}
