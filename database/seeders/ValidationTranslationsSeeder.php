<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Rehace las traducciones de validación en la base con el texto de `lang/`.
 *
 * Las 132 filas del grupo `validation` de `language_lines` tenían los idiomas
 * **cambiados** (`es` con el texto en inglés y `en` con el español), y como el panel lee
 * las traducciones de la base antes que de los archivos, los errores de formulario salían
 * en inglés: «The número de factura field is required.».
 *
 * Es idempotente: vuelve a escribir las mismas filas con el texto de los archivos, así se
 * puede correr en cada despliegue.
 */
class ValidationTranslationsSeeder extends Seeder
{
    public function run(): void
    {
        $espanol = Arr::dot(require lang_path('es/validation.php'));
        $ingles = Arr::dot(require lang_path('en/validation.php'));

        $filas = 0;

        foreach ($espanol as $clave => $texto) {
            if (! is_string($texto)) {
                continue;
            }

            $inglesTexto = is_string($ingles[$clave] ?? null) ? $ingles[$clave] : null;

            $existente = DB::table('language_lines')
                ->where('group', 'validation')
                ->where('key', $clave)
                ->first();

            $datos = [
                'text' => json_encode(
                    ['es' => $texto, 'en' => $inglesTexto],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                ),
                'updated_at' => now(),
            ];

            if ($existente) {
                DB::table('language_lines')->where('id', $existente->id)->update($datos);
            } else {
                DB::table('language_lines')->insert($datos + [
                    'group' => 'validation',
                    'key' => $clave,
                    'created_at' => now(),
                ]);
            }

            $filas++;
        }

        $this->command?->info("Traducciones de validación actualizadas: {$filas} claves.");
    }
}
