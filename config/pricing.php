<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuración de Precios - Valores por Defecto
    |--------------------------------------------------------------------------
    |
    | ESTOS SON VALORES POR DEFECTO/FALLBACK.
    | La configuración real se maneja desde el panel de administración
    | en /central-console/billing/ y se guarda en la tabla 'configurations'.
    |
    | Para editar precios, margen de ganancia, planes, etc.:
    | Ir a: Panel Central > Billing & Credits > Credit Pricing / Storage Plans
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Precios de Tokens (Fallback)
    |--------------------------------------------------------------------------
    |
    | Valores por defecto si no existen en la base de datos.
    | Editar desde: Panel Central > Credit Pricing
    |
    */
    'token_prices' => [
        'deepseek-chat' => [
            'prompt' => 0.0001,
            'completion' => 0.0002,
        ],
        'deepseek-coder' => [
            'prompt' => 0.0001,
            'completion' => 0.0002,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Margen de Ganancia (Fallback)
    |--------------------------------------------------------------------------
    |
    | Valor por defecto: 20% de margen (costo × 1.20)
    | Editar desde: Panel Central > Credit Pricing > Profit Margin (%)
    |
    */
    'profit_margin_percent' => 20,

    /*
    |--------------------------------------------------------------------------
    | Montos de Crédito (Fallback)
    |--------------------------------------------------------------------------
    |
    | Valores por defecto si no existen en BD.
    | Editar desde: Panel Central > Credit Pricing
    |
    */
    'credit_amounts' => [5, 10, 20, 50, 100],

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento (Fallback)
    |--------------------------------------------------------------------------
    |
    | Valores por defecto si no existen en BD.
    | Editar desde: Panel Central > Storage Plans
    |
    */
    'free_storage_gb' => 1,
    'storage_price_per_gb' => 1,
    'high_storage_threshold' => 80,

    /*
    |--------------------------------------------------------------------------
    | Planes de Almacenamiento (Fallback)
    |--------------------------------------------------------------------------
    |
    | Valores por defecto si no existen en BD.
    | Editar desde: Panel Central > Storage Plans
    |
    */
    'storage_plans' => [
        [
            'id' => 'basic',
            'name' => 'Básico',
            'gb' => 1,
            'price' => 0,
            'description' => '1 GB incluido gratis',
        ],
        [
            'id' => 'extra_5',
            'name' => 'Extra 5GB',
            'gb' => 5,
            'price' => 5,
            'description' => '5 GB adicionales',
        ],
        [
            'id' => 'extra_10',
            'name' => 'Extra 10GB',
            'gb' => 10,
            'price' => 8,
            'description' => '10 GB adicionales',
        ],
        [
            'id' => 'extra_25',
            'name' => 'Extra 25GB',
            'gb' => 25,
            'price' => 15,
            'description' => '25 GB adicionales',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Umbrales (Fallback)
    |--------------------------------------------------------------------------
    |
    | Valores por defecto si no existen en BD.
    | Editar desde: Panel Central > Credit Pricing / Storage Plans
    |
    */
    'low_balance_threshold' => 1.00,

    /*
    |--------------------------------------------------------------------------
    | Multiplicadores de BD (Fallback)
    |--------------------------------------------------------------------------
    |
    | Bytes estimados por tipo de registro.
    | Editar desde: Panel Central > Storage Plans (próximamente)
    |
    */
    'db_storage_multipliers' => [
        'messages' => 500,
        'contacts' => 200,
        'conversations' => 100,
        'logs' => 300,
        'files_metadata' => 150,
    ],
];
