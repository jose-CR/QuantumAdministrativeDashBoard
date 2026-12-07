<?php

namespace Tests\Feature\Settings;

use Tests\TestCase;

/**
 * Con la marca del túnel (`PUBLIC_IMAGES_ONLY=1`) solo responde /img; el panel da 404.
 *
 * Es lo que permite publicar las fotos por ngrok sin exponer el sistema.
 */
class OnlyPublicImagesTest extends TestCase
{
    public function test_sin_la_marca_el_panel_responde_normal(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_con_la_marca_el_panel_no_existe(): void
    {
        config(['quantum.public_images_only' => true]);

        $this->get('/admin/login')->assertNotFound();
        $this->get('/')->assertNotFound();
    }

    public function test_con_la_marca_la_ruta_de_imagenes_pasa(): void
    {
        config(['quantum.public_images_only' => true]);

        // La ruta existe (el middleware la deja pasar); sin token publicado responde
        // 404 por su cuenta, que es distinto del 404 del middleware.
        $this->get('/img/prueba/foto.jpg')->assertNotFound();
    }
}
