<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gestión de cobranza: una llamada o visita al cliente.
 *
 * Guarda el comentario, el teléfono con el que se lo contactó, quién la hizo y la
 * fecha/hora (los timestamps). Cuelga del cliente: la historia es suya, no del
 * crédito.
 */
class Gestion extends Model
{
    /** @use HasFactory<\Database\Factories\GestionFactory> */
    use HasFactory;

    /**
     * Plural en español: Laravel inferiría «gestions» y la tabla es «gestiones».
     */
    protected $table = 'gestiones';

    protected $fillable = [
        'customer_id',
        'persona',
        'numero_telefono',
        'comentario',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
