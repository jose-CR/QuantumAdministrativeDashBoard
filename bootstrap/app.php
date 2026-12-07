<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
        $middleware->alias([
            'attachments.access' => \App\Http\Middleware\EnsureAttachmentAccess::class,
        ]);

        // Solo actúa cuando el vhost del túnel marca PUBLIC_IMAGES_ONLY=1: ahí el panel
        // queda fuera y únicamente responde /img (ver scripts/configurar-ngrok.sh).
        $middleware->append(\App\Http\Middleware\OnlyPublicImages::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
