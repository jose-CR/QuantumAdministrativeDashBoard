<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Huella digital del crédito (HMAC-SHA256 en hexadecimal: 64 caracteres).
 *
 * Nullable a propósito: los créditos viejos no la tienen y se sellan con el botón
 * «Crear huella» desde la tabla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credits', function (Blueprint $table): void {
            $table->char('huella', 64)->nullable()->after('status');
            $table->index('huella');
        });
    }

    public function down(): void
    {
        Schema::table('credits', function (Blueprint $table): void {
            $table->dropIndex(['huella']);
            $table->dropColumn('huella');
        });
    }
};
