<?php
/**
 * Mock API para testing de integraciones de AI Agent
 * Simula una API de una Distribuidora de Alimentos y Artículos de Limpieza
 *
 * Uso:
 * GET  /mock-api.php?endpoint=products           - Listar productos
 * GET  /mock-api.php?endpoint=products&id=1      - Obtener producto
 * POST /mock-api.php?endpoint=orders             - Crear pedido
 * GET  /mock-api.php?endpoint=customers          - Listar clientes
 * GET  /mock-api.php?endpoint=stock&id=1         - Consultar stock
 * GET  /mock-api.php?endpoint=categories         - Listar categorías
 * POST /mock-api.php?endpoint=quotes             - Crear cotización
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

// Credenciales válidas para testing
$VALID_API_KEYS = ['dist_mock_123456', 'test_token_abc789', 'demo_key_xyz000'];

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ============================================
// VALIDACIÓN DE AUTENTICACIÓN
// ============================================
function validateAuth(): bool {
    // Opción 1: API Key en header X-API-Key (buscar en múltiples lugares)
    $headers = getallheaders();

    // Buscar en getallheaders() con diferentes variantes de mayúsculas/minúsculas
    $apiKey = $headers['X-API-Key'] ?? $headers['X-Api-Key'] ?? $headers['x-api-key']
              ?? $headers['X_Api_Key'] ?? $headers['X_API_KEY'] ?? null;

    // Si no está en getallheaders(), buscar directamente en $_SERVER
    if (!$apiKey) {
        $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_SERVER['HTTP_X_API_KEY']
                  ?? $_SERVER['HTTP_X-API-KEY'] ?? null;
    }

    if ($apiKey) {
        global $VALID_API_KEYS;
        return in_array($apiKey, $VALID_API_KEYS);
    }

    // Opción 2: Bearer Token en header Authorization
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
    if ($authHeader) {
        $token = str_replace('Bearer ', '', $authHeader);
        global $VALID_API_KEYS;
        return in_array($token, $VALID_API_KEYS);
    }

    // Opción 3: API Key como parámetro URL (para testing fácil)
    if (isset($_GET['api_key'])) {
        global $VALID_API_KEYS;
        return in_array($_GET['api_key'], $VALID_API_KEYS);
    }

    return false;
}

// Validar autenticación (excepto para endpoint de health)
$endpoint = $_GET['endpoint'] ?? null;
if ($endpoint !== 'health' && !validateAuth()) {
    http_response_code(401);
    echo json_encode([
        'error' => 'Unauthorized',
        'message' => 'API Key o token de autenticación inválido',
        'hint' => 'Envía X-API-Key: dist_mock_123456 o Authorization: Bearer dist_mock_123456',
        'valid_keys' => ['dist_mock_123456', 'test_token_abc789', 'demo_key_xyz000'],
    ], JSON_PRETTY_PRINT);
    exit;
}

// Parsear método y parámetros
$method = $_SERVER['REQUEST_METHOD'];
$endpoint = $_GET['endpoint'] ?? null;
$id = $_GET['id'] ?? null;
$search = $_GET['search'] ?? null;
$category = $_GET['category'] ?? null;
$body = json_decode(file_get_contents('php://input'), true);

// Datos mock de productos para distribuidora
$products = [
    // ALIMENTOS
    [
        'id' => 1,
        'sku' => 'ALI-001',
        'name' => 'Arroz Gallo Oro 1kg',
        'description' => 'Arroz premium laminado 1kg',
        'price' => 1250.00,
        'cost' => 950.00,
        'stock' => 450,
        'min_stock' => 50,
        'category' => 'alimentos',
        'subcategory' => 'secos',
        'brand' => 'Gallo Oro',
        'unit' => 'unidad',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 2,
        'sku' => 'ALI-002',
        'name' => 'Fideos Matarazzo 500g',
        'description' => 'Fideos tiras 500g',
        'price' => 890.00,
        'cost' => 650.00,
        'stock' => 320,
        'min_stock' => 40,
        'category' => 'alimentos',
        'subcategory' => 'secos',
        'brand' => 'Matarazzo',
        'unit' => 'unidad',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 3,
        'sku' => 'ALI-003',
        'name' => 'Aceite Natura 1.5L',
        'description' => 'Aceite girasol 1.5 litros',
        'price' => 2100.00,
        'cost' => 1650.00,
        'stock' => 180,
        'min_stock' => 25,
        'category' => 'alimentos',
        'subcategory' => 'aceites',
        'brand' => 'Natura',
        'unit' => 'botella',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 4,
        'sku' => 'ALI-004',
        'name' => 'Azúcar Ledesma 1kg',
        'description' => 'Azúcar blanca refinada 1kg',
        'price' => 980.00,
        'cost' => 720.00,
        'stock' => 520,
        'min_stock' => 60,
        'category' => 'alimentos',
        'subcategory' => 'secos',
        'brand' => 'Ledesma',
        'unit' => 'paquete',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 5,
        'sku' => 'ALI-005',
        'name' => 'Leche La Serenísima 1L',
        'description' => 'Leche entera larga vida 1 litro',
        'price' => 1450.00,
        'cost' => 1100.00,
        'stock' => 280,
        'min_stock' => 80,
        'category' => 'alimentos',
        'subcategory' => 'lacteos',
        'brand' => 'La Serenísima',
        'unit' => 'carton',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 6,
        'sku' => 'ALI-006',
        'name' => 'Yerba Mate Playadito 1kg',
        'description' => 'Yerba mate con palo 1kg',
        'price' => 3200.00,
        'cost' => 2400.00,
        'stock' => 150,
        'min_stock' => 30,
        'category' => 'alimentos',
        'subcategory' => 'bebidas',
        'brand' => 'Playadito',
        'unit' => 'paquete',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 7,
        'sku' => 'ALI-007',
        'name' => 'Dulce de La Serenísima 400g',
        'description' => 'Dulce de leche clásico 400g',
        'price' => 1800.00,
        'cost' => 1350.00,
        'stock' => 95,
        'min_stock' => 20,
        'category' => 'alimentos',
        'subcategory' => 'lacteos',
        'brand' => 'La Serenísima',
        'unit' => 'frasco',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 8,
        'sku' => 'ALI-008',
        'name' => 'Harina 000 Pureza 1kg',
        'description' => 'Harina de trigo refinada 1kg',
        'price' => 750.00,
        'cost' => 550.00,
        'stock' => 340,
        'min_stock' => 40,
        'category' => 'alimentos',
        'subcategory' => 'secos',
        'brand' => 'Pureza',
        'unit' => 'paquete',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 9,
        'sku' => 'ALI-009',
        'name' => 'Tomate Perita Coto 400g',
        'description' => 'Tomate perita triturado 400g',
        'price' => 920.00,
        'cost' => 680.00,
        'stock' => 220,
        'min_stock' => 30,
        'category' => 'alimentos',
        'subcategory' => 'conservas',
        'brand' => 'Coto',
        'unit' => 'lata',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 10,
        'sku' => 'ALI-010',
        'name' => 'Café Nescafé 170g',
        'description' => 'Café soluble clase 170g',
        'price' => 4500.00,
        'cost' => 3400.00,
        'stock' => 85,
        'min_stock' => 15,
        'category' => 'alimentos',
        'subcategory' => 'bebidas',
        'brand' => 'Nescafé',
        'unit' => 'frasco',
        'active' => true,
        'iva' => 21,
    ],

    // LIMPIEZA
    [
        'id' => 101,
        'sku' => 'LIM-001',
        'name' => 'Lavandina Ayudín 1L',
        'description' => 'Lavandina concentrada 1 litro',
        'price' => 980.00,
        'cost' => 700.00,
        'stock' => 380,
        'min_stock' => 50,
        'category' => 'limpieza',
        'subcategory' => 'lavanderia',
        'brand' => 'Ayudín',
        'unit' => 'botella',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 102,
        'sku' => 'LIM-002',
        'name' => 'Detergente Magistral 750ml',
        'description' => 'Detergente en gel para ropa 750ml',
        'price' => 1450.00,
        'cost' => 1050.00,
        'stock' => 260,
        'min_stock' => 40,
        'category' => 'limpieza',
        'subcategory' => 'lavanderia',
        'brand' => 'Magistral',
        'unit' => 'botella',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 103,
        'sku' => 'LIM-003',
        'name' => 'Desinfectante Lysoform 500ml',
        'description' => 'Desinfectante de ambientes 500ml',
        'price' => 1200.00,
        'cost' => 850.00,
        'stock' => 190,
        'min_stock' => 25,
        'category' => 'limpieza',
        'subcategory' => 'ambientadores',
        'brand' => 'Lysoform',
        'unit' => 'spray',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 104,
        'sku' => 'LIM-004',
        'name' => 'Jabón en Polvo Skip 1kg',
        'description' => 'Jabón en polvo para lavarropas 1kg',
        'price' => 1800.00,
        'cost' => 1350.00,
        'stock' => 210,
        'min_stock' => 30,
        'category' => 'limpieza',
        'subcategory' => 'lavanderia',
        'brand' => 'Skip',
        'unit' => 'paquete',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 105,
        'sku' => 'LIM-005',
        'name' => 'Esponja Scotch-Brite 3u',
        'description' => 'Pack esponjas multiuso 3 unidades',
        'price' => 1100.00,
        'cost' => 800.00,
        'stock' => 430,
        'min_stock' => 50,
        'category' => 'limpieza',
        'subcategory' => 'utensilios',
        'brand' => 'Scotch-Brite',
        'unit' => 'pack',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 106,
        'sku' => 'LIM-006',
        'name' => 'Limpiapisos Cif 1L',
        'description' => 'Limpiapisos líquido 1 litro',
        'price' => 1650.00,
        'cost' => 1200.00,
        'stock' => 175,
        'min_stock' => 25,
        'category' => 'limpieza',
        'subcategory' => 'pisos',
        'brand' => 'Cif',
        'unit' => 'botella',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 107,
        'sku' => 'LIM-007',
        'name' => 'Papel Higiénico Elite 4x100',
        'description' => 'Papel higiénico 4 rollos x 100 hojas',
        'price' => 850.00,
        'cost' => 600.00,
        'stock' => 520,
        'min_stock' => 60,
        'category' => 'limpieza',
        'subcategory' => 'papel',
        'brand' => 'Elite',
        'unit' => 'paquete',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 108,
        'sku' => 'LIM-008',
        'name' => 'Servilletas Nova 100u',
        'description' => 'Servilletas de mesa 100 unidades',
        'price' => 720.00,
        'cost' => 520.00,
        'stock' => 380,
        'min_stock' => 40,
        'category' => 'limpieza',
        'subcategory' => 'papel',
        'brand' => 'Nova',
        'unit' => 'paquete',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 109,
        'sku' => 'LIM-009',
        'name' => 'Lavaplatos Ayudín 750ml',
        'description' => 'Detergente para platos 750ml',
        'price' => 1050.00,
        'cost' => 750.00,
        'stock' => 290,
        'min_stock' => 35,
        'category' => 'limpieza',
        'subcategory' => 'cocina',
        'brand' => 'Ayudín',
        'unit' => 'botella',
        'active' => true,
        'iva' => 21,
    ],
    [
        'id' => 110,
        'sku' => 'LIM-010',
        'name' => 'Bolsas de Basura 30x50 10u',
        'description' => 'Bolsas de consorcio 10 unidades',
        'price' => 1300.00,
        'cost' => 950.00,
        'stock' => 410,
        'min_stock' => 50,
        'category' => 'limpieza',
        'subcategory' => 'descartables',
        'brand' => 'Eco',
        'unit' => 'pack',
        'active' => true,
        'iva' => 21,
    ],
];

// Clientes (kioscos, supermercados, etc.)
$customers = [
    [
        'id' => 1,
        'code' => 'CLI-001',
        'name' => 'Kiosco El Pacífico',
        'business_name' => 'García Juan Pérez',
        'email' => 'kioscopacifico@email.com',
        'phone' => '+5491145678901',
        'address' => 'Av. San Juan 1234, CABA',
        'city' => 'Capital Federal',
        'province' => 'Buenos Aires',
        'cuit' => '20-12345678-9',
        'customer_type' => 'kiosco',
        'status' => 'active',
        'credit_limit' => 150000.00,
        'current_balance' => 45000.00,
        'total_purchases' => 28,
        'created_at' => '2025-03-15T10:00:00Z',
    ],
    [
        'id' => 2,
        'code' => 'CLI-002',
        'name' => 'Supermercado Del Valle',
        'business_name' => 'Comercial Del Valle SA',
        'email' => 'compras@delvalle.com.ar',
        'phone' => '+5491145678902',
        'address' => 'Calle Belgrano 456, Lomas de Zamora',
        'city' => 'Lomas de Zamora',
        'province' => 'Buenos Aires',
        'cuit' => '30-23456789-0',
        'customer_type' => 'supermercado',
        'status' => 'active',
        'credit_limit' => 500000.00,
        'current_balance' => 120000.00,
        'total_purchases' => 56,
        'created_at' => '2025-02-10T14:30:00Z',
    ],
    [
        'id' => 3,
        'code' => 'CLI-003',
        'name' => 'Almacén de la Esquina',
        'business_name' => 'Rodríguez María Elena',
        'email' => 'almacen@email.com',
        'phone' => '+5491145678903',
        'address' => 'Av. Mitre 789, Lanús',
        'city' => 'Lanús',
        'province' => 'Buenos Aires',
        'cuit' => '20-34567890-1',
        'customer_type' => 'almacen',
        'status' => 'active',
        'credit_limit' => 80000.00,
        'current_balance' => 15000.00,
        'total_purchases' => 19,
        'created_at' => '2025-04-20T09:15:00Z',
    ],
    [
        'id' => 4,
        'code' => 'CLI-004',
        'name' => 'Distribuidora López',
        'business_name' => 'López Hnos. SA',
        'email' => 'contacto@lopezsa.com',
        'phone' => '+5491145678904',
        'address' => 'Ruta 8 Km 25, Pilar',
        'city' => 'Pilar',
        'province' => 'Buenos Aires',
        'cuit' => '30-45678901-2',
        'customer_type' => 'distribuidora',
        'status' => 'active',
        'credit_limit' => 300000.00,
        'current_balance' => 85000.00,
        'total_purchases' => 34,
        'created_at' => '2025-01-25T11:00:00Z',
    ],
    [
        'id' => 5,
        'code' => 'CLI-005',
        'name' => 'Minimarket El Vecino',
        'business_name' => 'Minimarket El Vecino',
        'email' => 'ventas@elvecino.com',
        'phone' => '+5491145678905',
        'address' => 'Calle San Martín 321, Temperley',
        'city' => 'Temperley',
        'province' => 'Buenos Aires',
        'cuit' => '27-56789012-3',
        'customer_type' => 'minimarket',
        'status' => 'active',
        'credit_limit' => 100000.00,
        'current_balance' => 32000.00,
        'total_purchases' => 22,
        'created_at' => '2025-05-10T16:45:00Z',
    ],
];

// Pedidos
$orders = [
    [
        'id' => 1001,
        'order_number' => 'PED-2026-1001',
        'customer_id' => 1,
        'customer_name' => 'Kiosco El Pacífico',
        'items' => [
            ['product_id' => 1, 'product_name' => 'Arroz Gallo Oro 1kg', 'quantity' => 12, 'unit_price' => 1250.00, 'subtotal' => 15000.00],
            ['product_id' => 5, 'product_name' => 'Leche La Serenísima 1L', 'quantity' => 24, 'unit_price' => 1450.00, 'subtotal' => 34800.00],
            ['product_id' => 101, 'product_name' => 'Lavandina Ayudín 1L', 'quantity' => 6, 'unit_price' => 980.00, 'subtotal' => 5880.00],
        ],
        'subtotal' => 55680.00,
        'iva' => 11692.80,
        'total' => 67372.80,
        'status' => 'delivered',
        'payment_status' => 'paid',
        'payment_method' => 'cash',
        'delivery_date' => '2026-01-25',
        'created_at' => '2026-01-24T10:30:00Z',
        'notes' => 'Entregar en horario de mañana',
    ],
    [
        'id' => 1002,
        'order_number' => 'PED-2026-1002',
        'customer_id' => 2,
        'customer_name' => 'Supermercado Del Valle',
        'items' => [
            ['product_id' => 2, 'product_name' => 'Fideos Matarazzo 500g', 'quantity' => 50, 'unit_price' => 890.00, 'subtotal' => 44500.00],
            ['product_id' => 3, 'product_name' => 'Aceite Natura 1.5L', 'quantity' => 30, 'unit_price' => 2100.00, 'subtotal' => 63000.00],
            ['product_id' => 102, 'product_name' => 'Detergente Magistral 750ml', 'quantity' => 20, 'unit_price' => 1450.00, 'subtotal' => 29000.00],
            ['product_id' => 107, 'product_name' => 'Papel Higiénico Elite 4x100', 'quantity' => 15, 'unit_price' => 850.00, 'subtotal' => 12750.00],
        ],
        'subtotal' => 149250.00,
        'iva' => 31342.50,
        'total' => 180592.50,
        'status' => 'pending',
        'payment_status' => 'pending',
        'payment_method' => 'transfer',
        'delivery_date' => '2026-02-01',
        'created_at' => '2026-01-28T14:20:00Z',
        'notes' => null,
    ],
    [
        'id' => 1003,
        'order_number' => 'PED-2026-1003',
        'customer_id' => 3,
        'customer_name' => 'Almacén de la Esquina',
        'items' => [
            ['product_id' => 6, 'product_name' => 'Yerba Mate Playadito 1kg', 'quantity' => 10, 'unit_price' => 3200.00, 'subtotal' => 32000.00],
            ['product_id' => 4, 'product_name' => 'Azúcar Ledesma 1kg', 'quantity' => 15, 'unit_price' => 980.00, 'subtotal' => 14700.00],
        ],
        'subtotal' => 46700.00,
        'iva' => 9807.00,
        'total' => 56507.00,
        'status' => 'processing',
        'payment_status' => 'pending',
        'payment_method' => 'cash',
        'delivery_date' => '2026-01-31',
        'created_at' => '2026-01-29T09:15:00Z',
        'notes' => 'Cliente frecuente, aplicar descuento',
    ],
];

// Categorías
$categories = [
    ['id' => 'alimentos', 'name' => 'Alimentos', 'subcategories' => ['secos', 'aceites', 'lacteos', 'bebidas', 'conservas']],
    ['id' => 'limpieza', 'name' => 'Limpieza', 'subcategories' => ['lavanderia', 'ambientadores', 'pisos', 'papel', 'cocina', 'utensilios', 'descartables']],
];

// Router simple
try {
    switch ($endpoint) {
        // ============= PRODUCTOS =============
        case 'products':
            if ($method === 'GET') {
                if ($id) {
                    $product = null;
                    foreach ($products as $p) {
                        if ($p['id'] == $id) {
                            $product = $p;
                            break;
                        }
                    }
                    if ($product) {
                        jsonResponse($product);
                    } else {
                        jsonResponse(['error' => 'Producto no encontrado'], 404);
                    }
                } else {
                    // Filtrar por búsqueda
                    $filteredProducts = $products;
                    if ($search) {
                        $filteredProducts = array_filter($filteredProducts, function ($p) use ($search) {
                            return stripos($p['name'], $search) !== false ||
                                   stripos($p['sku'], $search) !== false ||
                                   stripos($p['brand'], $search) !== false;
                        });
                        $filteredProducts = array_values($filteredProducts);
                    }

                    // Filtrar por categoría
                    if ($category) {
                        $filteredProducts = array_filter($filteredProducts, function ($p) use ($category) {
                            return $p['category'] === $category;
                        });
                        $filteredProducts = array_values($filteredProducts);
                    }

                    jsonResponse([
                        'data' => $filteredProducts,
                        'total' => count($filteredProducts),
                        'page' => 1,
                        'per_page' => 20,
                    ]);
                }
            } elseif ($method === 'POST') {
                $newProduct = [
                    'id' => count($products) + 1,
                    'sku' => $body['sku'] ?? 'NEW-' . str_pad(count($products) + 1, 3, '0', STR_PAD_LEFT),
                    'name' => $body['name'] ?? 'Nuevo Producto',
                    'description' => $body['description'] ?? '',
                    'price' => $body['price'] ?? 0,
                    'cost' => $body['cost'] ?? 0,
                    'stock' => $body['stock'] ?? 0,
                    'category' => $body['category'] ?? 'alimentos',
                    'active' => true,
                ];
                jsonResponse($newProduct, 201);
            }
            break;

        // ============= CLIENTES =============
        case 'customers':
            if ($method === 'GET') {
                if ($id) {
                    $customer = null;
                    foreach ($customers as $c) {
                        if ($c['id'] == $id) {
                            $customer = $c;
                            break;
                        }
                    }
                    if ($customer) {
                        jsonResponse($customer);
                    } else {
                        jsonResponse(['error' => 'Cliente no encontrado'], 404);
                    }
                } else {
                    jsonResponse([
                        'data' => $customers,
                        'total' => count($customers),
                    ]);
                }
            }
            break;

        // ============= PEDIDOS =============
        case 'orders':
            if ($method === 'GET') {
                if ($id) {
                    $order = null;
                    foreach ($orders as $o) {
                        if ($o['id'] == $id) {
                            $order = $o;
                            break;
                        }
                    }
                    if ($order) {
                        jsonResponse($order);
                    } else {
                        jsonResponse(['error' => 'Pedido no encontrado'], 404);
                    }
                } else {
                    jsonResponse([
                        'data' => $orders,
                        'total' => count($orders),
                    ]);
                }
            } elseif ($method === 'POST') {
                $items = $body['items'] ?? [];
                $subtotal = 0;
                foreach ($items as $item) {
                    $subtotal += ($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0);
                }
                $iva = $subtotal * 0.21;

                $newOrder = [
                    'id' => 1000 + count($orders) + 1,
                    'order_number' => 'PED-2026-' . (1000 + count($orders) + 1),
                    'customer_id' => $body['customer_id'] ?? null,
                    'customer_name' => $body['customer_name'] ?? 'Cliente',
                    'items' => $items,
                    'subtotal' => $subtotal,
                    'iva' => $iva,
                    'total' => $subtotal + $iva,
                    'status' => 'pending',
                    'payment_status' => 'pending',
                    'payment_method' => $body['payment_method'] ?? 'cash',
                    'delivery_date' => $body['delivery_date'] ?? null,
                    'created_at' => date('c'),
                    'notes' => $body['notes'] ?? null,
                ];
                jsonResponse($newOrder, 201);
            }
            break;

        // ============= STOCK =============
        case 'stock':
            if ($method === 'GET') {
                if ($id) {
                    $product = null;
                    foreach ($products as $p) {
                        if ($p['id'] == $id) {
                            $product = $p;
                            break;
                        }
                    }
                    if ($product) {
                        jsonResponse([
                            'product_id' => $id,
                            'product_sku' => $product['sku'],
                            'product_name' => $product['name'],
                            'stock' => $product['stock'],
                            'min_stock' => $product['min_stock'],
                            'status' => $product['stock'] <= $product['min_stock'] ? 'low_stock' : 'ok',
                            'last_updated' => date('c'),
                        ]);
                    } else {
                        jsonResponse(['error' => 'Producto no encontrado'], 404);
                    }
                } else {
                    // Reporte de stock bajo
                    $lowStock = [];
                    foreach ($products as $p) {
                        if ($p['stock'] <= $p['min_stock']) {
                            $lowStock[] = $p;
                        }
                    }

                    jsonResponse([
                        'low_stock_products' => $lowStock,
                        'total_low_stock' => count($lowStock),
                        'generated_at' => date('c'),
                    ]);
                }
            }
            break;

        // ============= CATEGORÍAS =============
        case 'categories':
            jsonResponse([
                'data' => $categories,
                'total' => count($categories),
            ]);
            break;

        // ============= COTIZACIONES =============
        case 'quotes':
            if ($method === 'POST') {
                $items = $body['items'] ?? [];
                $subtotal = 0;
                foreach ($items as $item) {
                    $subtotal += ($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0);
                }
                $iva = $subtotal * 0.21;

                $quote = [
                    'id' => count($orders) + 1,
                    'quote_number' => 'COT-2026-' . str_pad(count($orders) + 1, 4, '0', STR_PAD_LEFT),
                    'customer_id' => $body['customer_id'] ?? null,
                    'customer_name' => $body['customer_name'] ?? 'Cliente',
                    'items' => $items,
                    'subtotal' => $subtotal,
                    'iva' => $iva,
                    'total' => $subtotal + $iva,
                    'valid_until' => date('c', strtotime('+15 days')),
                    'created_at' => date('c'),
                ];
                jsonResponse($quote, 201);
            }
            break;

        // ============= PRECIOS =============
        case 'prices':
            if ($method === 'GET' && $id) {
                $product = null;
                foreach ($products as $p) {
                    if ($p['id'] == $id) {
                        $product = $p;
                        break;
                    }
                }
                if ($product) {
                    jsonResponse([
                        'product_id' => $id,
                        'product_name' => $product['name'],
                        'sku' => $product['sku'],
                        'price' => $product['price'],
                        'cost' => $product['cost'],
                        'margin' => $product['price'] - $product['cost'],
                        'margin_percent' => round((($product['price'] - $product['cost']) / $product['price']) * 100, 2),
                        'iva' => $product['iva'],
                        'price_with_iva' => $product['price'] * (1 + $product['iva'] / 100),
                    ]);
                } else {
                    jsonResponse(['error' => 'Producto no encontrado'], 404);
                }
            }
            break;

        // ============= HEALTH CHECK =============
        case 'health':
            global $VALID_API_KEYS;
            jsonResponse([
                'status' => 'ok',
                'service' => 'Mock API - Distribuidora de Alimentos y Limpieza',
                'version' => '1.0.0',
                'company' => 'Distribuidora Mock S.A.',
                'authentication' => [
                    'required' => true,
                    'type' => 'API Key or Bearer Token',
                    'valid_keys' => $VALID_API_KEYS,
                    'methods' => [
                        'Header X-API-Key: dist_mock_123456',
                        'Header Authorization: Bearer dist_mock_123456',
                        'URL Param: ?api_key=dist_mock_123456',
                    ],
                ],
                'timestamp' => date('c'),
                'endpoints' => [
                    'GET  /mock-api.php?endpoint=products',
                    'GET  /mock-api.php?endpoint=products&id=1',
                    'GET  /mock-api.php?endpoint=products&search=arroz',
                    'GET  /mock-api.php?endpoint=products&category=alimentos',
                    'GET  /mock-api.php?endpoint=customers',
                    'GET  /mock-api.php?endpoint=customers&id=1',
                    'GET  /mock-api.php?endpoint=orders',
                    'GET  /mock-api.php?endpoint=orders&id=1',
                    'POST /mock-api.php?endpoint=orders',
                    'GET  /mock-api.php?endpoint=stock',
                    'GET  /mock-api.php?endpoint=stock&id=1',
                    'GET  /mock-api.php?endpoint=categories',
                    'GET  /mock-api.php?endpoint=prices&id=1',
                    'POST /mock-api.php?endpoint=quotes',
                    'GET  /mock-api.php?endpoint=health',
                ],
            ]);
            break;

        default:
            jsonResponse([
                'error' => 'Endpoint no encontrado',
                'hint' => 'Usa ?endpoint=health para ver todos los endpoints disponibles',
            ], 404);
    }
} catch (Exception $e) {
    jsonResponse([
        'error' => 'Error interno del servidor',
        'message' => $e->getMessage(),
    ], 500);
}

/**
 * Envía una respuesta JSON
 */
function jsonResponse($data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
