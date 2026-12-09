<?php

namespace App\Filament\Admin\Actions;

use App\Filament\Concerns\ChecksActionPermission;
use App\Models\Customer;
use App\Support\Permissions\ActionPermissions;
use App\Services\Customers\RegisterGestionService;
use App\Support\Salespeople;
use App\Support\Ui\Alert;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

/**
 * Registra una gestión de cobranza desde la ficha del cliente.
 *
 * Solo se escribe el comentario: el teléfono es el del cliente y la persona sale de
 * la lista de vendedores. La fecha/hora la pone el registro (timestamps).
 */
class CreateGestionAction extends Action
{
    use ChecksActionPermission;

    public static function getDefaultName(): ?string
    {
        return 'nuevaGestion';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('ui.gestion.new'))
            ->icon('heroicon-o-phone-arrow-up-right')
            ->color('primary')
            ->visible(fn (): bool => (bool) static::permitido(ActionPermissions::CREATE_GESTION))
            ->modalHeading(fn (Model $record): string => __('ui.gestion.new_heading', ['name' => $record->full_name ?? '']))
            ->modalDescription(fn (Model $record): string => __('ui.gestion.new_description', [
                'phone' => $record->phone_primary ?: __('ui.gestion.no_phone'),
            ]))
            ->modalSubmitActionLabel(__('ui.gestion.save'))
            ->schema([
                // Quién llamó: las personas con código de vendedor.
                Select::make('persona')
                    ->label(__('ui.gestion.persona'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search, ?string $state): array => array_replace(
                        filled($state) ? [$state => $state] : [],
                        Salespeople::search($search),
                    ))
                    ->getOptionLabelUsing(fn (?string $value): ?string => $value)
                    ->native(false)
                    ->required(),

                Textarea::make('comentario')
                    ->label(__('ui.gestion.comment'))
                    ->placeholder(__('ui.gestion.comment_placeholder'))
                    ->required()
                    ->rows(4)
                    ->maxLength(2000),
            ])
            ->action(function (Model $record, array $data): void {
                try {
                    // El teléfono lo pone el servicio: es el del cliente.
                    $gestion = app(RegisterGestionService::class)->execute(
                        $record,
                        (string) ($data['persona'] ?? ''),
                        (string) ($data['comentario'] ?? ''),
                    );
                } catch (\App\Exceptions\BusinessRuleException $error) {
                    Alert::fromRule($error, __('ui.gestion.failed'));
                }

                Notification::make()
                    ->title(__('ui.gestion.created_title'))
                    ->body(__('ui.gestion.created_body', [
                        'date' => $gestion->created_at?->format('d/m/Y H:i') ?? '',
                        'persona' => $gestion->persona,
                    ]))
                    ->success()
                    ->send();
            });
    }
}
