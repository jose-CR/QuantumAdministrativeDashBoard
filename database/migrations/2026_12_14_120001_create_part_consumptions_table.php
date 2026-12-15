<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Salida de repuesto por uso en servicio.
 *
 * Una venta (Inflow) ya descuenta stock y una compra (Outflow) ya lo suma. Lo
 * que faltaba es el caso sin dinero de por medio: el mecánico toma una pieza
 * para una reparación y el stock tiene que bajar igual, dejando rastro de
 * qué se sacó, cuándo y por qué.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('part_consumptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('article_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedInteger('quantity');

            $table->date('date');

            $table->text('note')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_consumptions');
    }
};
