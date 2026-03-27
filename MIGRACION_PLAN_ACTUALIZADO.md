# Plan Actualizado de Migración - Eliminar Yantrana

## Estado Actual (2026-01-11)
- ✅ **Core migrado**: `app/Core/CoreEngine.php`, `app/Core/BaseEngine.php`, `app/Core/EngineResponse.php`
- ✅ **Traits migrados**: `app/Traits/CommonTrait.php`
- ✅ **Modelos migrados**: 28+ modelos en `app/Models/`
- ✅ **Services creados**: 30+ servicios en `app/Services/` incluyendo:
  - MediaService ✅
  - ConfigurationService ✅
  - VendorSettingsService ✅
  - BotReplyService ✅
  - TranslationService ✅
  - WhatsAppConnectApiService ✅ (recién arreglado)
- ✅ **Controladores migrados**: 31+ controladores en `app/Http/Controllers/`
- ⚠️ **app-helpers.php**: AÚN tiene referencias a Yantrana que necesitan actualizarse

## Referencias Restantes a Yantrana

### 1. app/Helpers/app-helpers.php (CRÍTICO - Muchas referencias)

**Funciones que necesitan actualización**:

| Función | Línea | Referencia actual | Debe usar |
|---------|-------|-------------------|-----------|
| `setAppSettings()` | 447 | `\App\Yantrana\Components\Configuration\ConfigurationEngine::class` | `\App\Services\ConfigurationService::class` |
| `setVendorSettings()` | 459 | `\App\Yantrana\Components\Vendor\VendorSettingsEngine::class` | `\App\Services\VendorSettingsService::class` |
| `getAppSettings()` | 478, 485 | `\App\Yantrana\Components\Configuration\Models\ConfigurationModel` | `\App\Models\Configuration` |
| `getVendorSettings()` | 716, 723 | `\App\Yantrana\Components\Vendor\Models\VendorSettingsModel` | `\App\Models\VendorSettings` |
| `getVendorSettings()` | 735 | `\App\Yantrana\Components\Vendor\Models\VendorModel` | `\App\Models\Vendor` |
| `getCountryList()` | 1480, 1498, 1512 | `\App\Yantrana\Support\Country\Models\Country` | Migrar o crear modelo Country |
| `getUserPermissions()` | 1642 | `app_path('Yantrana/Components/User/Support/permissions.php')` | Migrar permissions.php |
| `getWhatsAppService()` | 1986, 1994, 2046 | `\App\Yantrana\Components\WhatsAppService\WhatsAppServiceEngine::class` | `\App\Services\WhatsAppServiceService::class` |

### 2. app/Services/VendorService.php
- Línea 435: `\App\Yantrana\Components\WhatsAppService\WhatsAppServiceEngine::class`
- **Solución**: Cambiar a `\App\Services\WhatsAppServiceService::class`

### 3. app/Services/VendorSettingsService.php
- Línea 394: `\App\Yantrana\Components\WhatsAppService\Services\OpenAiService::class`
- Línea 414: `\App\Yantrana\Components\WhatsAppService\WhatsAppTemplateEngine::class`
- Línea 415: `\App\Yantrana\Components\WhatsAppService\WhatsAppServiceEngine::class`
- **Solución**: Migrar OpenAiService, usar WhatsAppTemplateService y WhatsAppServiceService

### 4. app/Http/Controllers/WhatsAppService/WhatsAppTemplateController.php
- Línea 84: `app_path('Yantrana/Support/languages.php')`
- **Solución**: Migrar languages.php o crear alternativa

### 5. Componentes de Yantrana que pueden ser necesarios

#### Componentes que podrían necesitar migración (solo funcionalidad):

| Componente | ¿Necesario? | Notas |
|------------|-------------|-------|
| **Media/MediaEngine** | ❌ NO | Ya migrado a MediaService |
| **Configuration** | ❌ NO | Ya migrado a ConfigurationService |
| **Vendor** | ❌ NO | Ya migrado a VendorService/VendorSettingsService |
| **WhatsAppService** | ⚠️ PARCIAL | OpenAiService, WhatsAppTemplateEngine necesitan revisión |
| **Country** | ❓ REVISAR | Solo usado en helpers para listas de países |
| **User/permissions.php** | ❓ REVISAR | Sistema de permisos |

## Archivos que NO se deben migrar (licencia/config)

```
app/Yantrana/Base/ - Clases base de Yantrana
app/Yantrana/Components/Auth/ - Sistema de auth de Yantrana
app/Yantrana/Support/php-gettext/ - Librería de traducción
app/Yantrana/__Laraware/ - Framework interno de Yantrana
app/Yantrana/Support/languages.php - (migrar si es funcionalidad pura)
```

## Tareas Prioritarias

### Tarea 1: Actualizar app-helpers.php (CRÍTICO)

```php
// Reemplazos en app-helpers.php:

// Línea 447 - setAppSettings
- return app()->make(\App\Yantrana\Components\Configuration\ConfigurationEngine::class)->processConfigurationsStore(...);
+ return app()->make(\App\Services\ConfigurationService::class)->processConfigurationsStore(...);

// Línea 459 - setVendorSettings
- return app()->make(\App\Yantrana\Components\Vendor\VendorSettingsEngine::class)->updateProcess(...);
+ return app()->make(\App\Services\VendorSettingsService::class)->updateProcess(...);

// Línea 478, 485 - getAppSettings (ConfigurationModel)
- \App\Yantrana\Components\Configuration\Models\ConfigurationModel
+ \App\Models\Configuration

// Línea 716, 723 - getVendorSettings (VendorSettingsModel)
- \App\Yantrana\Components\Vendor\Models\VendorSettingsModel
+ \App\Models\VendorSettings

// Línea 735 - getVendorSettings (VendorModel)
- \App\Yantrana\Components\Vendor\Models\VendorModel
+ \App\Models\Vendor

// Línea 1986, 1994, 2046 - getWhatsAppService
- \App\Yantrana\Components\WhatsAppService\WhatsAppServiceEngine::class
+ \App\Services\WhatsAppServiceService::class
```

### Tarea 2: Actualizar VendorService.php
```php
// Línea 435
- app()->make(\App\Yantrana\Components\WhatsAppService\WhatsAppServiceEngine::class)->processDisconnectAccount(...);
+ app()->make(\App\Services\WhatsAppServiceService::class)->processDisconnectAccount(...);
```

### Tarea 3: Resolver VendorSettingsService.php
Revisar si OpenAiService y WhatsAppTemplateEngine son necesarios o si ya existen alternativas migradas.

### Tarea 4: Country Model
Opciones:
1. Usar un paquete de países de Laravel
2. Migrar solo el modelo Country si es funcionalidad pura
3. Crear un array de países en config/

### Tarea 5: permissions.php
Decidir si se migra el sistema de permisos o se usa una alternativa.

## Orden de Ejecución

1. 🔥 **CRÍTICO**: Actualizar referencias en `app-helpers.php`
2. ⚠️ **ALTA**: Actualizar `VendorService.php`
3. ⚠️ **ALTA**: Resolver referencias en `VendorSettingsService.php`
4. 📝 **MEDIA**: Resolver Country Model (o usar paquete)
5. 📝 **MEDIA**: Resolver permissions.php
6. ✅ **FINAL**: Verificar que no queden referencias y eliminar Yantrana

## Comandos de Verificación

```bash
# Contar referencias restantes a Yantrana
grep -rn "Yantrana" app/ --include="*.php" | grep -v "app/Yantrana" | wc -l

# Ver referencias específicas
grep -rn "use App.*Yantrana" app/ --include="*.php" | grep -v "app/Yantrana"

# Probar que rutas funcionen
php artisan route:list

# Limpiar cache
php artisan config:clear && php artisan route:clear && composer dump-autoload
```

## Checklist de Verificación

Antes de eliminar Yantrana:
- [ ] `app/Helpers/app-helpers.php` sin referencias a Yantrana
- [ ] `app/Services/*.php` sin referencias a Yantrana
- [ ] `app/Http/Controllers/*.php` sin referencias a Yantrana
- [ ] `php artisan route:list` funciona sin errores
- [ ] No hay referencias a `App\Yantrana` fuera de `app/Yantrana/`
- [ ] composer.json no carga archivos de Yantrana (o solo php-gettext si es necesario)

---
**Fecha actualización**: 2026-01-11
**Estado**: Referencias en app-helpers.php son el principal obstáculo
**Asignado a**: IA para ejecución
