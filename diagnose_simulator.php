<?php

/**
 * SCRIPT DE DIAGNÓSTICO PARA EL SIMULADOR
 *
 * Este script prueba diferentes formas de crear WhatsAppMessageLog
 * para identificar cuál es el problema.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== DIAGNÓSTICO DEL SIMULADOR ===\n\n";

// 1. Verificar las columnas del fillable del modelo
echo "1. Verificando fillable del modelo WhatsAppMessageLog:\n";
echo "   Fillable: " . implode(', ', (new \App\Models\WhatsAppMessageLog())->getFillable()) . "\n\n";

// 2. Intentar crear un mensaje con 'message' (lo que usa el simulador)
echo "2. Intentando crear registro con 'message' (lo que usa SimulatorController):\n";
try {
    $test1 = \App\Models\WhatsAppMessageLog::create([
        'vendors__id' => 1,
        'contacts__id' => 1,
        'message' => 'TEST con columna "message"',
        'status' => 'test',
        'messaged_at' => now(),
        'is_incoming_message' => 1,
        'wamid' => 'test-wamid-1',
    ]);
    echo "   ✅ Creado ID: {$test1->id}\n";
    echo "   Valor de message: " . ($test1->message ?? 'NULL') . "\n";
    echo "   Valor de message_content: " . ($test1->message_content ?? 'NULL') . "\n";
    $test1->delete();
} catch (\Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}
echo "\n";

// 3. Intentar crear un mensaje con 'message_content' (lo que está en fillable)
echo "3. Intentando crear registro con 'message_content' (lo que está en fillable):\n";
try {
    $test2 = \App\Models\WhatsAppMessageLog::create([
        'vendors__id' => 1,
        'contacts__id' => 1,
        'message_content' => 'TEST con columna "message_content"',
        'status' => 'test',
        'messaged_at' => now(),
        'is_incoming_message' => 1,
        'wamid' => 'test-wamid-2',
    ]);
    echo "   ✅ Creado ID: {$test2->id}\n";
    echo "   Valor de message: " . ($test2->message ?? 'NULL') . "\n";
    echo "   Valor de message_content: " . ($test2->message_content ?? 'NULL') . "\n";
    $test2->delete();
} catch (\Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}
echo "\n";

// 4. Intentar crear un mensaje con 'wa_message_id' (lo que está en fillable)
echo "4. Intentando crear registro con 'wa_message_id' (lo que está en fillable):\n";
try {
    $test3 = \App\Models\WhatsAppMessageLog::create([
        'vendors__id' => 1,
        'contacts__id' => 1,
        'message_content' => 'TEST con wa_message_id',
        'status' => 'test',
        'messaged_at' => now(),
        'is_incoming_message' => 1,
        'wa_message_id' => 'test-wa-message-id-3',
    ]);
    echo "   ✅ Creado ID: {$test3->id}\n";
    echo "   Valor de wamid: " . ($test3->wamid ?? 'NULL') . "\n";
    echo "   Valor de wa_message_id: " . ($test3->wa_message_id ?? 'NULL') . "\n";
    $test3->delete();
} catch (\Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}
echo "\n";

// 5. Verificar la estructura real de la tabla
echo "5. Verificando columnas reales de la tabla (vía DB):\n";
try {
    $columns = \DB::select("SHOW COLUMNS FROM whatsapp_message_logs");
    echo "   Columnas encontradas:\n";
    foreach ($columns as $column) {
        echo "   - {$column->Field} ({$column->Type})\n";
    }
} catch (\Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}
echo "\n";

// 6. Verificar registros existentes
echo "6. Verificando registros existentes en whatsapp_message_logs:\n";
$count = \DB::table('whatsapp_message_logs')->count();
echo "   Total de registros: {$count}\n";

$recent = \DB::table('whatsapp_message_logs')->latest('_id')->limit(3)->get();
if ($recent->isNotEmpty()) {
    echo "   Registros más recientes:\n";
    foreach ($recent as $msg) {
        echo "   - _id {$msg->_id}: ";
        echo "message=" . ($msg->message ?? 'NULL') . ", ";
        echo "wamid=" . ($msg->wamid ?? 'NULL') . "\n";
    }
} else {
    echo "   (No hay registros)\n";
}
echo "\n";

// 7. Intentar crear con la columna correcta 'message' y un contact_id válido
echo "7. Verificando contact_id válido:\n";
$contact = \DB::table('contacts')->where('vendors__id', 1)->first();
if ($contact) {
    echo "   Contact válido encontrado: _id={$contact->_id}, wa_id={$contact->wa_id}\n";
} else {
    echo "   No se encontró contact válido para vendor_id=1\n";
}
echo "\n";

echo "=== FIN DEL DIAGNÓSTICO ===\n";
