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
     * Vista previa del crédito nuevo: cuota, total e intereses.
     *
     * Es solo la vista: al guardar, el servicio vuelve a calcular con los mismos
     * datos, así el número que se ve es el que queda.
     */
    protected static function preview(callable $set, Get $get): void
    {
        try {
            $cotizacion = app(LoanCalculatorService::class)->calculate([
                'initial_amount' => (float) $get('initial_amount'),
                'down_payment' => 0,
                'installments' => (int) ($get('installments') ?? 0),
                'installment_amount' => (float) ($get('installment_amount') ?? 0),
                'interest_type' => $get('interest_type') ?? 'auto',
                'interest_rate' => (float) ($get('interest_rate') ?? 0),
            ]);
        } catch (\Throwable) {
            // Faltan datos para cotizar: se limpia la vista previa.
            $set('preview_installment', null);
            $set('preview_total', null);
            $set('preview_interest', null);

            return;
        }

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
        $cuotas = max(1, (int) $credit->installments);
        $tipoInteres = $credit->interest_type ?? 'auto';

        $datos = [
            'initial_amount' => (float) $credit->pending_balance,
            'interest_type' => $tipoInteres,
            'interest_rate' => (float) $credit->interest_rate,
            'installments' => $cuotas,
            // En modo calculado el default reparte la deuda sin interés extra:
            // el usuario sube la cuota si quiere cobrar intereses.
            'installment_amount' => $tipoInteres === 'fixed'
                ? (float) $credit->installment_amount
                : round((float) $credit->pending_balance / $cuotas, 2),
            'start_date' => today()->addMonth(),
            'periodicity' => $credit->periodicity,
            'payment_day' => $credit->payment_day,
            'interest_label' => $tipoInteres === 'fixed'
                ? 'Fijo: ' . (float) $credit->interest_rate . '% por cuota'
                : __('ui.refinance.auto_option'),
        ];

        try {
            $cotizacion = app(LoanCalculatorService::class)->calculate([
                'initial_amount' => $datos['initial_amount'],
                'down_payment' => 0,
                'installments' => $datos['installments'],
                'installment_amount' => $datos['installment_amount'],
                'interest_type' => $datos['interest_type'],
                'interest_rate' => $datos['interest_rate'],
            ]);
        } catch (\Throwable) {
            return $datos;
        }

        return $datos + [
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

                TextInput::make('installments')
                    ->label(__('ui.refinance.installments'))
                    ->numeric()
                    ->minValue(1)
                    ->maxValue((int) config('quantum.installments.max', 100))
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (callable $set, Get $get) => self::preview($set, $get)),

                TextInput::make('installment_amount')
                    ->label(__('ui.refinance.installment_amount'))
                    ->numeric()
                    ->minValue(0.01)
                    ->prefix('$')
                    ->helperText(__('ui.refinance.installment_help'))
                    ->visible(fn (Get $get) => ($get('interest_type') ?? 'auto') === 'auto')
                    ->required(fn (Get $get) => ($get('interest_type') ?? 'auto') === 'auto')
                    ->live()
                    ->afterStateUpdated(fn (callable $set, Get $get) => self::preview($set, $get)),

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
