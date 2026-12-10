<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige egresos cargados con el año mal escrito (por ejemplo 0026 en vez de 2026).
 *
 * Un egreso con año 0026 se escapa de todos los cierres y de todos los informes por
 * rango: queda fuera del mes, del año y del total. El error es del año, no de la fecha,
 * así que se suman 2000 años; el día y el mes se respetan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('outflows')
            ->where('invoice_date', '<', '2000-01-01')
            ->update(['invoice_date' => DB::raw("invoice_date + interval '2000 years'")]);
    }

    public function down(): void
    {
        // No se revierte: volver a poner un año inválido no tiene sentido.
    }
};
