<?php

namespace App\Filament\Admin\Clusters\Notifications\Resources\UploadBatches;

use App\Filament\Admin\Clusters\Notifications\NotificationCluster;
use App\Filament\Admin\Clusters\Notifications\Resources\UploadBatches\Pages\ListUploadBatches;
use App\Filament\Admin\Clusters\Notifications\Resources\UploadBatches\Tables\UploadBatchesTable;
use App\Models\AttachmentUploadBatch;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Historial de avisos de subida: grupos de fotos que subió el área de ventas.
 *
 * Es de solo lectura a propósito: es un registro de lo que pasó, no un formulario.
 */
class UploadBatchResource extends Resource
{
    protected static ?string $model = AttachmentUploadBatch::class;

    protected static ?string $cluster = NotificationCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('ui.notifications.history');
    }

    public static function getModelLabel(): string
    {
        return __('ui.notifications.history');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.notifications.history');
    }

    public static function getNavigationBadge(): ?string
    {
        $sinAvisar = AttachmentUploadBatch::query()->whereNull('notified_users')->count();

        return $sinAvisar > 0 ? (string) $sinAvisar : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return UploadBatchesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUploadBatches::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
