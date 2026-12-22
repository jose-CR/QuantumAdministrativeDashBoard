<?php

namespace App\Services\Credits;

use App\Exceptions\BusinessRuleException;
use App\Models\Credit;
use App\Models\CreditItem;
use App\Models\Customer;
use App\Models\Installment;
use App\Services\Alerts\AlertService;
use App\Services\InstallmentGeneratorService;
use App\Services\LoanCalculatorService;
use Illuminate\Support\Facades\DB;

class RefinancingService
{
    public function execute(Customer $client, Credit $oldCredit, array $data): Credit
    {
        return DB::transaction(function () use ($client, $oldCredit, $data) {
            $oldCredit = Credit::lockForUpdate()->findOrFail($oldCredit->id);

            if ($oldCredit->status !== 'active') {
                throw BusinessRuleException::document(__('ui.validation.credit_not_active'));
            }

            $saldo = round((float) $oldCredit->pending_balance, 2);

            if ($saldo <= 0) {
                throw BusinessRuleException::document(__('ui.validation.nothing_to_refinance'));
            }

            /*
             * El refinanciamiento es un crédito nuevo por lo que se debe, con la
             * cuota que el cliente se comprometió a pagar: el sistema calcula
             * cuántas cuotas hacen falta y numera desde la primera impaga del
             * crédito viejo.
             *
             * No arrastra la prima del anterior: esa ya se pagó cuando se abrió el
             * crédito viejo, y volver a ponerla inflaba el "precio" del nuevo sin
             * que nadie la fuera a pagar.
             */
            $pacto = round((float) ($data['installment_amount'] ?? 0), 2);

            $plan = $this->planFromPact($oldCredit, $saldo, $pacto);

            $data = array_merge($data, [
                'refinanced_from_id' => $oldCredit->id,
                'down_payment'       => 0,
                'initial_amount'     => $saldo,
                'status'             => 'active',
                // Si el interés se pactó, se mantiene: el acuerdo sigue vigente.
                // Con 'auto' manda la cuota que se carga en el refinanciamiento.
                'interest_type'      => $oldCredit->interest_type ?? 'auto',
                'interest_rate'      => $oldCredit->interest_rate,
                'installments'       => $plan['installments'],
                'installment_amount' => $pacto,
                'first_installment_number' => $plan['first_number'],
            ]);

            $newCredit = $client->credits()->create(array_merge(
                $data,
                app(LoanCalculatorService::class)->calculate($data),
            ));

            // Los bienes pasan al crédito nuevo sin volver a mover stock: la
            // mercancía ya salió con el crédito original y replicar el ítem
            // dispararía el descuento por segunda vez.
            CreditItem::withoutEvents(function () use ($oldCredit, $newCredit): void {
                $oldCredit->items->each(
                    fn (CreditItem $item) => $newCredit->items()->save($item->replicate())
                );
            });

            app(InstallmentGeneratorService::class)->generate($newCredit);

            $newCredit->update([
                'pending_balance' => round((float) $newCredit->installments()->sum('remaining_balance'), 2),
            ]);

            $oldCredit->update([
                'status'          => 'refinanced',
                'pending_balance' => 0,
            ]);

            // Esas cuotas ya no se cobran: sus alertas pendientes se cancelan. Si no,
            // la campana sigue avisando de un crédito que no existe más.
            $cuotasQueQuedan = $oldCredit->installments()
                ->whereIn('status', ['pending', 'partial', 'late'])
                ->get();

            $cuotasQueQuedan->each(
                fn (Installment $installment) => app(AlertService::class)->cancel($installment)
            );

            // 'partial' no lo escribe el sistema, pero puede venir de datos viejos.
            $oldCredit->installments()
                ->whereIn('status', ['pending', 'partial', 'late'])
                ->update(['status' => 'refinanced']);

            return $newCredit;
        });
    }

    /**
     * Plan del crédito nuevo: cuántas cuotas hacen falta y desde qué número
     * arranca la numeración (la primera cuota impaga del crédito viejo).
     *
     * @return array{installments: int, first_number: int}
     */
    public function planFromPact(Credit $oldCredit, float $balance, float $pact): array
    {
        $type = ($oldCredit->interest_type ?? 'auto') === 'fixed' ? 'fixed' : 'auto';

        return [
            'installments' => self::countForPact($balance, $pact, $type, (float) $oldCredit->interest_rate),
            'first_number' => $this->firstUnpaidNumber($oldCredit),
        ];
    }

    /**
     * Cuántas cuotas hacen falta para cubrir $balance pagando $pact por cuota,
     * con la tasa del crédito viejo (% por cuota) cuando es fija.
     *
     * - `auto` (interés calculado): manda la cuota → N = techo(saldo / pacto).
     * - `fixed`: la cuota de un plan de N cuotas es saldo/N + saldo·tasa; si el
     *   pacto no cubre ni el interés de una cuota, no hay N posible.
     */
    public static function countForPact(float $balance, float $pact, string $type, float $rate): int
    {
        if ($pact <= 0) {
            throw BusinessRuleException::field('installment_amount', __('ui.validation.installment_amount_positive'));
        }

        if ($type === 'fixed') {
            $interesPorCuota = round($balance * $rate / 100, 2);

            if ($pact <= $interesPorCuota) {
                throw BusinessRuleException::field('installment_amount', __('ui.validation.refinance_pact_below_interest', [
                    'interest' => number_format($interesPorCuota, 2),
                ]));
            }

            // La tolerancia evita una cuota de más cuando la división da exacta:
            // 6463.60 / 248.60 = 26.000000000000004 en coma flotante.
            $count = (int) ceil($balance / ($pact - $interesPorCuota) - 1e-9);
        } else {
            $count = (int) ceil($balance / $pact - 1e-9);
        }

        $count = max(1, $count);
        $max = (int) config('quantum.installments.max', 100);

        if ($count > $max) {
            throw BusinessRuleException::field('installment_amount', __('ui.validation.refinance_too_many_installments', [
                'needed' => $count,
                'max' => $max,
            ]));
        }

        return $count;
    }

    /**
     * Primera cuota que quedó sin pagar en el crédito viejo: donde se retoma.
     */
    public function firstUnpaidNumber(Credit $oldCredit): int
    {
        $numero = $oldCredit->installments()
            ->whereIn('status', Installment::UNPAID_STATUSES)
            ->where('remaining_balance', '>', 0)
            ->min('number');

        return (int) ($numero ?: $oldCredit->firstInstallmentNumber());
    }
}
