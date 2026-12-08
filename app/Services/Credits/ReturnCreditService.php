<?php

namespace App\Services\Credits;

use App\Exceptions\BusinessRuleException;
use App\Models\Credit;
use App\Models\Installment;
use Illuminate\Support\Carbon;

/**
 * Devolución del bien: el cliente entrega el vehículo/artículo y el crédito se
 * cierra sin haberse pagado.
 *
 * Lo que hace, en una sola operación:
 *
 *  1. Marca el crédito como «Devuelto», con la fecha y el motivo.
 *  2. Cancela las cuotas impagas (pendientes y atrasadas) y les deja el saldo en
 *     cero: dejan de contar como deuda vencida en los informes.
 *  3. Deja el saldo pendiente del crédito en cero.
 *
 * Lo que NO hace, a propósito:
 *
 *  - no borra el crédito ni sus cuotas: queda todo en el historial;
 *  - no toca las cuotas ya pagadas ni los pagos registrados, porque ese dinero
 *    entró de verdad y el estado de cuenta tiene que mostrarlo.
 */
class ReturnCreditService
{
    /** Cuántos bienes volvieron al inventario en la última devolución. */
    public int $bienesDevueltos = 0;

    public function execute(Credit $credit, ?string $fecha = null, ?string $motivo = null): Credit
    {
        if ($credit->status !== 'active') {
            throw BusinessRuleException::document(__('ui.return_credit.not_active'));
        }

        // Lo que quedó sin pagar se guarda ANTES de cancelar: después las cuotas
        // quedan en cero y el número se perdería.
        $impagas = $credit->installments()
            ->whereIn('status', Installment::UNPAID_STATUSES)
            ->get();

        $sinPagar = round((float) $impagas->sum('remaining_balance'), 2);

        $impagas->each(fn (Installment $cuota) => $cuota->update([
            'status' => 'cancelled',
            'remaining_balance' => 0,
        ]));

        // El bien vuelve al inventario: la unidad queda disponible para venderla otra
        // vez y, si era un artículo por cantidad, se repone el stock.
        $bienesDevueltos = $credit->items()
            ->get()
            ->filter(fn (\App\Models\CreditItem $item): bool => $item->returnToInventory())
            ->count();

        $this->bienesDevueltos = $bienesDevueltos;

        $credit->update([
            'status' => 'returned',
            'returned_at' => $fecha ? Carbon::parse($fecha) : today(),
            'return_reason' => $motivo !== null ? trim($motivo) : null,
            'return_unpaid_amount' => $sinPagar,
            'return_unpaid_installments' => $impagas->count(),
            'pending_balance' => 0,
        ]);

        return $credit->refresh();
    }
}
