<?php

namespace App\Filament\Admin\Actions;

use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\ChecksActionPermission;
use App\Models\Credit;
use App\Services\Credits\ReturnCreditService;
use App\Support\Permissions\ActionPermissions;
use App\Support\Ui\Alert;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

/**
 * Devolución del bien: el cliente entrega el vehículo y el crédito queda «Devuelto».
 *
 * No borra nada: el crédito y sus cuotas siguen en el historial del cliente, con la
 * fecha y el motivo de la devolución.
 */
class ReturnCreditAction extends Action
{
    use ChecksActionPermission;

    public static function getDefaultName(): ?string
    {
        return 'returnCredit';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('ui.return_credit.action'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('danger')
            // Solo un crédito activo se puede devolver: uno cerrado o ya devuelto no.
            ->visible(fn (Model $record): bool => $record instanceof Credit
                && $record->status === 'active'
                && (bool) static::permitido(ActionPermissions::RETURN_CREDIT))
            ->modalHeading(fn (Model $record): string => __('ui.return_credit.heading', ['id' => $record->getKey()]))
            ->modalDescription(function (Model $record): string {
                // Lo que quedará sin pagar, con el número a la vista antes de confirmar.
                $impagas = $record->installments()
                    ->whereIn('status', \App\Models\Installment::UNPAID_STATUSES)
                    ->get();

                return __('ui.return_credit.description') . ' ' . __('ui.return_credit.will_be_unpaid', [
                    'count' => $impagas->count(),
                    'amount' => number_format((float) $impagas->sum('remaining_balance'), 2),
                ]);
            })
            ->modalSubmitActionLabel(__('ui.return_credit.submit'))
            ->fillForm(fn (): array => [
                'returned_at' => today()->toDateString(),
            ])
            ->schema([
                DatePicker::make('returned_at')
                    ->label(__('ui.return_credit.date'))
                    ->required(),

                Textarea::make('return_reason')
                    ->label(__('ui.return_credit.reason'))
                    ->helperText(__('ui.return_credit.reason_help'))
                    ->maxLength(255)
                    ->rows(3),
            ])
            ->action(function (Model $record, array $data): void {
                $servicio = app(ReturnCreditService::class);

                try {
                    $servicio->execute(
                        $record,
                        $data['returned_at'] ?? null,
                        $data['return_reason'] ?? null,
                    );
                } catch (BusinessRuleException $error) {
                    Alert::fromRule($error, __('ui.return_credit.failed'));
                }

                $mensaje = __('ui.return_credit.done_body', [
                    'id' => $record->getKey(),
                    'count' => (int) $record->return_unpaid_installments,
                    'amount' => number_format((float) $record->return_unpaid_amount, 2),
                ]);

                if ($servicio->bienesDevueltos > 0) {
                    $mensaje .= ' ' . trans_choice(
                        'ui.return_credit.inventory_returned',
                        $servicio->bienesDevueltos,
                    );
                }

                Notification::make()
                    ->title(__('ui.return_credit.done_title'))
                    ->body($mensaje)
                    ->success()
                    ->send();

                $record->refresh();
            });
    }
}
