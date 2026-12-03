<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Caja con vendedor opcional y con el cobro clasificado.
 *
 * - `salesperson`: pasa a nullable. No todo ingreso tiene vendedor (un abono en
 *   efectivo, una devolución, un ajuste) y obligarlo forzaba a inventar un nombre.
 * - `charge_type`: qué clase de cobro es (contado, crédito, abono, otro). Es un hecho
 *   del momento, no un estado: no cambia con el tiempo.
 * - `credit_id`: a qué crédito corresponde el ingreso, cuando aplica. El estado del
 *   crédito (abierto/cerrado) **se lee de `credits`**, no se guarda acá: el ingreso solo
 *   apunta, no duplica el pago (los pagos siguen viviendo en `payment_histories`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inflows', function (Blueprint $table): void {
            $table->string('salesperson')->nullable()->change();

            $table->string('charge_type', 20)->nullable()->after('document_type');
            $table->foreignId('credit_id')->nullable()->after('customer_id')
                ->constrained('credits')->nullOnDelete();

            $table->index('charge_type');
        });
    }

    public function down(): void
    {
        Schema::table('inflows', function (Blueprint $table): void {
            $table->dropForeign(['credit_id']);
            $table->dropColumn(['credit_id', 'charge_type']);
            $table->string('salesperson')->nullable(false)->change();
        });
    }
};
