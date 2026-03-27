# 🚀 Guía de Uso - WhatsApp Web Bridge con AI Agent

## 📋 Resumen del Flujo

```
Tu Celular
    ↓ (Mensaje)
WhatsApp Web Bridge (Node.js + whatsapp-web.js)
    ↓ [Meta Webhook Format + Headers X-WebBridge-*]
Laravel: /webhooks/whatsapp
    ↓ [Detecta vendor por IDs]
BD: whatsapp_webhooks
    ↓ [Cron Job procesa]
AI Agent (ProcessWithAiAgentJob)
    ↓ [Detecta is_real_whatsapp]
WhatsApp Web Bridge: /webhook-response
    ↓ [Respuesta JSON]
Tu Celular
```

## ✅ Configuración Completada

### 1. Laravel
- ✅ Ruta `/webhooks/whatsapp` configurada (sin auth)
- ✅ Vendor 1 "Farmacia la Ciudad" con IDs de WhatsApp
- ✅ AI Agent "Asistente Farmacia" activo
- ✅ Procesa webhooks de whatsapp-web.js

### 2. WhatsApp Web Bridge (Node.js)
- ✅ Escucha mensajes de WhatsApp real
- ✅ Envia webhooks a Laravel
- ✅ Recibe respuestas en `/webhook-response`
- ✅ Envia respuestas al celular

## 🔄 Reiniciar Servidor Node.js

### Paso 1: Detener el servidor actual
```
Ctrl + C
```

### Paso 2: Iniciar servidor
```bash
cd whatasapWeb
npm start
```

### Verificar que esté corriendo

Deberías ver:
```
========================================
🌐 Servidor de webhooks corriendo en puerto 3000
   Endpoint: http://localhost:3000/webhook-response
   Health: http://localhost:3000/health
========================================

Cliente WhatsApp listo!
Conectado como: [Tu nombre]
Número: [Tu número]
Webhook URL: http://127.0.0.1:8000/webhooks/whatsapp
Phone Number ID: 123456789
Business Account ID: 987654321
========================================
```

## 📱 Probar el Flujo Completo

### 1. Enviar un mensaje desde tu celular
Envía cualquier mensaje al número de WhatsApp que escaneaste el QR.

### 2. Verificar en logs del servidor Node.js
Deberías ver:
```
========================================
📩 Mensaje recibido de: 549351XXXXXX@c.us
Tipo: chat
Contenido: hola

📤 Enviando al webhook de Laravel...
URL: http://127.0.0.1:8000/webhooks/whatsapp
Phone Number ID: 123456789
Business Account ID: 987654321
✅ Webhook response status: 200
Body: Webhook received
========================================
```

### 3. Verificar en logs de Laravel
```bash
tail -f storage/logs/laravel.log | grep -E "WhatsApp|webhook|AI Agent"
```

Deberías ver:
```
[INFO] WhatsApp Webhook received
[INFO] Vendor found: Farmacia la Ciudad
[INFO] ProcessWithAiAgentJob: Processing message
[INFO] ProcessWithAiAgentJob: Message processed successfully
[INFO] ProcessWithAiAgentJob: 📱 Real WhatsApp Mode: WebBridge enabled
```

### 4. Verificar respuesta en servidor Node.js
Deberías ver:
```
========================================
📤 Respuesta recibida de Laravel
Para: 549351XXXXXX@c.us
Texto: 💊 ¡Hola! Soy el asistente de Farmacia la Ciudad...
========================================
```

### 5. Verificar en tu celular
Deberías recibir la respuesta del AI Agent.

## 🔍 Troubleshooting

### El webhook devuelve error 419 (Token Expirado)
**Problema**: La ruta tiene middleware de CSRF o Auth
**Solución**: Verifica que la ruta `/webhooks/whatsapp` tenga `->withoutMiddleware([\App\Http\Middleware\Authenticate::class])`

### Mensajes se quedan pendientes
**Problema**: El cron job no se está ejecutando
**Solución**:
```bash
# Ejecutar manualmente
php artisan whatsapp:webhooks:process

# Verificar cantidad de webhooks pendientes
php artisan tinker --execute="echo 'Pending: ' . \App\Models\WhatsAppWebhook::where('status', 'pending')->count();"
```

### No recibe respuesta en el celular
**Problema**: El servidor Node.js no está corriendo o el puerto está bloqueado
**Solución**:
1. Verifica que el servidor Node esté corriendo
2. Accede a http://localhost:3000/health
3. Verifica que el puerto 3000 no esté en uso por otra app

### Vendor no encontrado
**Problema**: Los IDs de WhatsApp no coinciden con los settings del vendor
**Solución**:
```bash
php artisan tinker --execute="
echo json_encode([
  'phone_number_id' => \App\Models\VendorSettings::where('name', 'current_phone_number_id')->where('vendors__id', 1)->value('value'),
  'business_account_id' => \App\Models\VendorSettings::where('name', 'whatsapp_business_account_id')->where('vendors__id', 1)->value('value'),
], JSON_PRETTY_PRINT);
"
```

Deben coincidir con lo configurado en `whatasapWeb/.env`:
```env
PHONE_NUMBER_ID=123456789
BUSINESS_ACCOUNT_ID=987654321
```

## 📊 Verificar Estado del Sistema

### 1. Servidor Node.js
```bash
curl http://localhost:3000/health
```

Debería devolver:
```json
{
  "status": "ok",
  "whatsapp_status": "connected",
  "phone_number": "XXXXXXXXXXX"
}
```

### 2. Laravel Webhook
```bash
curl -X POST http://127.0.0.1:8000/webhooks/whatsapp \
  -H "Content-Type: application/json" \
  -H "X-WebBridge-Mode: true" \
  -H "X-WebBridge-Response-URL: http://127.0.0.1:3000/webhook-response" \
  -d '{"object":"whatsapp_business_account","entry":[{"id":"987654321","changes":[{"value":{"messaging_product":"whatsapp","metadata":{"display_phone_number":"test","phone_number_id":"123456789"},"contacts":[{"profile":{"name":"Test"},"wa_id":"5493510000000"}],"messages":[{"from":"5493510000000","id":"test","timestamp":"1234567890","type":"text","text":{"body":"test"}}]},"field":"messages"}]}]}'
```

### 3. Webhooks pendientes
```bash
php artisan tinker --execute="
echo 'Total webhooks: ' . \App\Models\WhatsAppWebhook::count() . PHP_EOL;
echo 'Pending: ' . \App\Models\WhatsAppWebhook::where('status', 'pending')->count() . PHP_EOL;
echo 'Processed (last hour): ' . \App\Models\WhatsAppWebhook::where('status', 'processed')->where('updated_at', '>', now()->subHour())->count() . PHP_EOL;
"
```

## 🎯 Arquitectura Detallada

### Componentes

| Componente | Tecnología | Función |
|------------|------------|----------|
| **WhatsApp Client** | whatsapp-web.js | Recibe mensajes de tu celular real |
| **Web Server** | Express (Node.js) | Recibe respuestas de Laravel |
| **Webhook Sender** | Axios | Envía webhooks a Laravel |
| **AI Agent** | Laravel Job | Procesa mensajes con GPT-4 |
| **Webhook Receiver** | Laravel Route | Recibe webhooks de Meta/WebBridge |
| **Queue Processor** | Laravel Queue | Procesa webhooks pendientes |

### Headers Especiales

| Header | Origen | Destino | Propósito |
|--------|---------|---------|-----------|
| `X-WebBridge-Mode` | whatsapp-web.js | Laravel | Indica que viene de WhatsApp real |
| `X-WebBridge-Response-URL` | whatsapp-web.js | Laravel | URL donde enviar la respuesta |
| `X-Simulator-Session-Id` | Simulador | Laravel | ID de sesión del simulador |
| `X-Hub-Signature-256` | Meta | Laravel | Firma del webhook (opcional) |

## 📝 Archivos Configurados

| Archivo | Propósito |
|---------|-----------|
| `whatasapWeb/main.js` | Servidor principal + endpoint de respuesta |
| `whatasapWeb/.env` | Configuración de IDs y URLs |
| `whatasapWeb/package.json` | Dependencias (express, whatsapp-web.js, axios) |
| `routes/web.php` | Ruta `/webhooks/whatsapp` sin auth |
| `app/Jobs/ProcessWithAiAgentJob.php` | Procesa con AI Agent y envía a WebBridge |
| `app/Console/Commands/ProcessWhatsAppWebhooks.php` | Procesa webhooks pendientes |

## 🎉 ¡Listo para usar!

1. **Reinicia el servidor Node.js**: `cd whatasapWeb && npm start`
2. **Envía un mensaje desde tu celular**
3. **Recibe respuesta del AI Agent**

El flujo completo está funcionando:
- Mensaje real de WhatsApp → Laravel → AI Agent → WhatsApp real ✅
