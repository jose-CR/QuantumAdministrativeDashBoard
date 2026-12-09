<?php

namespace App\Services\Customers;

use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Gestion;

/**
 * Registra una gestión de cobranza de un cliente.
 *
 * El teléfono NO se pide: es el del cliente al que se llamó. Si el cliente no
 * tiene ninguno cargado se corta con un aviso, porque la gestión sin número no
 * sirve para volver a contactarlo.
 */
class RegisterGestionService
{
    public function execute(Customer $cliente, string $persona, string $comentario): Gestion
    {
        $telefono = trim((string) $cliente->phone_primary);

        if ($telefono === '') {
            throw BusinessRuleException::document(
                __('ui.gestion.customer_without_phone', ['name' => $cliente->full_name])
            );
        }

        $persona = trim($persona);
        $comentario = trim($comentario);

        if ($persona === '') {
            throw BusinessRuleException::field('persona', __('ui.gestion.persona_required'));
        }

        if ($comentario === '') {
            throw BusinessRuleException::field('comentario', __('ui.gestion.comment_required'));
        }

        return Gestion::query()->create([
            'customer_id' => $cliente->getKey(),
            'persona' => $persona,
            'numero_telefono' => $telefono,
            'comentario' => $comentario,
        ]);
    }
}
