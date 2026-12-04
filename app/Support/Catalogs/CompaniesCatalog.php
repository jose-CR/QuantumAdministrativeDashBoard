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
 * La escritura es atómica: un temporal y un `rename`, así nunca queda un JSON a medias.
 * Antes de guardar se deja un `.bak` y se comprueba que el archivo no haya cambiado
 * desde que se abrió la pantalla.
 */
final class CompaniesCatalog
{
    public const VERSION = 1;

    public function path(): string
    {
        return (string) config(
            'quantum.companies.path',
            storage_path('app/private/catalogs/companies.json'),
        );
    }

    public function seedPath(): string
    {
        return database_path('data/companies.json');
    }

    /**
     * Empresas guardadas, ya normalizadas (nombre recortado, activo booleano).
     *
     * @return array<int, array{name: string, active: bool}>
     */
    public function all(): array
    {
        $crudo = $this->read();

        return collect($crudo['companies'] ?? [])
            ->map(fn (mixed $empresa): array => [
                'name' => trim((string) ($empresa['name'] ?? '')),
                'active' => (bool) ($empresa['active'] ?? true),
            ])
            ->filter(fn (array $empresa): bool => $empresa['name'] !== '')
            ->values()
            ->all();
    }

    /**
     * Guarda la lista completa y devuelve cuántas empresas quedaron.
     *
     * @param  array<int, array{name?: string|null, active?: bool|null}>  $empresas
     */
    public function save(array $empresas): int
    {
        $limpias = [];
        $vistas = [];

        foreach ($empresas as $empresa) {
            $nombre = trim((string) ($empresa['name'] ?? ''));

            if ($nombre === '') {
                continue;
            }

            // Dos empresas con el mismo nombre (sin importar mayúsculas) no tienen
            // sentido en un listado de trabajo: gana la primera.
            $clave = mb_strtolower($nombre);

            if (isset($vistas[$clave])) {
                continue;
            }

            $vistas[$clave] = true;
            $limpias[] = ['name' => $nombre, 'active' => (bool) ($empresa['active'] ?? true)];
        }

        $json = json_encode([
            'version' => self::VERSION,
            'updated_at' => now()->toIso8601String(),
            'companies' => $limpias,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $ruta = $this->path();
        File::ensureDirectoryExists(dirname($ruta));

        // Respaldo del estado anterior, sin detener el guardado si no se puede copiar.
        if (File::exists($ruta)) {
            @copy($ruta, $ruta . '.bak');
        }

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
     * @return array{version?: int, updated_at?: string|null, companies?: array<int, mixed>}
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
            'version' => self::VERSION,
            'updated_at' => null,
            'companies' => [],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL);
    }
}
