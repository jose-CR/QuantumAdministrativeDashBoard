<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parámetros de empleados, en una sola fila editable desde el panel — igual que los de
 * la planilla.
 *
 * El primero es el prefijo del código de vendedor: antes era una constante en el código
 * (`VEN-`), así que cambiarlo pedía tocar PHP y volver a desplegar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('salesperson_code_prefix', 10)->default('VEN-');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_settings');
    }
};
