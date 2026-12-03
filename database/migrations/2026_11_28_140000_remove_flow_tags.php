<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Borra las etiquetas de ingresos y egresos.
 *
 * Esas etiquetas se usaban para marcar movimientos de caja (compras, gastos de taller),
 * pero en la práctica no se usaron y ensuciaban las columnas del listado. Las etiquetas
 * de **clientes** no se tocan: son otra cosa y siguen en uso.
 *
 * La relación de Spatie (`taggables`) borra en cascada, pero se limpia primero para
 * dejar el conteo en la salida de la migración.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tipos = ['inflow', 'outflow'];

        $ids = DB::table('tags')->whereIn('type', $tipos)->pluck('id');

        if ($ids->isEmpty()) {
            echo "No hay etiquetas de ingresos ni egresos: nada que borrar.\n";

            return;
        }

        $vinculos = DB::table('taggables')->whereIn('tag_id', $ids)->count();

        DB::table('taggables')->whereIn('tag_id', $ids)->delete();
        $borradas = DB::table('tags')->whereIn('id', $ids)->delete();

        echo "Etiquetas borradas: {$borradas} · vínculos con movimientos: {$vinculos}\n";
    }

    public function down(): void
    {
        // No se deshace: las etiquetas se borraron a pedido del usuario. El respaldo de
        // `tags` y `taggables` está en storage/app/backups/ por si hay que recuperarlas.
    }
};
