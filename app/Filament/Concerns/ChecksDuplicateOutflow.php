<?php

namespace App\Filament\Concerns;

use App\Models\Outflow;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

/**
 * Frena el alta o la edición de un egreso cuando la factura ya está cargada.
 *
 * Se considera duplicada la misma **fecha + empresa + número de factura**, sin importar
 * mayúsculas ni espacios. El guardado se corta con `Halt`: en `mutateFormDataBeforeCreate`
 * y `mutateFormDataBeforeSave` Filament lo atrapa y no escribe nada, sin volver a ejecutar
 * el guardado (a diferencia de una `Action`, donde `Halt` sí reejecuta).
 */
trait ChecksDuplicateOutflow
{
    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws Halt cuando ya existe la misma factura.
     */
    protected function assertNotDuplicated(array $datos, ?int $ignorarId = null): void
    {
        $duplicado = Outflow::duplicateOf($datos, $ignorarId);

        if (! $duplicado) {
            return;
        }

        Notification::make()
            ->danger()
            ->title(__('ui.outflows.duplicate_title'))
            ->body(__('ui.outflows.duplicate_body', [
                'date' => $duplicado->invoice_date?->format('d/m/Y') ?? '',
                'company' => $duplicado->company,
                'code' => $duplicado->invoice_code,
                'id' => $duplicado->getKey(),
            ]))
            ->persistent()
            ->send();

        throw new Halt;
    }
}
