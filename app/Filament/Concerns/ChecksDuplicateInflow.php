<?php

namespace App\Filament\Concerns;

use App\Models\Inflow;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

/**
 * Frena el alta o la edición de un ingreso cuando la factura ya está cargada.
 *
 * Se considera duplicada la misma **fecha + cliente + número de factura**, sin importar
 * mayúsculas ni espacios. Se corta con `Halt` desde los hooks del formulario, donde
 * Filament lo atrapa y no escribe nada.
 */
trait ChecksDuplicateInflow
{
    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws Halt cuando ya existe la misma factura.
     */
    protected function assertNotDuplicated(array $datos, ?int $ignorarId = null): void
    {
        $duplicado = Inflow::duplicateOf($datos, $ignorarId);

        if (! $duplicado) {
            return;
        }

        Notification::make()
            ->danger()
            ->title(__('ui.inflows.duplicate_title'))
            ->body(__('ui.inflows.duplicate_body', [
                'date' => $duplicado->date?->format('d/m/Y') ?? '',
                'customer' => $duplicado->customer?->full_name ?? '',
                'code' => $duplicado->invoice_number,
                'id' => $duplicado->getKey(),
            ]))
            ->persistent()
            ->send();

        throw new Halt;
    }
}
