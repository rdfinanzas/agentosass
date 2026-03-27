<?php

/**
 * Integrations Catalog Configuration
 *
 * Catálogo de integraciones predefinidas con terceros.
 * Define los proveedores disponibles y sus endpoints.
 *
 * @package Config
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Providers Catalog
    |--------------------------------------------------------------------------
    |
    | Catálogo de proveedores de integraciones disponibles.
    | Cada proveedor define sus endpoints, autenticación y configuración.
    |
    */
    'providers' => [
        // ============================================
        // SHOPIFY
        // ============================================
        'shopify' => [
            'name' => 'Shopify',
            'icon' => 'fas fa-shopping-bag',
            'category' => 'ecommerce',
            'description' => 'Plataforma de e-commerce líder para tiendas online.',
            'website' => 'https://shopify.com',
            'auth_type' => 'api_key', // api_key, oauth, bearer_token
            'base_url_template' => '{shop_url}/admin/api/2024-01',
            'verify_path' => '/shop.json',
            'verify_method' => 'GET',
            'auth_config' => [
                'api_key' => [
                    'label' => 'API Key',
                    'placeholder' => 'ej: shpca_1234567890',
                    'required' => true,
                ],
                'api_secret' => [
                    'label' => 'API Secret Key',
                    'placeholder' => 'ej: shpss_1234567890',
                    'required' => true,
                ],
                'shop_url' => [
                    'label' => 'URL de tu tienda',
                    'placeholder' => 'https://mi-tienda.myshopify.com',
                    'required' => true,
                ],
            ],
            'available_endpoints' => [
                'get_products' => [
                    'name' => 'Listar Productos',
                    'method' => 'GET',
                    'path' => '/products.json',
                    'operation_type' => 'read',
                    'description' => 'Obtiene una lista de productos de la tienda.',
                    'parameters' => [
                        'limit' => ['type' => 'integer', 'default' => 50, 'description' => 'Cantidad de productos a obtener'],
                        'since_id' => ['type' => 'integer', 'description' => 'ID a partir del cual listar'],
                    ],
                ],
                'get_product' => [
                    'name' => 'Consultar Producto',
                    'method' => 'GET',
                    'path' => '/products/{id}.json',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los detalles de un producto específico.',
                    'parameters' => [
                        'id' => ['type' => 'string', 'required' => true, 'description' => 'ID del producto'],
                    ],
                    'response_mapping' => [
                        'stock' => 'variants.0.inventory_quantity',
                        'price' => 'variants.0.price',
                        'name' => 'title',
                        'sku' => 'variants.0.sku',
                        'weight' => 'variants.0.grams',
                    ],
                ],
                'update_stock' => [
                    'name' => 'Actualizar Stock',
                    'method' => 'PUT',
                    'path' => '/variants/{id}.json',
                    'operation_type' => 'write',
                    'description' => 'Actualiza el stock de una variante de producto.',
                    'parameters' => [
                        'id' => ['type' => 'string', 'required' => true, 'description' => 'ID de la variante'],
                        'quantity' => ['type' => 'integer', 'required' => true, 'description' => 'Nueva cantidad'],
                    ],
                ],
                'get_orders' => [
                    'name' => 'Listar Pedidos',
                    'method' => 'GET',
                    'path' => '/orders.json',
                    'operation_type' => 'read',
                    'description' => 'Obtiene una lista de pedidos.',
                    'parameters' => [
                        'status' => ['type' => 'string', 'description' => 'Estado: open, closed, cancelled'],
                        'limit' => ['type' => 'integer', 'default' => 50],
                    ],
                ],
                'get_order' => [
                    'name' => 'Consultar Pedido',
                    'method' => 'GET',
                    'path' => '/orders/{id}.json',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los detalles de un pedido específico.',
                    'parameters' => [
                        'id' => ['type' => 'string', 'required' => true, 'description' => 'ID del pedido'],
                    ],
                ],
                'get_customers' => [
                    'name' => 'Listar Clientes',
                    'method' => 'GET',
                    'path' => '/customers.json',
                    'operation_type' => 'read',
                    'description' => 'Obtiene una lista de clientes.',
                ],
            ],
        ],

        // ============================================
        // WOOCOMMERCE
        // ============================================
        'woocommerce' => [
            'name' => 'WooCommerce',
            'icon' => 'fas fa-store',
            'category' => 'ecommerce',
            'description' => 'Plugin de e-commerce para WordPress.',
            'website' => 'https://woocommerce.com',
            'auth_type' => 'woocommerce', // Consumer Key + Secret
            'base_url_template' => '{shop_url}/wp-json/wc/v3',
            'verify_path' => '/system_status',
            'verify_method' => 'GET',
            'auth_config' => [
                'consumer_key' => [
                    'label' => 'Consumer Key',
                    'placeholder' => 'ck_xxxxxxxxxxxxx',
                    'required' => true,
                ],
                'consumer_secret' => [
                    'label' => 'Consumer Secret',
                    'placeholder' => 'cs_xxxxxxxxxxxxx',
                    'required' => true,
                ],
                'shop_url' => [
                    'label' => 'URL de tu tienda WooCommerce',
                    'placeholder' => 'https://mi-tienda.com',
                    'required' => true,
                ],
            ],
            'available_endpoints' => [
                'get_products' => [
                    'name' => 'Listar Productos',
                    'method' => 'GET',
                    'path' => '/products',
                    'operation_type' => 'read',
                    'description' => 'Obtiene una lista de productos.',
                    'parameters' => [
                        'per_page' => ['type' => 'integer', 'default' => 10],
                        'page' => ['type' => 'integer', 'default' => 1],
                    ],
                ],
                'get_product' => [
                    'name' => 'Consultar Producto',
                    'method' => 'GET',
                    'path' => '/products/{id}',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los detalles de un producto.',
                    'parameters' => [
                        'id' => ['type' => 'integer', 'required' => true, 'description' => 'ID del producto'],
                    ],
                    'response_mapping' => [
                        'stock' => 'stock_quantity',
                        'price' => 'regular_price',
                        'name' => 'name',
                        'sku' => 'sku',
                    ],
                ],
                'update_product' => [
                    'name' => 'Actualizar Producto',
                    'method' => 'PUT',
                    'path' => '/products/{id}',
                    'operation_type' => 'write',
                    'description' => 'Actualiza un producto.',
                    'parameters' => [
                        'id' => ['type' => 'integer', 'required' => true],
                        'stock_quantity' => ['type' => 'integer', 'description' => 'Nueva cantidad de stock'],
                        'regular_price' => ['type' => 'string', 'description' => 'Precio regular'],
                    ],
                ],
                'get_orders' => [
                    'name' => 'Listar Pedidos',
                    'method' => 'GET',
                    'path' => '/orders',
                    'operation_type' => 'read',
                    'description' => 'Obtiene una lista de pedidos.',
                ],
            ],
        ],

        // ============================================
        // MERCADOLIBRE
        // ============================================
        'mercadolibre' => [
            'name' => 'MercadoLibre',
            'icon' => 'fas fa-hand-holding-dollar',
            'category' => 'ecommerce',
            'description' => 'Marketplace líder en América Latina.',
            'website' => 'https://mercadolibre.com',
            'auth_type' => 'bearer_token',
            'base_url_template' => 'https://api.mercadolibre.com',
            'verify_path' => '/users/me',
            'verify_method' => 'GET',
            'auth_config' => [
                'access_token' => [
                    'label' => 'Access Token',
                    'placeholder' => 'APP_USR-xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx',
                    'required' => true,
                ],
            ],
            'available_endpoints' => [
                'get_item' => [
                    'name' => 'Consultar Publicación',
                    'method' => 'GET',
                    'path' => '/items/{id}',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los detalles de una publicación.',
                    'parameters' => [
                        'id' => ['type' => 'string', 'required' => true, 'description' => 'ID de la publicación (MLA...)'],
                    ],
                    'response_mapping' => [
                        'stock' => 'available_quantity',
                        'price' => 'price',
                        'name' => 'title',
                        'sku' => 'seller_custom_field',
                    ],
                ],
                'get_user_items' => [
                    'name' => 'Mis Publicaciones',
                    'method' => 'GET',
                    'path' => '/users/{user_id}/items/search',
                    'operation_type' => 'read',
                    'description' => 'Lista las publicaciones de un vendedor.',
                    'parameters' => [
                        'user_id' => ['type' => 'string', 'required' => true],
                        'status' => ['type' => 'string', 'description' => 'active, paused, closed'],
                    ],
                ],
                'get_orders' => [
                    'name' => 'Mis Pedidos',
                    'method' => 'GET',
                    'path' => '/orders/search',
                    'operation_type' => 'read',
                    'description' => 'Lista los pedidos recientes.',
                    'parameters' => [
                        'seller' => ['type' => 'string', 'required' => true],
                        'limit' => ['type' => 'integer', 'default' => 50],
                    ],
                ],
            ],
        ],

        // ============================================
        // TIENDANUBE
        // ============================================
        'tiendanube' => [
            'name' => 'TiendaNube',
            'icon' => 'fas fa-shopping-cart',
            'category' => 'ecommerce',
            'description' => 'Plataforma de e-commerce líder en Latinoamérica.',
            'website' => 'https://tiendanube.com',
            'auth_type' => 'bearer_token',
            'base_url_template' => 'https://api.tiendanube.com/v1',
            'verify_path' => '/user',
            'verify_method' => 'GET',
            'auth_config' => [
                'access_token' => [
                    'label' => 'Access Token',
                    'placeholder' => 'Tu access token de TiendaNube',
                    'required' => true,
                ],
                'store_id' => [
                    'label' => 'Store ID',
                    'placeholder' => 'ID de tu tienda',
                    'required' => true,
                ],
            ],
            'available_endpoints' => [
                // Productos
                'get_products' => [
                    'name' => 'Listar Productos',
                    'method' => 'GET',
                    'path' => '/{store_id}/products',
                    'operation_type' => 'read',
                    'description' => 'Obtiene una lista de productos de la tienda.',
                    'parameters' => [
                        'limit' => ['type' => 'integer', 'default' => 50, 'description' => 'Cantidad de productos a obtener'],
                        'page' => ['type' => 'integer', 'default' => 1],
                    ],
                ],
                'get_product' => [
                    'name' => 'Consultar Producto',
                    'method' => 'GET',
                    'path' => '/{store_id}/products/{id}',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los detalles completos de un producto específico.',
                    'parameters' => [
                        'id' => ['type' => 'integer', 'required' => true, 'description' => 'ID del producto'],
                    ],
                    'response_mapping' => [
                        'stock' => 'variants.0.stock',
                        'price' => 'variants.0.price',
                        'name' => 'name_es',
                        'sku' => 'variants.0.sku',
                        'weight' => 'variants.0.weight',
                        'image' => 'images.0.src',
                    ],
                ],
                'update_product_stock' => [
                    'name' => 'Actualizar Stock',
                    'method' => 'PUT',
                    'path' => '/{store_id}/products/{id}/variants/{variant_id}',
                    'operation_type' => 'write',
                    'description' => 'Actualiza el stock de una variante de producto.',
                    'parameters' => [
                        'id' => ['type' => 'integer', 'required' => true],
                        'variant_id' => ['type' => 'integer', 'required' => true],
                        'stock' => ['type' => 'integer', 'required' => true, 'description' => 'Nueva cantidad de stock'],
                    ],
                ],
                // Pedidos
                'get_orders' => [
                    'name' => 'Consultar Pedidos',
                    'method' => 'GET',
                    'path' => '/{store_id}/orders',
                    'operation_type' => 'read',
                    'description' => 'Obtiene la lista de pedidos de la tienda.',
                    'parameters' => [
                        'limit' => ['type' => 'integer', 'default' => 50],
                        'page' => ['type' => 'integer', 'default' => 1],
                        'status' => ['type' => 'string', 'description' => 'Filtrar por estado: open, closed, cancelled'],
                    ],
                ],
                'get_order' => [
                    'name' => 'Consultar Pedido',
                    'method' => 'GET',
                    'path' => '/{store_id}/orders/{id}',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los detalles de un pedido específico.',
                    'parameters' => [
                        'id' => ['type' => 'integer', 'required' => true, 'description' => 'ID del pedido'],
                    ],
                    'response_mapping' => [
                        'customer_name' => 'customer.name',
                        'customer_email' => 'customer.email',
                        'total' => 'total',
                        'status' => 'status',
                    ],
                ],
                'create_order' => [
                    'name' => 'Crear Pedido',
                    'method' => 'POST',
                    'path' => '/{store_id}/orders',
                    'operation_type' => 'write',
                    'description' => 'Crea un nuevo pedido en la tienda.',
                    'parameters' => [
                        'customer' => ['type' => 'object', 'required' => true],
                        'products' => ['type' => 'array', 'required' => true],
                    ],
                ],
                // Clientes
                'get_customers' => [
                    'name' => 'Listar Clientes',
                    'method' => 'GET',
                    'path' => '/{store_id}/customers',
                    'operation_type' => 'read',
                    'description' => 'Obtiene la lista de clientes de la tienda.',
                    'parameters' => [
                        'limit' => ['type' => 'integer', 'default' => 50],
                        'search' => ['type' => 'string', 'description' => 'Buscar por nombre o email'],
                    ],
                ],
                'get_customer' => [
                    'name' => 'Consultar Cliente',
                    'method' => 'GET',
                    'path' => '/{store_id}/customers/{id}',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los detalles de un cliente específico.',
                    'parameters' => [
                        'id' => ['type' => 'integer', 'required' => true],
                    ],
                    'response_mapping' => [
                        'name' => 'name',
                        'email' => 'email',
                        'phone' => 'phone',
                        'addresses' => 'addresses',
                    ],
                ],
                // Categorías
                'get_categories' => [
                    'name' => 'Listar Categorías',
                    'method' => 'GET',
                    'path' => '/{store_id}/categories',
                    'operation_type' => 'read',
                    'description' => 'Obtiene las categorías de productos.',
                ],
                // Cupones
                'get_coupons' => [
                    'name' => 'Listar Cupones',
                    'method' => 'GET',
                    'path' => '/{store_id}/coupons',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los cupones de descuento disponibles.',
                ],
            ],
        ],

        // ============================================
        // MERCADO PAGO
        // ============================================
        'mercado_pago' => [
            'name' => 'Mercado Pago',
            'icon' => 'fas fa-credit-card',
            'category' => 'payment',
            'description' => 'Procesador de pagos de MercadoLibre.',
            'website' => 'https://mercadopago.com',
            'auth_type' => 'bearer_token',
            'base_url_template' => 'https://api.mercadopago.com',
            'verify_path' => '/users/me',
            'verify_method' => 'GET',
            'auth_config' => [
                'access_token' => [
                    'label' => 'Access Token',
                    'placeholder' => 'APP_USR-xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx',
                    'required' => true,
                ],
            ],
            'available_endpoints' => [
                'get_payment' => [
                    'name' => 'Consultar Pago',
                    'method' => 'GET',
                    'path' => '/v1/payments/{id}',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los detalles de un pago.',
                    'parameters' => [
                        'id' => ['type' => 'string', 'required' => true],
                    ],
                    'response_mapping' => [
                        'amount' => 'transaction_amount',
                        'status' => 'status',
                        'payment_method' => 'payment_method_id',
                    ],
                ],
                'search_payments' => [
                    'name' => 'Buscar Pagos',
                    'method' => 'GET',
                    'path' => '/v1/payments/search',
                    'operation_type' => 'read',
                    'description' => 'Busca pagos por filtros.',
                    'parameters' => [
                        'external_reference' => ['type' => 'string', 'description' => 'Referencia externa'],
                        'limit' => ['type' => 'integer', 'default' => 30],
                    ],
                ],
            ],
        ],

        // ============================================
        // STRIPE
        // ============================================
        'stripe' => [
            'name' => 'Stripe',
            'icon' => 'fab fa-stripe-s',
            'category' => 'payment',
            'description' => 'Procesador de pagos global.',
            'website' => 'https://stripe.com',
            'auth_type' => 'api_key',
            'base_url_template' => 'https://api.stripe.com/v1',
            'verify_path' => '/charges',
            'verify_method' => 'GET',
            'auth_config' => [
                'api_key' => [
                    'label' => 'API Key (Secret)',
                    'placeholder' => 'sk_test_... o sk_live_...',
                    'required' => true,
                ],
            ],
            'available_endpoints' => [
                'get_charge' => [
                    'name' => 'Consultar Cobro',
                    'method' => 'GET',
                    'path' => '/charges/{id}',
                    'operation_type' => 'read',
                    'description' => 'Obtiene los detalles de un cobro.',
                    'parameters' => [
                        'id' => ['type' => 'string', 'required' => true, 'description' => 'ID del cobro (ch_...)'],
                    ],
                    'response_mapping' => [
                        'amount' => 'amount',
                        'status' => 'status',
                        'currency' => 'currency',
                    ],
                ],
                'create_payment_intent' => [
                    'name' => 'Crear Intento de Pago',
                    'method' => 'POST',
                    'path' => '/payment_intents',
                    'operation_type' => 'write',
                    'description' => 'Crea un nuevo intento de pago.',
                    'parameters' => [
                        'amount' => ['type' => 'integer', 'required' => true, 'description' => 'Monto en centavos'],
                        'currency' => ['type' => 'string', 'default' => 'usd'],
                    ],
                ],
            ],
        ],

        // ============================================
        // FACEBOOK / INSTAGRAM
        // ============================================
        'facebook' => [
            'name' => 'Facebook',
            'icon' => 'fab fa-facebook',
            'category' => 'crm',
            'description' => 'Integración con Facebook Graph API.',
            'website' => 'https://developers.facebook.com',
            'auth_type' => 'bearer_token',
            'base_url_template' => 'https://graph.facebook.com/v18.0',
            'verify_path' => '/me',
            'verify_method' => 'GET',
            'auth_config' => [
                'access_token' => [
                    'label' => 'Access Token',
                    'placeholder' => 'EAAxxxxxxxxxxxxxxxx',
                    'required' => true,
                ],
            ],
            'available_endpoints' => [
                'get_page_posts' => [
                    'name' => 'Publicaciones de Página',
                    'method' => 'GET',
                    'path' => '/{page_id}/posts',
                    'operation_type' => 'read',
                    'description' => 'Obtiene las publicaciones de una página.',
                    'parameters' => [
                        'page_id' => ['type' => 'string', 'required' => true],
                        'limit' => ['type' => 'integer', 'default' => 10],
                    ],
                ],
            ],
        ],

        // ============================================
        // GOOGLE ANALYTICS
        // ============================================
        'google_analytics' => [
            'name' => 'Google Analytics',
            'icon' => 'fas fa-chart-line',
            'category' => 'crm',
            'description' => 'Analítica web de Google.',
            'website' => 'https://analytics.google.com',
            'auth_type' => 'oauth',
            'base_url_template' => 'https://analyticsreporting.googleapis.com/v4',
            'verify_path' => '/reports:batchGet',
            'verify_method' => 'POST',
            'auth_config' => [
                'access_token' => [
                    'label' => 'OAuth Access Token',
                    'placeholder' => 'ya29.a0AfH6...',
                    'required' => true,
                ],
                'view_id' => [
                    'label' => 'View ID',
                    'placeholder' => '123456789',
                    'required' => true,
                ],
            ],
            'available_endpoints' => [
                'get_report' => [
                    'name' => 'Obtener Reporte',
                    'method' => 'POST',
                    'path' => '/reports:batchGet',
                    'operation_type' => 'read',
                    'description' => 'Obtiene un reporte de Analytics.',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    |
    | Categorías de integraciones.
    |
    */
    'categories' => [
        'ecommerce' => [
            'name' => 'E-commerce',
            'icon' => 'fas fa-shopping-cart',
            'description' => 'Integraciones con plataformas de ventas online.',
            'color' => '#6f42c1',
        ],
        'crm' => [
            'name' => 'CRM y Marketing',
            'icon' => 'fas fa-users',
            'description' => 'Gestión de relaciones con clientes y marketing.',
            'color' => '#0d6efd',
        ],
        'payment' => [
            'name' => 'Pagos',
            'icon' => 'fas fa-credit-card',
            'description' => 'Procesadores de pago y pasarelas.',
            'color' => '#198754',
        ],
        'logistics' => [
            'name' => 'Logística',
            'icon' => 'fas fa-truck',
            'description' => 'Envíos, tracking y mensajería.',
            'color' => '#fd7e14',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Settings
    |--------------------------------------------------------------------------
    */
    'defaults' => [
        'cache_ttl' => 300, // 5 minutos para operaciones de lectura
        'timeout' => 30, // Timeout en segundos para requests
        'retry_attempts' => 3, // Cantidad de reintentos
    ],
];
