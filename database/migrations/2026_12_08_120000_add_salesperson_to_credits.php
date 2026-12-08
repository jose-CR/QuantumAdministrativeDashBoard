<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quién vendió el crédito.
 *
 * Se guarda el nombre como texto, igual que `inflows.salesperson`: si mañana el
 * empleado se borra, el crédito conserva quién lo vendió y los informes por
 * vendedor siguen cuadrando.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credits', function (Blueprint $table): void {
            $table->string('salesperson')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('credits', function (Blueprint $table): void {
            $table->dropColumn('salesperson');
        });
    }
};
