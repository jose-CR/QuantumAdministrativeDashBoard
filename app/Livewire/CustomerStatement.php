<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Services\Reports\AccountStatementService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Estado de cuenta dentro de la ficha del cliente.
 *
 * No descarga el Excel (eso es AccountStatementAction): muestra en pantalla las
 * mismas cifras —resumen, créditos, facturas pendientes e historial pagado— con la
 * regla if/else que decide qué bloque va según lo que el cliente tenga.
 */
class CustomerStatement extends Component
{
    public Customer $record;

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function datos(): array
    {
        return app(AccountStatementService::class)->panel($this->record);
    }

    public function render()
    {
        return view('livewire.customer-statement');
    }
}
