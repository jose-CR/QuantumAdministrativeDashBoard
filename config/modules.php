<?php

return [
    // Prefijo del panel en la URL: /admin
    'panel_path' => 'admin',

    // Dónde se guarda el estado que cambia sin deploy.
    'state_file' => storage_path('app/module-states.json'),

    // Estado base si el JSON no dice nada.
    'default_state' => 'enabled',

    // Quién pasa el bloqueo en "preview": rol de Shield que deja entrar.
    'bypass_role' => 'super_admin',

    /*
    |--------------------------------------------------------------------------
    | Claves de traducción
    |--------------------------------------------------------------------------
    |
    | El config no repite textos: apunta a lang/{locale}/modules.php. La clave
    | de cada módulo en 'modules' es también su clave de traducción:
    | 'credits' → modules.modules.credits.label y .message.
    |
    | Si renombrás una clave de módulo, renombrala también en lang/es y lang/en,
    | o la pantalla muestra el nombre técnico de la clave.
    |
    */
    'lang' => [
        'module' => 'modules.modules',
        'states' => 'modules.states',
        'state_descriptions' => 'modules.state_descriptions',
        'blocked' => 'modules.blocked',
        'admin' => 'modules.admin',
        'command' => 'modules.command',
    ],

    // Un módulo por app del panel. 'paths' son los slugs REALES del proyecto.
    'modules' => [
        'clients' => [
            'state' => 'enabled',
            'paths' => [
                'client/customers',
                // La historia de gestiones se entra desde la ficha del cliente.
                'client/gestiones',
            ],
        ],

        'cash' => [
            'state' => 'enabled',
            'paths' => [
                'administration/inflows',
                'administration/outflows',
            ],
        ],

        'inventory' => [
            'state' => 'enabled',
            'paths' => [
                'inventory/articles',
                'inventory/units',
                'inventory/categories',
                'inventory/transportation',
            ],
        ],

        'credits' => [
            'state' => 'enabled',
            'paths' => [
                'credits/loans',
                'credits/installments',
                'credits/history',
            ],
        ],

        'administration' => [
            'state' => 'enabled',
            'paths' => [
                'administration/banks',
                'administration/employees',
                'administration/payroll',
                'users',
            ],
        ],

        'settings' => [
            'state' => 'enabled',
            'paths' => [
                'tags',
                'document-types',
                'shield/roles',
                'translation-manager',
            ],
        ],
    ],
];