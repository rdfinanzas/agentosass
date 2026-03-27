# Plan Final de Migración - Eliminar Yantrana

## Estado Actual
- ✅ **Core migrado**: `app/Core/CoreEngine.php`, `app/Core/BaseEngine.php`, `app/Core/EngineResponse.php`
- ✅ **Traits migrados**: `app/Traits/CommonTrait.php`
- ✅ **Modelos migrados**: 28 modelos en `app/Models/`
- ✅ **Services creados**: 23+ servicios en `app/Services/`
- ✅ **Controladores migrados**: 31+ controladores en `app/Http/Controllers/`
- ✅ **app-helpers.php**: Sin referencias a Yantrana (usando Eloquent directo)

## Errores Actuales (REQUIEREN CORRECCIÓN)

### 1. MediaEngine no existe
**Error**: `Target class [App\Services\MediaEngine] does not exist`

**Archivos afectados**:
- `app/Services/BotReplyService.php` (líneas 41, 61)
- `app/Services/ConfigurationService.php` (líneas 51, 63, 69)
- `app/Services/TranslationService.php` (línea 48)

**Solución**:
1. Opción A: Eliminar las referencias a MediaEngine (si no se usa)
2. Opción B: Migrar `app/Yantrana/Components/Media/MediaEngine.php` a `app/Services/MediaService.php`

**Investigar**:
```bash
# Ver si MediaEngine se usa realmente en el código
grep -rn "mediaEngine->" app/Services/BotReplyService.php app/Services/ConfigurationService.php app/Services/TranslationService.php
```

### 2. Repositories faltantes
**Investigar qué repositories hacen falta y si son necesarios**:
- ContactCustomFieldRepository
- ManualSubscriptionRepository
- PageRepository
- WhatsAppMessageLogRepository

## Tareas para Completar

### Tarea 1: Arreglar MediaEngine (CRÍTICO - Bloquea la aplicación)
1. **Investigar uso real de MediaEngine**:
   ```bash
   grep -rn "mediaEngine" app/Services/ | grep -v "Media Engine -"
   ```

2. **Si NO se usa**:
   - Eliminar propiedad `$mediaEngine` de los servicios
   - Eliminar parámetros de constructores
   - Eliminar comentarios PHPDoc

3. **Si SÍ se usa**:
   - Migrar `app/Yantrana/Components/Media/MediaEngine.php` a `app/Services/MediaService.php`
   - Actualizar referencias en:
     - BotReplyService
     - ConfigurationService
     - TranslationService

### Tarea 2: Verificar y arreglar repositorios restantes
1. **Verificar si los modelos ya tienen los métodos necesarios**:
   - ContactCustomField ¿tiene métodos para custom fields?
   - ManualSubscription ¿tiene métodos para suscripciones?
   - Page ¿tiene métodos para páginas?
   - WhatsAppMessageLog ¿tiene métodos para logs?

2. **Reemplazar repository calls con Eloquent directo** donde sea posible

### Tarea 3: Verificar todos los Services
```bash
# Buscar services que extienden clases incorrectas
grep -rn "extends.*Engine" app/Services/ | grep -v "extends CoreEngine"

# Buscar interfaces que no existen
grep -rn "implements.*Interface" app/Services/
```

### Tarea 4: Limpiar composer.json
1. **Eliminar referencia a Yantrana** del autoload:
   ```json
   "files": [
       // ELIMINAR: "app/Yantrana/Support/php-gettext-1.0.12/gettext.inc"
   ]
   ```

2. **Mover php-gettext si es necesario**:
   - Copiar `app/Yantrana/Support/php-gettext-1.0.12/` a `app/Libraries/php-gettext/`
   - Actualizar composer.json

### Tarea 5: Probar la aplicación
```bash
# 1. Limpiar cache
php artisan config:clear
php artisan route:clear
php artisan view:clear
composer dump-autoload

# 2. Verificar rutas
php artisan route:list

# 3. Si funciona, probar servidor
php artisan serve
```

### Tarea 6: Eliminar Yantrana (SOLO DESPUÉS DE QUE TODO FUNCIONE)
```bash
# Backup primero
cp -r app/Yantrana ../Yantrana-backup

# Eliminar
rm -rf app/Yantrana
```

## Orden de Ejecución Prioritario

1. 🔥 **CRÍTICO**: Arreglar MediaEngine (bloquea la app)
2. ⚠️ **ALTA**: Verificar y arreglar Services con extends/implements incorrectos
3. ⚠️ **ALTA**: Probar que rutas carguen
4. 📝 **MEDIA**: Limpiar composer.json
5. ✅ **FINAL**: Eliminar carpeta Yantrana

## Checklist de Verificación

Antes de eliminar Yantrana:
- [ ] `php artisan route:list` funciona sin errores
- [ ] No hay referencias a `App\Yantrana` fuera de `app/Yantrana/`
- [ ] composer.json no carga archivos de Yantrana
- [ ] Todos los Services usan `extends CoreEngine` o no extienden nada
- [ ] Todos los Models usan `extends Model` de Laravel

## Comandos Útiles

```bash
# Buscar referencias a Yantrana
grep -rn "use App.*Yantrana" app/ --include="*.php" | grep -v "app/Yantrana"

# Verificar sintaxis de PHP
find app/Services app/Http/Controllers app/Models -name "*.php" -exec php -l {} \;

# Contar referencias por archivo
grep -rn "use App.*Yantrana" app/ --include="*.php" | cut -d: -f1 | sort | uniq -c
```

## Notas Importantes

1. **NO modificar Source3** - Es solo referencia
2. **Hacer backup antes de eliminar** Yantrana
3. **Probar después de cada cambio** importante
4. **Usar Eloquent directo** en lugar de repositories cuando sea posible

---
**Asignado a**: Otra IA
**Prioridad**: CRÍTICA - MediaEngine bloquea la aplicación
**Fecha**: 2025-01-11
