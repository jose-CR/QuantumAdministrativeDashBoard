<?php

namespace App\Support\Catalogs;

use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

/**
 * Las empresas del taller, guardadas en un JSON y no en la base.
 *
 * El archivo lo escribe el panel (pantalla General → Empresas) y vive fuera del repo
 * (`storage/app/private/catalogs/companies.json`) para que editarlo no ensucie el árbol
 * de git y el próximo despliegue siga entrando limpio. La copia de `database/data/` es
 * solo el arranque de una instalación nueva.
 *
 * La escritura es atómica (temporal + `rename`), así nunca queda un JSON a medias. Cada
 * guardado deja una **versión** en `versions/` que no se sobrescribe nunca, anota quién
 * editó y guarda la lista ordenada por nombre.
 */
final class CompaniesCatalog
{
    public const VERSION = 1;

    public function path(): string
    {
        // Ojo: la clave de config existe siempre, así que `config($clave, $default)` NO
        // usa el valor por defecto cuando `env()` no está definido (devuelve null). Con
        // `(string)` eso se convertía en ruta vacía y el guardado moría con
        // «mkdir(): Invalid path».
        $configurada = config('quantum.companies.path');

        return filled($configurada)
            ? (string) $configurada
            : storage_path('app/private/catalogs/companies.json');
    }

    public function versionsPath(): string
    {
        return dirname($this->path()) . '/versions';
    }

    public function seedPath(): string
    {
        return database_path('data/companies.json');
    }

    /**
     * Empresas guardadas, ya normalizadas (nombre recortado, activo booleano) y en orden.
     *
     * @return array<int, array{name: string, active: bool}>
     */
    public function all(): array
    {
        $crudo = $this->read();

        return $this->normalizar($crudo['companies'] ?? []);
    }

    /**
     * Nombres de las empresas, con su estado, listos para un select.
     *
     * @return array<string, string> etiqueta => valor
     */
    public function options(): array
    {
        $opciones = [];

        foreach ($this->all() as $empresa) {
            $etiqueta = $empresa['active']
                ? $empresa['name']
                : $empresa['name'] . ' · ' . __('ui.general.inactive');

            $opciones[$etiqueta] = $empresa['name'];
        }

        return $opciones;
    }

    /**
     * Nombre, fecha y autor del último guardado.
     *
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
     * Nombres repetidos dentro de la lista que se quiere guardar.
     *
     * @param  array<int, mixed>  $empresas
     * @return array<int, string>
     */
    public function duplicates(array $empresas): array
    {
        $vistos = [];
        $repetidos = [];

        foreach ($empresas as $empresa) {
            $nombre = is_array($empresa) ? trim((string) ($empresa['name'] ?? '')) : '';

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
     * Nombres que se quieren guardar y que ya están en el archivo (los agregó otro
     * administrador mientras esta pantalla estaba abierta).
     *
     * @param  array<int, mixed>  $empresas
     * @return array<int, string>
     */
    public function collisionsWithStored(array $empresas): array
    {
        $existentes = collect($this->all())
            ->keyBy(fn (array $empresa): string => mb_strtolower($empresa['name']));

        $choques = [];

        foreach ($empresas as $empresa) {
            $nombre = is_array($empresa) ? trim((string) ($empresa['name'] ?? '')) : '';

            if ($nombre !== '' && $existentes->has(mb_strtolower($nombre))) {
                $choques[] = $nombre;
            }
        }

        return array_values(array_unique($choques));
    }

    /**
     * Guarda la lista completa y devuelve cuántas empresas quedaron.
     *
     * @param  array<int, mixed>  $empresas
     *
     * @throws DuplicateCompanyException si hay nombres repetidos.
     */
    public function save(array $empresas, ?string $editedBy = null): int
    {
        if (($repetidos = $this->duplicates($empresas)) !== []) {
            throw new DuplicateCompanyException($repetidos);
        }

        $limpias = $this->normalizar($empresas);
        $actual = $this->read();
        $version = ((int) ($actual['version'] ?? 0)) + 1;

        $json = json_encode([
            'version' => $version,
            'updated_at' => now()->toIso8601String(),
            'edited_by' => $editedBy,
            'companies' => $limpias,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $ruta = $this->path();
        File::ensureDirectoryExists(dirname($ruta));

        $this->snapshot($json, $version);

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
     * Marca de la última modificación del archivo, para detectar cambios por fuera.
     */
    public function lastModified(): ?int
    {
        $ruta = $this->path();

        if (! File::exists($ruta)) {
            return null;
        }

        return File::lastModified($ruta) ?: null;
    }

    /**
     * Versiones guardadas, de la más nueva a la más vieja.
     *
     * @return array<int, string>
     */
    public function versions(): array
    {
        if (! File::isDirectory($this->versionsPath())) {
            return [];
        }

        return collect(File::files($this->versionsPath()))
            ->map(fn ($archivo): string => $archivo->getFilename())
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * Copia inmutable del estado que se está por guardar: cada versión lleva su número
     * y su fecha, y no se pisa aunque se guarde dos veces en el mismo segundo.
     */
    private function snapshot(string $json, int $version): void
    {
        $carpeta = $this->versionsPath();
        File::ensureDirectoryExists($carpeta);

        $base = sprintf('companies-v%03d-%s', $version, now()->format('Ymd-His'));
        $ruta = "{$carpeta}/{$base}.json";

        if (File::exists($ruta)) {
            $ruta = "{$carpeta}/{$base}-" . substr((string) microtime(true), -5) . '.json';
        }

        File::put($ruta, $json . PHP_EOL);
    }

    /**
     * Recorta, descarta vacías y ordena por nombre (sin importar mayúsculas).
     *
     * @param  array<int, mixed>  $empresas
     * @return array<int, array{name: string, active: bool}>
     */
    private function normalizar(array $empresas): array
    {
        $limpias = [];

        foreach ($empresas as $empresa) {
            if (! is_array($empresa)) {
                continue;
            }

            $nombre = trim((string) ($empresa['name'] ?? ''));

            if ($nombre === '') {
                continue;
            }

            $limpias[] = ['name' => $nombre, 'active' => (bool) ($empresa['active'] ?? true)];
        }

        usort($limpias, fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $limpias;
    }

    /**
     * @return array{version?: int, updated_at?: string|null, edited_by?: string|null, companies?: array<int, mixed>}
     */
    private function read(): array
    {
        $ruta = $this->path();

        if (! File::exists($ruta)) {
            $this->seed();
        }

        if (! File::exists($ruta)) {
            return ['companies' => []];
        }

        try {
            $datos = json_decode((string) File::get($ruta), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException(__('ui.general.invalid_json', ['error' => $error->getMessage()]));
        }

        return is_array($datos) ? $datos : ['companies' => []];
    }

    /**
     * Primera vez: se copia la plantilla del repo, vacía.
     */
    private function seed(): void
    {
        $ruta = $this->path();
        File::ensureDirectoryExists(dirname($ruta));

        if (File::exists($this->seedPath())) {
            File::copy($this->seedPath(), $ruta);

            return;
        }

        File::put($ruta, json_encode([
            'version' => 0,
            'updated_at' => null,
            'edited_by' => null,
            'companies' => [],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL);
    }
}
