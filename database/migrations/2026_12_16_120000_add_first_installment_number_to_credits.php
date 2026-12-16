<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Número de la primera cuota del crédito.
 *
 * Los créditos normales arrancan en 1 (valor por defecto, no cambia nada de lo
 * existente). Un refinanciamiento sigue la numeración del crédito viejo: si el
 * cliente se quedó en la cuota 7, el crédito nuevo numera 7, 8, 9…
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credits', function (Blueprint $table) {
            $table->unsignedSmallInteger('first_installment_number')->default(1)->after('installments');
        });
    }

    public function down(): void
    {
        Schema::table('credits', function (Blueprint $table) {
            $table->dropColumn('first_installment_number');
        });
    }
};
