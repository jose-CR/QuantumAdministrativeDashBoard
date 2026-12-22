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
use Illuminate\Support\Collection;

class RefinanceCreditAction extends Action
{
    use ChecksActionPermission;

    public static function getDefaultName(): ?string
    {
        return 'refinance';
    }

    /**
     * Créditos activos con saldo que se pueden refinanciar.
     *
     * Sobre un crédito es ese mismo (si aplica). Sobre un cliente, todos los que
     * tenga: si hay uno, se usa; si hay varios, la acción muestra un selector en
     * vez de adivinar cuál.
     *
     * @return Collection<int, Credit>
     */
    protected function refinanciables(Model $record): Collection
    {
        if ($record instanceof Credit) {
            return $record->status === 'active' && (float) $record->pending_balance > 0
                ? collect([$record])
                : collect();
        }

        if (! method_exists($record, 'credits')) {
            return collect();
        }

        return $record->credits()
            ->where('status', 'active')
            ->where('pending_balance', '>', 0)
            ->orderBy('id')
            ->get();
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

    /**
     * Datos del formulario calculados a partir de un crédito: se usan para el
     * llenado inicial y para rellenar cuando se elige otro crédito en el selector.
     *
     * @return array<string, mixed>
     */
    protected function datosPara(Credit $credit): array
    {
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
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Refinanciar')
            ->icon('heroicon-o-arrow-path')
            ->color('warning')
            ->visible(fn (Model $record): bool => $this->refinanciables($record)->isNotEmpty()
                && (bool) static::permitido(ActionPermissions::REFINANCE_CREDIT))
            ->modalHeading(__('ui.refinance.title'))
            ->modalDescription(__('ui.refinance.description'))
            ->modalSubmitActionLabel('Refinanciar')
            ->fillForm(function (Model $record): array {
                $creditos = $this->refinanciables($record);

                if ($creditos->isEmpty()) {
                    return [];
                }

                $datos = $this->datosPara($creditos->first());

                // Con más de un crédito se pide cuál: se preselecciona el primero y el
                // resto del formulario se rellena al cambiar la selección.
                if ($creditos->count() > 1) {
                    return ['credit_id' => $creditos->first()->id] + $datos;
                }

                return $datos;
            })
            ->schema([
                // Con más de un crédito activo hay que elegir cuál refinanciar. Al
                // cambiar la selección se rellenan el resto de los campos con ese crédito.
                Select::make('credit_id')
                    ->label(__('ui.refinance.credit'))
                    ->options(fn (Model $record): array => $this->refinanciables($record)
                        ->mapWithKeys(fn (Credit $credit): array => [
                            $credit->id => __('ui.refinance.credit_option', [
                                'id' => $credit->id,
                                'balance' => number_format((float) $credit->pending_balance, 2),
                            ]),
                        ])
                        ->toArray())
                    ->visible(fn (Model $record): bool => $this->refinanciables($record)->count() > 1)
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (callable $set, Get $get, $state): void {
                        $credit = Credit::query()->find((int) $state);

                        if (! $credit) {
                            return;
                        }

                        foreach ($this->datosPara($credit) as $campo => $valor) {
                            if ($campo === 'credit_id') {
                                continue;
                            }

                            $set($campo, $valor);
                        }

                        self::preview($set, $get);
                    }),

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
                $creditos = $this->refinanciables($record);

                $credit = $creditos->count() === 1
                    ? $creditos->first()
                    : $creditos->firstWhere('id', (int) ($data['credit_id'] ?? 0));

                if (! $credit) {
                    Alert::stop(__('ui.refinance.no_credit'), __('ui.refinance.failed'));

                    return;
                }

                try {
                    $nuevo = app(RefinancingService::class)->execute($credit->client, $credit, $data);
                } catch (BusinessRuleException $error) {
                    Alert::fromRule($error, __('ui.refinance.failed'));

                    return;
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
