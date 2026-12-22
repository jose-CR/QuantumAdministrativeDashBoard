<?php

return [

    'installments' => [
        'max' => (int) env('CREDITS_MAX_INSTALLMENTS', 100),
        'max_total_ratio' => (float) env('CREDITS_MAX_TOTAL_RATIO', 3)
    ],

    /* Tasa de interés por cuota cuando se pacta un interés fijo (%). */
    'interest' => [
        'max_rate' => (float) env('CREDITS_MAX_INTEREST_RATE', 20),
    ],

    'periodicities' => ['weekly', 'monthly', 'yearly'],

    /*
    |--------------------------------------------------------------------------
    | Estados
    |--------------------------------------------------------------------------
    |
    | Esta lista documenta lo que acepta la base: los valores reales están en el
    | CHECK de `credits.status` e `installments.status`. Si una migración cambia
    | el CHECK, se actualiza acá. `partial` quedó fuera de cuotas: nunca se
    | escribió y la base no lo acepta.
    |
    */
    'statuses' => [
        'credit'      => ['pending', 'active', 'paid', 'refinanced', 'cancelled', 'defaulted', 'completed'],
        'installment' => ['pending', 'paid', 'late', 'cancelled', 'refinanced', 'completed'],
    ],

    'currency' => 'USD',

    /*
/*
     * Informe de créditos vencidos: la etiqueta que marca a un cliente como EMPRESA.
     * Esos créditos se excluyen del estado de cuenta de personas. Se compara contra el
     * nombre de la etiqueta de cliente; si no existe, el informe no filtra nada.
     */
    'statement' => [
        'company_tag' => 'Empresa',

        /*
         * Cuántas gestiones de cobro se listan en la hoja de cada cliente del informe.
         * Son las más recientes: es lo que el vendedor necesita para llamar. Debajo van
         * filas en blanco para anotar a mano la gestión del día.
         */
        'gestiones' => 5,
    ],

    /*
     * Avisos al panel cuando alguien de ventas sube fotos.
     *
     * `sales_role` es el rol que dispara el aviso; `recipient_roles` los que lo
     * reciben (el que subió nunca se avisa a sí mismo); `group_minutes` es la ventana
     * en la que varias subidas cuentan como una sola.
     */
    'notifications' => [
        'sales_role' => 'ventas',
        'recipient_roles' => ['super_admin', 'Administrativo'],
        'group_minutes' => 5,
    ],

    /*
     * Empresas: viven en un JSON fuera del repo (para que editarlas no ensucie el
     * árbol de git). Vacío = storage/app/private/catalogs/companies.json.
     */
    'companies' => [
        'path' => env('COMPANIES_CATALOG_PATH'),
    ],

    /*
     * Áreas del taller (catálogo chico en JSON, igual que el de empresas).
     * Vacío = storage/app/private/catalogs/areas.json.
     */
    'areas' => [
        'path' => env('AREAS_CATALOG_PATH'),
    ],

    /*
     * Publicación por túnel: cuando el vhost marca PUBLIC_IMAGES_ONLY, el panel
     * responde 404 y solo pasa /img. Acá queda el valor para pruebas.
     */
    'public_images_only' => env('PUBLIC_IMAGES_ONLY', false),

    /*
     * Quién puede sacar un adjunto afuera (URL pública para publicaciones).
     * Los clientes quedan fuera a propósito: sus comprobantes e identificaciones
     * no se publican nunca.
     */
    'public_attachments' => [
        'article' => 'App\Models\Article',
    ],

    /*
     * De dónde salen las URLs públicas (fotos para compartir).
     *
     * Si está vacío se usa la misma dirección del panel (APP_URL). Con un dominio
     * propio conviene un nombre aparte —por ejemplo https://media.tudominio.com—
     * para que ese nombre sirva SOLO las imágenes y el panel no quede expuesto.
     */
    'media_url' => env('MEDIA_URL'),

    /*
    |--------------------------------------------------------------------------
    | Python
    |--------------------------------------------------------------------------
    |
    | Los exports arman el ZIP (Excel + adjuntos) con python/scripts/cash_report.py.
    | `bin` es la ruta al intérprete; vacío = se resuelve solo (venv del proyecto,
    | luego /usr/bin/python3). Ver App\Support\PythonBinary.
    |
    */
    'python' => [
        'bin' => env('PYTHON_BIN'),
        'script' => 'python/scripts/cash_report.py',
    ],

];