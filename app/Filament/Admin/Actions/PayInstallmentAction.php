<?php

namespace App\Filament\Admin\Actions;

use App\Support\Permissions\ActionPermissions;

use App\Filament\Concerns\ChecksActionPermission;

use App\Exceptions\BusinessRuleException;
use App\Models\Bank;
use App\Models\Credit;
use App\Models\Customer as ModelsCustomer;
use App\Models\Installment;
use App\Services\RegisterPaymentService;
use App\Support\Ui\Alert;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class PayInstallmentAction extends Action
{
    use ChecksActionPermission;

    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'payInstallment');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('resources.credits.clients.pay_installment.installment'))
            ->visible(fn (): bool => static::permitido(ActionPermissions::PAY_INSTALLMENT))
            ->form([
                Section::make(__('resources.credits.clients.pay_installment.installment'))
                    ->schema([
                        Select::make('installment_id')
                            ->label(__('resources.credits.clients.pay_installment.installment_to_pay'))
                            ->options(function ($record) {
                                $installments = static::unpaidInstallmentsFor($record);

                                // Con más de un crédito activo se antepone el crédito a la
                                // cuota, si no dos «Cuota #1» serían indistinguibles.
                                $variosCreditos = $installments->pluck('credit_id')->unique()->count() > 1;

                                return $installments->mapWithKeys(function ($installment) use ($variosCreditos) {
                                    $label = $variosCreditos
                                        ? __(
                                            'resources.credits.clients.pay_installment.installment_format_credit',
                                            [
                                                'credit' => $installment->credit_id,
                                                'number' => $installment->number,
                                                'balance' => number_format($installment->remaining_balance, 2),
                                            ]
                                        )
                                        : __(
                                            'resources.credits.clients.pay_installment.installment_format',
                                            [
                                                'number' => $installment->number,
                                                'balance' => number_format($installment->remaining_balance, 2),
                                            ]
                                        );

                                    return [$installment->id => $label];
                                })->toArray();
                            })
                            ->required()
                            ->searchable(),

                        TextInput::make('amount')
                            ->label(__('resources.credits.clients.pay_installment.amount'))
                            ->numeric()
                            ->minValue(0.01)
                            ->required(),
                    ])
                    ->columns(2),

                Section::make(__('resources.credits.clients.pay_installment.installment_to_pay'))
                    ->schema([
                        Select::make('payment_method')
                            ->label(__('resources.credits.clients.pay_installment.payment_method'))
                            ->options([
                                'cash' => __('resources.credits.clients.pay_installment.payment_methods.cash'),
                                'card' => __('resources.credits.clients.pay_installment.payment_methods.card'),
                                'bank_transfer' => __('resources.credits.clients.pay_installment.payment_methods.transfer'),
                            ])
                            ->live()
                            ->required(),

                        Select::make('bank_id')
                            ->label(__('resources.credits.clients.pay_installment.bank'))
                            ->options(
                                Bank::pluck('name', 'id')
                            )
                            ->visible(
                                fn (Get $get) =>
                                    $get('payment_method') !== 'cash'
                            )
                            ->required(
                                fn (Get $get) =>
                                    $get('payment_method') !== 'cash'
                            ),

                        TextInput::make('receipt_number')
                            ->label(__('resources.credits.clients.pay_installment.receipt_number'))
                            ->required(),

                        DatePicker::make('payment_date')
                            ->label(__('resources.credits.clients.pay_installment.payment_date'))
                            ->default(now())
                            ->required(),
                    ])
                    ->columns(2),
            ])
            ->action(function (array $data, $record) {
                $installment = Installment::query()->find((int) ($data['installment_id'] ?? 0));
                $credit = $installment?->credit;

                if (! $credit) {
                    Alert::stop(__('ui.validation.installment_not_found'), __('ui.errors.payment'));

                    return;
                }

                try {
                    app(RegisterPaymentService::class)->execute(
                        credit: $credit,
                        amount: (float) $data['amount'],
                        paymentMethod: $data['payment_method'],
                        receiptNumber: $data['receipt_number'],
                        notes: null,
                        mode: 'single',
                        installmentId: $installment->id,
                        bankId: $data['bank_id'] ?? null,
                        paymentDate: $data['payment_date'],
                    );
                } catch (BusinessRuleException $e) {
                    // Con campo, el mensaje sale debajo del input; sin campo, aviso.
                    Alert::fromRule($e, __('ui.errors.payment'));
                } catch (InvalidArgumentException $e) {
                    Alert::stop($e->getMessage(), __('ui.errors.payment'));
                }

                $record->refresh();
            });
    }

    /**
     * Cuotas impagas que se pueden cobrar desde este registro: todas las de los
     * créditos activos del cliente (o las del crédito, si es un crédito).
     *
     * @return Collection<int, Installment>
     */
    public static function unpaidInstallmentsFor(ModelsCustomer|Credit $record): Collection
    {
        $credits = $record instanceof ModelsCustomer
            ? $record->activeCredits()->get()
            : collect([$record]);

        return $credits
            ->flatMap(fn (Credit $credit) => $credit->installments()
                ->whereIn('status', Installment::UNPAID_STATUSES)
                ->orderBy('number')
                ->get())
            ->sortBy(fn (Installment $installment) => [$installment->credit_id, $installment->number])
            ->values();
    }

    /**
     * Crédito dueño de una cuota: al cobrar desde el cliente hay que saber a cuál
     * de sus créditos pertenece la cuota elegida.
     */
    public static function creditForInstallment(int $installmentId): ?Credit
    {
        return Installment::query()->find($installmentId)?->credit;
    }
}