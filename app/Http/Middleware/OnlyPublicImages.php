<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo la ruta de imágenes públicas cuando el panel se publica por un túnel.
 *
 * El túnel (ngrok) apunta a un vhost de Apache que marca `PUBLIC_IMAGES_ONLY=1`. Con esa
 * marca, cualquier ruta que no sea `/img/...` responde 404: así lo único que queda
 * expuesto son las fotos publicadas, aunque el túnel apunte al mismo Laravel del panel.
 *
 * Sin la marca (el panel normal, en la red del taller) no hace nada.
 */
class OnlyPublicImages
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->publicaSoloImagenes()) {
            return $next($request);
        }

        $permitidas = ['img', 'img/*'];

        if (! $request->is(...$permitidas)) {
            abort(404);
        }

        return $next($request);
    }

    private function publicaSoloImagenes(): bool
    {
        // Apache lo pone con SetEnv en el vhost del túnel; la config permite lo mismo
        // desde una prueba, porque ahí no hay servidor web que setee variables.
        $marca = $_SERVER['PUBLIC_IMAGES_ONLY'] ?? null;

        if ($marca !== null) {
            return filter_var($marca, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('quantum.public_images_only', false);
    }
}
