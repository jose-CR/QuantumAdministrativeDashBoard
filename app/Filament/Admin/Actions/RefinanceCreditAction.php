<?php

namespace App\Filament\Admin\Actions;

use App\Filament\Concerns\ChecksActionPermission;

use App\Support\Permissions\ActionPermissions;

use App\Exceptions\BusinessRuleException;
use App\Models\Credit;
use App\Services\Credits\RefinancingService;
use App\Services\LoanCalculatorService;
use App\Support\Ui\Alert;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;

class RefinanceCreditAction extends Action
{
    use ChecksActionPermission;

    public static function getDefaultName(): ?string
    {
        return 'refinance';
    }

    /**
     * Crédito que se va a refinanciar.
     *
     * Sobre un crédito es ese mismo. Sobre un cliente solo se puede si tiene UN
     * crédito activo con saldo: con varios, adivinar cuál es una ruleta, así que
     * la acción se esconde y hay que refinar desde el crédito concreto.
     */
    protected function resolveCredit(Model $record): ?Credit
    {
        if ($record instanceof Credit) {
            return $record->status === 'active' && (float) $record->pending_balance > 0
                ? $record
                : null;
        }

        if (! method_exists($record, 'credits')) {
            return null;
        }

        $activos = $record->credits()
            ->where('status', 'active')
            ->where('pending_balance', '>', 0)
            ->get();

        return $activos->count() === 1 ? $activos->first() : null;
    }

    /**
     * Vista previa del crédito nuevo: cuántas cuotas salen con la cuota pactada
     * y cómo queda el total. Es solo la vista: al guardar, el servicio vuelve a
     * calcular con los mismos datos, así el número que se ve es el que queda.
     */
    protected static function preview(callable $set, Get $get): void
    {
        $saldo = (float) $get('initial_amount');
        $pacto = (float) $get('installment_amount');
        $tipo = ($get('interest_type') ?? 'auto') === 'fixed' ? 'fixed' : 'auto';
        $tasa = (float) ($get('interest_rate') ?? 0);

        try {
            $cuotas = RefinancingService::countForPact($saldo, $pacto, $tipo, $tasa);

            $cotizacion = app(LoanCalculatorService::class)->calculate([
                'initial_amount' => $saldo,
                'down_payment' => 0,
                'installments' => $cuotas,
                'installment_amount' => $pacto,
                'interest_type' => $tipo,
                'interest_rate' => $tasa,
            ]);
        } catch (\Throwable) {
            // Con esa cuota no se cubre el saldo (o faltan datos): se limpia la vista.
            $set('planned_installments', null);
            $set('preview_installment', null);
            $set('preview_total', null);
            $set('preview_interest', null);

            return;
        }

        $set('planned_installments', $cuotas);
        $set('preview_installment', $cotizacion['installment_amount']);
        $set('preview_total', $cotizacion['total_amount']);
        $set('preview_interest', $cotizacion['total_interest']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Refinanciar')
            ->icon('heroicon-o-arrow-path')
            ->color('warning')
            ->visible(fn (Model $record): bool => $this->resolveCredit($record) !== null
                && (bool) static::permitido(ActionPermissions::REFINANCE_CREDIT))
            ->modalHeading(__('ui.refinance.title'))
            ->modalDescription(__('ui.refinance.description'))
            ->modalSubmitActionLabel('Refinanciar')
            ->fillForm(function (Model $record): array {
                $credit = $this->resolveCredit($record);

                if (! $credit) {
                    return [];
                }

                $servicio = app(RefinancingService::class);
                $saldo = round((float) $credit->pending_balance, 2);

                // Cuántas cuotas quedan por pagar (no el total del crédito): son
                // las que se reparten en el plan por defecto.
                $pendientes = $credit->installments()
                    ->whereIn('status', \App\Models\Installment::UNPAID_STATUSES)
                    ->count();
                $cuotas = max(1, $pendientes ?: (int) $credit->installments);
                $tipoInteres = ($credit->interest_type ?? 'auto') === 'fixed' ? 'fixed' : 'auto';
                $tasa = $tipoInteres === 'fixed' ? (float) $credit->interest_rate : 0.0;

                // La numeración sigue donde se quedó: la primera cuota impaga.
                $primera = $servicio->firstUnpaidNumber($credit);

                // Default: la misma cantidad de cuotas que quedaban (sin recargo
                // extra en modo automático; con la tasa, si es fija).
                $pacto = round($saldo / $cuotas + ($saldo * $tasa / 100), 2);

                $datos = [
                    'initial_amount' => $saldo,
                    'interest_type' => $tipoInteres,
                    'interest_rate' => (float) $credit->interest_rate,
                    'first_number' => $primera,
                    'installment_amount' => $pacto,
                    'interest_label' => $tipoInteres === 'fixed'
                        ? 'Fijo: ' . (float) $credit->interest_rate . '% por cuota'
                        : __('ui.refinance.auto_option'),
                    'periodicity' => $credit->periodicity,
                    'start_date' => today()->addMonth(),
                    'payment_day' => $credit->payment_day,
                ];

                try {
                    $plan = $servicio->planFromPact($credit, $saldo, $pacto);

                    $cotizacion = app(LoanCalculatorService::class)->calculate([
                        'initial_amount' => $saldo,
                        'down_payment' => 0,
                        'installments' => $plan['installments'],
                        'installment_amount' => $pacto,
                        'interest_type' => $tipoInteres,
                        'interest_rate' => (float) $credit->interest_rate,
                    ]);
                } catch (\Throwable) {
                    return $datos;
                }

                return $datos + [
                    'planned_installments' => $plan['installments'],
                    'preview_installment' => $cotizacion['installment_amount'],
                    'preview_total' => $cotizacion['total_amount'],
                    'preview_interest' => $cotizacion['total_interest'],
                ];
            })
            ->schema([
                TextInput::make('initial_amount')
                    ->label(__('ui.refinance.balance'))
                    ->prefix('$')
                    ->disabled()
                    ->dehydrated(false),

                TextInput::make('interest_label')
                    ->label('Interés')
                    ->disabled()
                    ->dehydrated(false),

                TextInput::make('first_number')
                    ->label(__('ui.refinance.first_number'))
                    ->disabled()
                    ->dehydrated(false),

                TextInput::make('installment_amount')
                    ->label(__('ui.refinance.pact_amount'))
                    ->numeric()
                    ->minValue(0.01)
                    ->prefix('$')
                    ->helperText(__('ui.refinance.pact_help'))
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (callable $set, Get $get) => self::preview($set, $get)),

                TextInput::make('planned_installments')
                    ->label(__('ui.refinance.planned_installments'))
                    ->disabled()
                    ->dehydrated(false),

                Select::make('periodicity')
                    ->label('Periodicidad')
                    ->options([
                        'weekly' => 'Semanal',
                        'monthly' => 'Mensual',
                        'yearly' => 'Anual',
                    ])
                    ->required(),

                DatePicker::make('start_date')
                    ->label(__('ui.refinance.first_due_date'))
                    ->required(),

                TextInput::make('payment_day')
                    ->label('Día de pago')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(31)
                    ->required(),

                Hidden::make('interest_type'),
                Hidden::make('interest_rate'),

                /*
                 * Así queda el crédito nuevo. Todo lo de abajo es solo lectura: se
                 * calcula con el mismo servicio que guarda, no con una fórmula aparte.
                 */
                TextInput::make('preview_installment')
                    ->label(__('ui.refinance.resulting_installment'))
                    ->prefix('$')
                    ->disabled()
                    ->dehydrated(false),

                TextInput::make('preview_total')
                    ->label('Total a pagar')
                    ->prefix('$')
                    ->disabled()
                    ->dehydrated(false),

                TextInput::make('preview_interest')
                    ->label('Intereses')
                    ->prefix('$')
                    ->disabled()
                    ->dehydrated(false),
            ])
            ->action(function (array $data, Model $record): void {
                $credit = $this->resolveCredit($record);

                if (! $credit) {
                    Alert::stop(__('ui.refinance.no_credit'), __('ui.refinance.failed'));
                }

                try {
                    $nuevo = app(RefinancingService::class)->execute($credit->client, $credit, $data);
                } catch (BusinessRuleException $error) {
                    Alert::fromRule($error, __('ui.refinance.failed'));
                }

                Notification::make()
                    ->title(__('ui.refinance.created_title'))
                    ->body(sprintf(
                        __('ui.refinance.created_body'),
                        $nuevo->id,
                        number_format((float) $nuevo->total_amount, 2),
                        $credit->id,
                    ))
                    ->success()
                    ->send();

                $record->refresh();
            });
    }
}
