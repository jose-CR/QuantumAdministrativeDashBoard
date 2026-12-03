<?php

namespace App\Filament\Admin\Clusters\Notifications\Resources\UploadBatches\Pages;

use App\Filament\Admin\Clusters\Notifications\Resources\UploadBatches\UploadBatchResource;
use Filament\Resources\Pages\ListRecords;

class ListUploadBatches extends ListRecords
{
    protected static string $resource = UploadBatchResource::class;

    public function getTitle(): string
    {
        return __('ui.notifications.history');
    }

    public function getSubheading(): ?string
    {
        return __('ui.notifications.history_help');
    }
}
