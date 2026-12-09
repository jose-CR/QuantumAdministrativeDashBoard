<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gestiones de cobranza de un cliente.
 *
 * Una gestión es la llamada/visita que se le hace a un cliente: queda con el
 * comentario de lo hablado, el teléfono con el que se lo contactó, quién la hizo
 * (persona vendedora) y la fecha/hora en que se registró.
 *
 * Cuelga del CLIENTE, no del crédito: la historia es del cliente y sirve igual si
 * mañana se le abre otro crédito.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gestiones', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete();

            $table->string('persona', 255);          // quién hizo la gestión
            $table->string('numero_telefono', 25);   // número del cliente al que se llamó
            $table->text('comentario');              // qué se habló / qué se acordó

            $table->timestamps();                    // fecha y hora de la gestión

            $table->index(['customer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gestiones');
    }
};
