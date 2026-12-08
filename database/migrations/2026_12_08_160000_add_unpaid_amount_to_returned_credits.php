<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuánto quedó sin pagar al devolver el bien.
 *
 * Al registrar la devolución las cuotas impagas se cancelan y el saldo pasa a cero,
 * así que sin estos dos datos se perdía el número que importa para la negociación:
 * cuántas cuotas y cuánto dinero quedaron sin pagar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credits', function (Blueprint $table): void {
            $table->decimal('return_unpaid_amount', 10, 2)->nullable()->after('return_reason');
            $table->unsignedSmallInteger('return_unpaid_installments')->nullable()->after('return_unpaid_amount');
        });
    }

    public function down(): void
    {
        Schema::table('credits', function (Blueprint $table): void {
            $table->dropColumn(['return_unpaid_amount', 'return_unpaid_installments']);
        });
    }
};
