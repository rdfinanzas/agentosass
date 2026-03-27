# 📱 Guía de Configuración - Meta WhatsApp Cloud API

## Fecha: 2025-01-18

---

## 1. Crear App en Meta Developers

### Pasos:

1. Entrá a **https://developers.facebook.com**
2. Hacé clic en **Create App**
3. Seleccioná **Business** como tipo
4. Poné un nombre a la app (ej: "WhatsJet SaaS")
5. Clic en **Create App**

---

## 2. Configurar Producto WhatsApp

### Pasos:

1. En la app recién creada, buscá **WhatsApp** en la lista de productos
2. Hacé clic en **Set up**
3. Seleccioná tu **WhatsApp Business Account (WABA)** existente o creá uno nuevo
4. Elegí un número de teléfono para asociar

---

## 3. Obtener Phone Number ID

### Ubicación:
- **WhatsApp** → **Setup** → **Phone Numbers**

### Pasos:
1. Seleccioná o añadí un número de teléfono
2. Copiá el **Phone Number ID** (formato: `123456789012345`)
3. Guardalo temporalmente

---

## 4. Crear Access Token

### Pasos:

1. En el menú de WhatsApp, andá a **API Setup**
2. Hacé clic en **Manage** junto a "System Users"
3. Si no hay usuario, creá uno nuevo:
   - Clic en **Add System User**
   - Seleccioná **Full Admin**
4. Hacé clic en **Generate Token**
5. Seleccioná los permisos:
   - `whatsapp_business_messaging`
   - `whatsapp_business_platform`
6. Elegí la expiración (nunca o 60 días)
7. Hacé clic en **Generate Token**
8. **IMPORTANTE:** Copiá el token inmediatamente (solo se muestra una vez)

---

## 5. Obtener Business Account ID

### Ubicación:
- **WhatsApp** → **Accounts**

### Pasos:
1. Buscá tu WhatsApp Business Account
2. Copiá el **Business Account ID** (formato: `123456789012345`)

---

## 6. Obtener App ID y App Secret

### Ubicación:
- Dashboard de la app (arriba a la izquierda)

### Pasos:
1. **App ID** está visible en el dashboard
2. Para **App Secret**:
   - Andá a **Settings** → **Basic**
   - Scrolleá hasta **App Secret**
   - Hacé clic en **Show** para verla
   - Copiala

---

## 7. Configurar Webhook con Ngrok

### A. Iniciar Ngrok (en tu terminal):

```bash
ngrok http 8000
```

### B. Copiar la URL generada:

Ejemplo: `https://a1b2c3d4.ngrok-free.app`

### C. Configurar Webhook en Meta:

1. Andá a **WhatsApp** → **Configuration**
2. Hacé clic en **Edit** en "Webhook"
3. **Webhook URL:** `https://tu-ngrok-url.com/webhooks/whatsapp`
4. **Verify Token:** Elegí uno seguro (ej: `whatsjet_verify_token_2025`)
5. Marcá **messages**
6. Clic en **Verify and Save**

### D. Anotar el Verify Token:

Guardá el verify token que elegiste, lo vas a necesitar en Laravel.

---

## 8. Configurar Credenciales en Laravel

### Ubicación:
```
http://localhost:8000/vendor/settings/whatsapp-cloud-api-setup
```

### Campos a Completar:

| Campo | Valor |
|-------|-------|
| **Facebook App ID** | Tu App ID de Meta |
| **Facebook App Secret** | Tu App Secret de Meta |
| **WhatsApp Access Token** | El token que generaste en el paso 4 |
| **Business Account ID** | Tu WABA ID |
| **Phone Number ID** | Tu Phone Number ID |
| **Webhook Verify Token** | El token que elegiste en Meta |

### Paso Adicional - Agregar Verify Token:

1. Andá a la configuración de vendor settings
2. Buscá el campo `webhook_verify_token`
3. Agregá el mismo verify token que pusiste en Meta
4. Guardá

---

## 9. Verificar Webhook

### Opción 1: Con Curl

```bash
curl "https://tu-ngrok-url.com/webhooks/whatsapp?hub_verify_token=whatsjet_verify_token_2025&hub_challenge=TEST123"
```

Debería retornar: `TEST123`

### Opción 2: En Laravel Log

```bash
tail -f storage/logs/laravel.log
```

---

## 10. Probar la Integración

### A. Enviar Mensaje de Prueba desde Meta:

1. En Meta Developers → **WhatsApp** → **API Setup**
2. Buscá la sección **Send a test message**
3. Poné tu número (con código de país: `5493765255500`)
4. Escribí un mensaje
5. Clic en **Send**

### B. Procesar Webhook en Laravel:

```bash
php artisan whatsapp:webhooks:process
```

### C. Verificar en Log:

```bash
tail -f storage/logs/laravel.log | grep "WhatsApp"
```

---

## 11. Credenciales de Ejemplo (NO USAR)

```
Estos son solo formatos de ejemplo. NO los uses en producción.

App ID: 123456789012345
App Secret: abc123def456
Phone Number ID: 5493765255500
Business Account ID: 987654321012345
Access Token: EAAxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

---

## 12. Comandos Útiles

### Verificar conexión:

```bash
php artisan tinker
```

```php
// Probar servicio de WhatsApp
use App\Services\WhatsAppService;
$service = app(WhatsAppService::class);
$result = $service->sendTextMessage('5493765255500', 'Hola Meta!', 1);
print_r($result);
```

### Procesar webhooks pendientes:

```bash
php artisan whatsapp:webhooks:process 10
```

### Ver logs:

```bash
tail -f storage/logs/laravel.log
```

---

## 13. Solución de Problemas

### Webhook no se verifica:

- ✅ Verificá que la URL de ngrok esté correcta
- ✅ Verificá que el verify token coincida exactamente
- ✅ Verificá que ngrok esté corriendo

### Mensajes no llegan:

- ✅ Verificá que el Access Token sea válido
- ✅ Verificá que el Phone Number ID sea correcto
- ✅ Revisá los logs de Laravel
- ✅ Procesá los webhooks manualmente con el comando

### Error 401 Unauthorized:

- ✅ El Access Token expiró o es inválido
- ✅ Generá un nuevo token desde Meta

---

## 14. Variables de Entorno

### Archivo `.env`:

```env
APP_NAME="WhatsJet SaaS"
APP_ENV=local
APP_KEY=base64:tu_key_aqui
APP_DEBUG=true

DB_HOST=localhost
DB_DATABASE=whatsjet
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database

DEEPSEEK_API_KEY=tu_deepseek_key
DEEPSEEK_URL=https://api.deepseek.com/v1
```

---

## 15. Estructura del Proyecto

```
Source/
├── app/
│   ├── Services/
│   │   ├── WhatsAppService.php          # Servicio principal
│   │   └── WhatsAppConnectApiService.php # Conexión con Meta
│   ├── Http/Controllers/
│   │   └── WhatsAppService/
│   │       └── WhatsAppServiceController.php # Webhook endpoint
│   ├── Console/Commands/
│   │   └── ProcessWhatsAppWebhooks.php  # Procesa webhooks
│   └── Models/
│       ├── WhatsAppMessageLog.php       # Logs de mensajes
│       ├── WhatsAppWebhook.php          # Webhooks recibidos
│       └── WhatsAppTemplate.php         # Plantillas
├── config/
│   └── __vendor-settings.php            # Configuración de credenciales
└── routes/
    └── api.php                          # Rutas del webhook
```

---

## 16. Endpoints Principales

| Método | Endpoint | Descripción |
|--------|-----------|-------------|
| GET | `/webhooks/whatsapp?vendorUid={uid}` | Verificación de webhook (multi-vendor) |
| GET | `/webhooks/whatsapp` | Verificación de webhook (token global) |
| POST | `/webhooks/whatsapp` | Recepción de mensajes |
| POST | `/webhook-response` | Respuestas del bridge |

---

## 17. Checklist de Configuración

### En Meta Developers:

- [ ] App creada
- [ ] Producto WhatsApp agregado
- [ ] WhatsApp Business Account configurado
- [ ] Phone Number asociado
- [ ] Access Token generado
- [ ] Webhook configurado
- [ ] Verify Token anotado

### En Laravel:

- [ ] Credenciales cargadas en `/vendor/settings/whatsapp-cloud-api-setup`
- [ ] Verify Token configurado
- [ ] Ngrok corriendo
- [ ] Webhook verificado
- [ ] Cola de base de datos ejecutándose (`php artisan queue:work`)

### Pruebas:

- [ ] Webhook verificado con curl
- [ ] Mensaje de prueba enviado desde Meta
- [ ] Webhook procesado con artisan
- [ ] Respuesta recibida en WhatsApp

---

## 18. Recursos Útiles

- **Meta Developers:** https://developers.facebook.com
- **WhatsApp Cloud API Docs:** https://developers.facebook.com/docs/whatsapp/cloud-api
- **Ngrok:** https://ngrok.com
- **Laravel Docs:** https://laravel.com/docs

---

## 19. Notas Importantes

### Sobre Access Tokens:

- Los tokens temporales expiran en 24 horas, 60 días, o nunca
- Solo se muestran una vez al generarlos
- Guardalos de forma segura (nunca commitearlos al repositorio)

### Sobre Webhooks:

- Necesitás una URL pública (ngrok para desarrollo)
- El verify token debe coincidir exactamente entre Meta y Laravel
- Meta reenviará webhooks si falla (reintentos automáticos)

### Sobre Ngrok:

- La URL cambia cada vez que reinicias ngrok
- La versión gratuita tiene limitaciones
- Actualizá la URL en Meta cada vez que reinicies

---

## 20.1 Soporte Multi-vendor en Webhooks

### ⚠️ CRÍTICO: Configuración del Webhook Multi-vendor

**IMPORTANTE:** En un entorno SaaS multi-vendor, cada vendor (cliente) debe configurar su webhook en Meta con su `vendorUid` en la URL.

### URL del Webhook en Meta

Para cada vendor, la URL del webhook en el panel de Meta debe configurarse así:

```
https://tu-dominio.com/webhooks/whatsapp?vendorUid={VENDOR_UID}
```

**Ejemplo:** Si el vendorUid es `abc123xyz`, la URL sería:
```
https://tu-dominio.com/webhooks/whatsapp?vendorUid=abc123xyz
```

### Token de Verificación (Verify Token)

El sistema usa **automáticamente** `sha1(vendorUid)` como token de verificación.

**Cómo obtener el vendorUid y su token:**

```bash
# Opción 1: Desde Laravel Tinker
php artisan tinker

$vendor = \App\Models\Vendor::where('_uid', 'TU_VENDOR_UID')->first();
echo "Vendor UID: " . $vendor->_uid . "\n";
echo "Verify Token (sha1): " . sha1($vendor->_uid) . "\n";

# Opción 2: Calcular directamente
echo -n "TU_VENDOR_UID" | sha1sum
```

### Configuración Paso a Paso en Meta

1. **Obtener el vendorUid:**
   - Accede al panel del vendor
   - Copia su `_uid` desde la base de datos o perfil

2. **Calcular el Verify Token:**
   ```bash
   echo -n "VENDOR_UID_AQUI" | sha1sum
   ```

3. **Configurar el Webhook en Meta:**
   - URL: `https://tu-dominio.com/webhooks/whatsapp?vendorUid=VENDOR_UID_AQUI`
   - Verify Token: `sha1(VENDOR_UID)` (resultado del comando anterior)

4. **Verificar y Guardar:**
   - Meta enviará una solicitud GET a tu URL
   - El sistema validará el token automáticamente
   - Si es correcto, el webhook quedará configurado

### Ejemplo Práctico

```
Vendor UID: 9f8e7d6c-5b4a-3c2d-1e0f-9a8b7c6d5e4f
Verify Token: sha1("9f8e7d6c-5b4a-3c2d-1e0f-9a8b7c6d5e4f")
            = 5d9b8e7f6a3c2d1e0f9a8b7c6d5e4f3a2b1c9d8e

URL en Meta: https://tu-dominio.com/webhooks/whatsapp?vendorUid=9f8e7d6c-5b4a-3c2d-1e0f-9a8b7c6d5e4f
Verify Token en Meta: 5d9b8e7f6a3c2d1e0f9a8b7c6d5e4f3a2b1c9d8e
```

### Principios de Seguridad del Sistema

1. **Aislamiento por vendorUid:** Cada vendor tiene su propia URL con su UID
2. **Token automático:** El sistema usa `sha1(vendorUid)` como verify token
3. **Validación en tiempo real:** El webhook valida que el token recibido coincida con `sha1(vendorUid)`
4. **Sin token global:** El token global del `.env` solo se usa si NO se proporciona `vendorUid`

### Flujo de Validación

```
1. Meta envía: GET /webhooks/whatsapp?vendorUid=ABC123&hub_verify_token=XYZ&hub_challenge=TEST
                                 ↓
2. Sistema extrae vendorUid = "ABC123"
                                 ↓
3. Sistema calcula: sha1("ABC123") = "XYZ_CALCULADO"
                                 ↓
4. Sistema compara: ¿XYZ_CALCULADO === receivedToken?
                                 ↓
5. Si coincide → Retorna hub_challenge (verificación OK)
   Si no coincide → Error 403
```

### Comando para Verificar Webhook por Vendor

```bash
# Reemplazá VENDOR_UID con el UID real del vendor
# El token debe ser sha1(VENDOR_UID)
curl "https://tu-dominio.com/webhooks/whatsapp?vendorUid=VENDOR_UID&hub_verify_token=TOKEN_SHA1&hub_challenge=TEST123"
```

### Credenciales que Cada Vendor Debe Configurar (además del webhook)

| Credential | Descripción | Ubicación en BD |
|------------|-------------|-----------------|
| `whatsapp_access_token` | Token de acceso a Meta API | `vendor_settings.name = 'whatsapp_access_token'` |
| `current_phone_number_id` | ID del número de WhatsApp | `vendor_settings.name = 'current_phone_number_id'` |
| `whatsapp_business_account_id` | ID de la cuenta de negocio | `vendor_settings.name = 'whatsapp_business_account_id'` |
| `facebook_app_id` | App ID de Meta del vendor | `vendor_settings.name = 'facebook_app_id'` |
| `facebook_app_secret` | App Secret de Meta del vendor | `vendor_settings.name = 'facebook_app_secret'` |

### Cómo el Sistema Usa las Credenciales del Vendor:

#### En el Endpoint del Webhook (`WhatsAppServiceController.php`):
- **GET (verificación):** Usa `sha1(vendorUid)` como verify token
- **POST (recepción):** Identifica el vendor por `phone_number_id` del payload

#### Al Enviar Mensajes (`WhatsAppService.php`):
```php
// El servicio WhatsAppService usa getVendorSettings() con el vendorId
protected function getServiceConfiguration($serviceItem)
{
    return getVendorSettings($serviceItem, null, null, $this->vendorId ?: getVendorId());
}

// Esto obtiene desde vendor_settings:
// - whatsapp_access_token (para autenticación)
// - current_phone_number_id (para saber qué número usar)
```

**IMPORTANTE:** Cada llamada a `sendTextMessage($toNumber, $body, $vendorId)` usa las credenciales específicas del vendor pasado como parámetro.

### Verificación de Aislamiento de Credenciales:

Para verificar que las credenciales están correctamente aisladas, ejecutá:

```bash
# Verificar credenciales del vendor en BD
php artisan tinker

$vendor = \App\Models\Vendor::where('_uid', 'VENDOR_UID_AQUI')->first();
$settings = \App\Models\VendorSettings::where('vendors__id', $vendor->_id)
    ->whereIn('name', ['whatsapp_access_token', 'current_phone_number_id', 'webhook_verify_token'])
    ->get()
    ->pluck('value', 'name');

print_r($settings);
```

**Resultado esperado:** Deberías ver solo las credenciales de ese vendor específico.

---

## 20. Soporte

Si tenés problemas:

1. Revisá los logs: `tail -f storage/logs/laravel.log`
2. Verificá la configuración en `/vendor/settings/whatsapp-cloud-api-setup`
3. Procesá webhooks manualmente: `php artisan whatsapp:webhooks:process`
4. Verificá que ngrok esté corriendo

---

**Fin del documento**
