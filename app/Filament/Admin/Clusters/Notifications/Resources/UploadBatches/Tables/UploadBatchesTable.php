<?php

namespace App\Filament\Admin\Clusters\Notifications\Resources\UploadBatches\Tables;

use App\Models\AttachmentUploadBatch;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UploadBatchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('last_at', 'desc')
            ->columns([
                TextColumn::make('last_at')
                    ->label(__('ui.notifications.columns.when'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('uploader_name')
                    ->label(__('ui.notifications.columns.uploader'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('count')
                    ->label(__('ui.notifications.columns.count'))
                    ->badge()
                    ->color('info')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('places')
                    ->label(__('ui.notifications.columns.place'))
                    ->state(fn (AttachmentUploadBatch $record): string => $record->summary())
                    ->wrap(),

                IconColumn::make('notified')
                    ->label(__('ui.notifications.columns.notified'))
                    ->state(fn (AttachmentUploadBatch $record): bool => filled($record->notified_users))
                    ->boolean()
                    ->tooltip(fn (AttachmentUploadBatch $record): string => filled($record->notified_users)
                        ? __('ui.notifications.notified_yes')
                        : __('ui.notifications.notified_no')),
            ])
            ->filters([
                SelectFilter::make('notified')
                    ->label(__('ui.notifications.columns.notified'))
                    ->options([
                        'yes' => __('ui.notifications.notified_yes'),
                        'no' => __('ui.notifications.notified_no'),
                    ])
                    ->query(function ($query, array $data) {
                        return match ($data['value'] ?? null) {
                            'yes' => $query->whereNotNull('notified_users'),
                            'no' => $query->whereNull('notified_users'),
                            default => $query,
                        };
                    }),
            ]);
    }
}
