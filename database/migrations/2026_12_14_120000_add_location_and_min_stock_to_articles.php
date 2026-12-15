<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ubicación física y stock mínimo para el inventario de repuestos.
 *
 * El inventario que se llevaba a mano en Excel tenía «Letra» + «Ubicación»
 * (dónde está la pieza en bodega) y un mínimo para saber cuándo reponer.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('location_letter', 8)->nullable()->after('stock');
            $table->string('location')->nullable()->after('location_letter');
            $table->unsignedInteger('min_stock')->default(0)->after('location');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['location_letter', 'location', 'min_stock']);
        });
    }
};
