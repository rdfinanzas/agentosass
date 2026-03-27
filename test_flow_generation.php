<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$description = 'cuando un cliente te escribe, identifica el numero de telefono que te escribio, verifica si esta en la base de datos, si no esta agregale, no repitas los cliente, luego revisa si existe pedidos pendiente del cliente, si existe consultale si va a descartar el pedido anterior, o si quiere agregar esos pedido a su pedido, o si quiere rechazar y generar un nuevo. en funcion de lo que te dice el cliente, o actualiza el pedido actual, o cancela el pedido anterior y generar uno nuevo. ahi el cliente te va comenzar a consultar por productos, mira tu lista de precio y pasale, en el caso que no exista el producto, no inventes, decile que actualmente esa unidad no tenes, si existe el producto pero no coincide con la presentacion, ofrecele, ahi el cliente comenzara a hacerte los pedidos, anda registrando en tu lista de pedido en estado pendiente. cuando el cliente finaliza, le pasas los medios de pagos, y le dicis que un humano va estar coordinando el envio. que te deje la direccion donde quiere recibir el producto una vez pagado';

echo "Generando flujo con DeepSeek...\n";
echo "Descripción: " . substr($description, 0, 100) . "...\n\n";

try {
    $service = app(\App\Services\AI\FlowGeneratorService::class);
    $result = $service->generateFlow($description, ['productos', 'pedidos', 'clientes'], 'sales', 'distribuidora');
    
    echo "=== RESULTADO ===\n";
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    file_put_contents(__DIR__ . '/flow_result.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "\n\nGuardado en: flow_result.json\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
