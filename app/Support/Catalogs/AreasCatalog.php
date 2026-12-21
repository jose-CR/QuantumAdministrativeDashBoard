<?php

namespace App\Support\Catalogs;

use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

/**
 * Áreas del taller (Administración, Taller, …), guardadas en un JSON y no en la base.
 *
 * Igual que CompaniesCatalog pero mínimo: solo una lista de nombres (sin activa/inactiva
 * ni versiones en disco). El archivo se edita desde General → Áreas o a mano, y vive
 * fuera del repo (`storage/app/private/catalogs/areas.json`); la copia de
 * `database/data/` es solo el arranque de una instalación nueva.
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
     * Áreas guardadas, ya recortadas, sin vacías y ordenadas (sin importar mayúsculas).
     *
     * @return array<int, string>
     */
    public function all(): array
    {
        return $this->normalizar($this->read()['areas'] ?? []);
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
     * Marca de la última modificación del archivo, para detectar cambios por fuera.
     */
    public function lastModified(): ?int
    {
        $ruta = $this->path();

        return File::exists($ruta) ? (File::lastModified($ruta) ?: null) : null;
    }

    /**
     * @return array{version: int, updated_at: string|null, edited_by: string|null}
     */
    public function meta(): array
    {
        $crudo = $this->read();

        return [
            'version' => (int) ($crudo['version'] ?? 0),
            'updated_at' => $crudo['updated_at'] ?? null,
            'edited_by' => $crudo['edited_by'] ?? null,
        ];
    }

    /**
     * Áreas repetidas dentro de la lista que se quiere guardar.
     *
     * @param  array<int, mixed>  $areas
     * @return array<int, string>
     */
    public function duplicates(array $areas): array
    {
        $vistos = [];
        $repetidos = [];

        foreach ($areas as $area) {
            $nombre = trim((string) (is_array($area) ? ($area['name'] ?? '') : $area));

            if ($nombre === '') {
                continue;
            }

            $clave = mb_strtolower($nombre);

            if (isset($vistos[$clave])) {
                $repetidos[$clave] = $vistos[$clave];

                continue;
            }

            $vistos[$clave] = $nombre;
        }

        return array_values($repetidos);
    }

    /**
     * Áreas que se quieren guardar y que ya están en el archivo (las agregó otro
     * administrador mientras esta pantalla estaba abierta).
     *
     * @param  array<int, mixed>  $areas
     * @return array<int, string>
     */
    public function collisionsWithStored(array $areas): array
    {
        $existentes = collect($this->all())
            ->mapWithKeys(fn (string $area): array => [mb_strtolower($area) => $area]);

        $choques = [];

        foreach ($areas as $area) {
            $nombre = trim((string) (is_array($area) ? ($area['name'] ?? '') : $area));

            if ($nombre !== '' && $existentes->has(mb_strtolower($nombre))) {
                $choques[] = $nombre;
            }
        }

        return array_values(array_unique($choques));
    }

    /**
     * Guarda la lista completa y devuelve cuántas áreas quedaron.
     *
     * @param  array<int, mixed>  $areas
     *
     * @throws DuplicateCompanyException si hay nombres repetidos.
     */
    public function save(array $areas, ?string $editedBy = null): int
    {
        if (($repetidos = $this->duplicates($areas)) !== []) {
            throw new DuplicateCompanyException($repetidos);
        }

        $limpias = $this->normalizar($areas);
        $actual = $this->read();
        $version = ((int) ($actual['version'] ?? 0)) + 1;

        $json = json_encode([
            'version' => $version,
            'updated_at' => now()->toIso8601String(),
            'edited_by' => $editedBy,
            'areas' => $limpias,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $ruta = $this->path();
        File::ensureDirectoryExists(dirname($ruta));

        $temporal = $ruta . '.tmp';

        if (file_put_contents($temporal, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException(__('ui.general.save_failed'));
        }

        if (! rename($temporal, $ruta)) {
            @unlink($temporal);

            throw new RuntimeException(__('ui.general.save_failed'));
        }

        return count($limpias);
    }

    /**
     * Recorta, descarta vacías y ordena por nombre (sin importar mayúsculas).
     *
     * @param  array<int, mixed>  $areas
     * @return array<int, string>
     */
    private function normalizar(array $areas): array
    {
        $limpias = [];

        foreach ($areas as $area) {
            $nombre = trim((string) (is_array($area) ? ($area['name'] ?? '') : $area));

            if ($nombre === '') {
                continue;
            }

            $limpias[] = $nombre;
        }

        sort($limpias, SORT_NATURAL | SORT_FLAG_CASE);

        return array_values(array_unique($limpias));
    }

    /**
     * @return array{version?: int, updated_at?: string|null, edited_by?: string|null, areas?: array<int, mixed>}
     */
    private function read(): array
    {
        $ruta = $this->path();

        if (! File::exists($ruta)) {
            $this->seed();
        }

        if (! File::exists($ruta)) {
            return ['areas' => []];
        }

        try {
            $datos = json_decode((string) File::get($ruta), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException(__('ui.general.areas_invalid_json', ['error' => $error->getMessage()]));
        }

        return is_array($datos) ? $datos : ['areas' => []];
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
