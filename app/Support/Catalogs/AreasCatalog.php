<?php

namespace App\Support\Catalogs;

use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

/**
 * Áreas del taller (Administración, Taller, …), guardadas en un JSON y no en la base.
 *
 * Igual que CompaniesCatalog pero mínimo: el archivo se lee del storage y solo se
 * arranca una vez copiando la plantilla de `database/data/areas.json`. No tiene
 * pantalla de edición ni versiones: es una lista corta y, si hace falta, se edita el
 * JSON a mano.
 */
final class AreasCatalog
{
    public function path(): string
    {
        $configurada = config('quantum.areas.path');

        return filled($configurada)
            ? (string) $configurada
            : storage_path('app/private/catalogs/areas.json');
    }

    public function seedPath(): string
    {
        return database_path('data/areas.json');
    }

    /**
     * Áreas guardadas, ya recortadas, sin vacías y en el orden del archivo.
     *
     * @return array<int, string>
     */
    public function all(): array
    {
        return array_values(array_filter(array_map(
            'trim',
            $this->read()
        )));
    }

    /**
     * Opciones listas para un select: etiqueta = valor.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        $opciones = [];

        foreach ($this->all() as $area) {
            $opciones[$area] = $area;
        }

        return $opciones;
    }

    /**
     * @return array<int, string>
     */
    private function read(): array
    {
        $ruta = $this->path();

        if (! File::exists($ruta)) {
            $this->seed();
        }

        if (! File::exists($ruta)) {
            return [];
        }

        try {
            $datos = json_decode((string) File::get($ruta), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException(__('ui.general.invalid_json', ['error' => $error->getMessage()]));
        }

        return is_array($datos['areas'] ?? null) ? $datos['areas'] : [];
    }

    /**
     * Primera vez: se copia la plantilla del repo.
     */
    private function seed(): void
    {
        $ruta = $this->path();
        File::ensureDirectoryExists(dirname($ruta));

        if (File::exists($this->seedPath())) {
            File::copy($this->seedPath(), $ruta);

            return;
        }

        File::put($ruta, json_encode(['areas' => []], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL);
    }
}
