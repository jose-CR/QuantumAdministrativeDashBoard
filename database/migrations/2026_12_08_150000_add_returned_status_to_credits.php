<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Devolución de un crédito: el cliente devuelve el bien.
 *
 * El crédito NO se borra: queda en el historial con estado «returned» (Devuelto) y
 * la fecha y el motivo de la devolución. Antes el único estado parecido era
 * «cancelled», que se usa para un crédito anulado por error: mezclarlos impide
 * separar una cosa de la otra en los informes.
 */
return new class extends Migration
{
    /** Estados que acepta la tabla, incluido el nuevo. */
    private const ESTADOS = [
        'pending',
        'active',
        'paid',
        'refinanced',
        'cancelled',
        'defaulted',
        'completed',
        'returned',
    ];

    public function up(): void
    {
        Schema::table('credits', function (Blueprint $table): void {
            // Fecha del hecho: el historial tiene que decir cuándo se devolvió.
            $table->date('returned_at')->nullable()->after('status');
            $table->string('return_reason')->nullable()->after('returned_at');
        });

        // El CHECK de la tabla no admitía «returned».
        DB::statement('ALTER TABLE credits DROP CONSTRAINT IF EXISTS credits_status_check');
        DB::statement(sprintf(
            "ALTER TABLE credits ADD CONSTRAINT credits_status_check CHECK (status IN ('%s'))",
            implode("', '", self::ESTADOS),
        ));
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE credits DROP CONSTRAINT IF EXISTS credits_status_check');
        DB::statement(sprintf(
            "ALTER TABLE credits ADD CONSTRAINT credits_status_check CHECK (status IN ('%s'))",
            implode("', '", array_diff(self::ESTADOS, ['returned'])),
        ));

        Schema::table('credits', function (Blueprint $table): void {
            $table->dropColumn(['returned_at', 'return_reason']);
        });
    }
};
