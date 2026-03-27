# Sistema de Suscripciones - Resumen Completo

## Descripción General

Sistema de suscripciones con 3 planes (Start, Pro, Enterprise) con selección de plan durante el registro, trial de 30 días para planes pagos, y tracking de uso de producción y simulador.

---

## Planes Configurados

| Plan | Precio | Trial | Conversaciones/mes | Tokens/mes | Meta API/día |
|------|--------|-------|-------------------|------------|--------------|
| **Start** (Free) | GRATIS | 0 días | 70 | 150K | 200 |
| **Pro** | $29/mes | 30 días | 800 | 1.5M | 2,000 |
| **Enterprise** | $99/mes | 30 días | Ilimitado | 5M | 10,000 |

**Precios anuales:**
- Pro: $290/año
- Enterprise: $990/año

---

## Archivos Modificados/Creados

### 1. Configuración de Planes
**Archivo**: `config/lw-plans.php`

**Cambios principales:**
- Renombrados: `Free` → `Start`, `plan_1` → `Pro`, `plan_2` → `Enterprise`
- Precios actualizados: $29 y $99 USD/mes
- `trial_days`: Start=0, Pro=30, Enterprise=30
- Planes pagos habilitados (`enabled: true`)

**Nuevos features agregados a TODOS los planes:**
```php
'conversations_monthly' => [
    'limit_duration' => 'monthly',
    'limit' => 70, // o 800, -1
],
'tokens_monthly' => [
    'limit_duration' => 'monthly',
    'limit' => 150000, // o 1500000, 5000000
],
'meta_messages_daily' => [
    'limit_duration' => 'daily',
    'limit' => 200, // o 2000, 10000
],
'external_api_tools' => ['type' => 'switch', 'limit' => 0/1],
'watermark' => ['type' => 'switch', 'limit' => 1],
'chat_history' => ['type' => 'switch', 'limit' => 1],
'human_handoff' => ['type' => 'switch', 'limit' => 0/1],
'ai_agents' => ['limit' => 1 o 5],
```

---

### 2. Tabla de Tracking de Producción
**Migration**: `database/migrations/2026_01_31_000001_create_vendor_production_usage_table.php`

```sql
CREATE TABLE vendor_production_usage (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendors__id INT UNSIGNED NOT NULL,
    month VARCHAR(7) NOT NULL COMMENT 'Formato: YYYY-MM',
    conversations_count INT UNSIGNED DEFAULT 0,
    total_tokens_used INT UNSIGNED DEFAULT 0,
    meta_messages_sent INT UNSIGNED DEFAULT 0,
    UNIQUE KEY unique_vendor_month (vendors__id, month)
);
```

**Model**: `app/Models/VendorProductionUsage.php`

**Service**: `app/Services/VendorProductionUsageService.php`
- `trackConversation(int $vendorId, int $tokensUsed, int $metaMessages = 0)`
- `hasRemainingTokens(int $vendorId, int $estimatedTokens = 0): bool`
- `getTokensLimit(int $vendorId): int`
- `getUsageInfo(int $vendorId): array`

---

### 3. Tracking en Servicios de IA

**Archivo**: `app/Services/AiAgentService.php`
- Inyectado `VendorProductionUsageService`
- Agregado parámetro `$mode = 'production'` para distinguir producción de sandbox
- Tracking de tokens solo en modo `production` (NO en sandbox)

**Archivo**: `app/Services/AgentEngineService.php`
- Inyectado `VendorProductionUsageService`
- Tracking de tokens después de generar respuesta (líneas 145-164)
- Método `processSandboxMessage()` para simulador sin crear conversaciones/webhooks

---

### 4. Registro con Selección de Plan

**Vista**: `resources/views/auth/register.blade.php`

Cards de planes interactivas:
```html
<!-- Plan Start -->
<div class="card plan-card">
    <h6>Start</h6>
    <strong class="text-success">FREE</strong>
    <!-- SIN badge de trial -->
    <input type="radio" name="plan" value="free" checked>
</div>

<!-- Plan Pro -->
<div class="card plan-card border-primary">
    <span class="badge badge-primary">RECOMENDADO</span>
    <h6>Pro</h6>
    <strong class="text-primary">$29/mes</strong>
    <p class="text-success"><i class="fas fa-gift"></i> 30 días gratis</p>
    <input type="radio" name="plan" value="plan_1">
</div>

<!-- Plan Enterprise -->
<div class="card plan-card">
    <h6>Enterprise</h6>
    <strong class="text-primary">$99/mes</strong>
    <p class="text-success"><i class="fas fa-gift"></i> 30 días gratis</p>
    <input type="radio" name="plan" value="plan_2">
</div>
```

---

### 5. Creación de Vendor y Suscripción

**Controller**: `app/Http/Controllers/Auth/AuthController.php`

Validaciones agregadas (líneas 309-318):
```php
$data = $request->validate([
    'vendor_title' => ['required', 'string', 'max:255'],
    'username' => ['required', 'unique:users,username'],
    'email' => ['required', 'email', 'unique:users,email'],
    'password' => ['required', 'min:6', 'confirmed'],
    'first_name' => ['required'],
    'last_name' => ['required'],
    'mobile_number' => ['nullable'],
    'plan' => ['nullable', 'in:free,plan_1,plan_2'],
]);
```

**Service**: `app/Services/AuthService.php`

Método `register()` modificado (líneas 164-270):

```php
public function register(array $data): array
{
    // 1. Determinar plan seleccionado (default: 'free')
    $selectedPlan = $data['plan'] ?? 'free';
    $planConfig = config("lw-plans.{$selectedPlan}");

    // 2. Crear Vendor
    $vendor = \App\Models\Vendor::create([
        'title' => $data['vendor_title'],
        'name' => $data['vendor_title'],
        'slug' => \Illuminate\Support\Str::slug($data['vendor_title']) . '-' . time(),
        'email' => $data['email'],
        'status' => 1,
    ]);

    // 3. Calcular fecha fin según trial_days
    $trialDays = $planConfig['trial_days'] ?? 0;
    if ($trialDays > 0) {
        $endsAt = now()->addDays($trialDays); // 30 días para Pro/Enterprise
    } elseif ($selectedPlan === 'free') {
        $endsAt = null; // Sin fecha fin
    } else {
        $endsAt = now()->addMonth();
    }

    // 4. Crear ManualSubscription
    \App\Models\ManualSubscription::create([
        'vendors__id' => $vendor->_id,
        'plan_id' => $selectedPlan,
        'charges_frequency' => 'monthly',
        'charges' => $selectedPlan === 'free' ? 0 : $planConfig['charges']['monthly']['charge'],
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => $endsAt,
        'remarks' => 'Created during registration',
    ]);

    // 5. Crear User vinculado al Vendor
    $user = User::create([
        'username' => $data['username'],
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
        'first_name' => $data['first_name'],
        'last_name' => $data['last_name'],
        'mobile_number' => $data['mobile_number'] ?? null,
        'user_roles__id' => 2, // Vendor role
        'vendors__id' => $vendor->_id,
        'status' => $data['status'] ?? 1,
    ]);

    // 6. Inicializar settings por defecto
    $this->initializeDefaultVendorSettings($vendor->_id);

    Auth::login($user);
}
```

---

## Vinculación Suscripciones ↔ Simulador

### ¿El simulador requiere suscripción?

**SÍ**, el usuario debe tener un `vendors__id` y una suscripción activa para usar el simulador.

**Si el usuario NO tiene vendor/suscripción:**
- Usuarios **NUEVOS**: Se crea automáticamente durante el registro
- Usuarios **EXISTENTES** (creados antes de estos cambios): Se crea automáticamente al hacer login

### Implementación en `AuthService.php`:

```php
// Durante el login (líneas 68-71)
if ($user->user_roles__id == 2 && empty($user->vendors__id)) {
    $this->ensureVendorForUser($user);
}

// Método ensureVendorForUser() (líneas 511-570)
protected function ensureVendorForUser(User $user): void
{
    // 1. Crea Vendor
    $vendor = Vendor::create([...]);

    // 2. Crea ManualSubscription con plan 'free'
    ManualSubscription::create([
        'plan_id' => 'free',
        'status' => 'active',
        ...
    ]);

    // 3. Actualiza user->vendors__id
    $user->vendors__id = $vendor->_id;
    $user->saveQuietly();
}
```

### Ya estaba implementado en:
**`app/Services/SimulatorUsageService.php`**

```php
protected function getVendorPlanId(int $vendorId): string
{
    // 1. Buscar en subscriptions (Stripe/Cashier)
    $subscription = Subscription::where('vendors__id', $vendorId)
        ->where('status', 'active')
        ->first();
    if ($subscription) {
        return $subscription->plan_id;
    }

    // 2. Buscar en manual_subscriptions
    $manualSubscription = ManualSubscription::where('vendors__id', $vendorId)
        ->where('status', 'active')
        ->first();
    return $manualSubscription->plan_id ?? 'free';
}

public function getMonthlyLimit(int $vendorId): int
{
    $planId = $this->getVendorPlanId($vendorId);
    $config = config("lw-plans.{$planId}.features.ai_simulator_credits");
    return $config['limit'] ?? 0;
}
```

### Límites de Simulator por plan:

| Plan | `ai_simulator_credits` |
|------|------------------------|
| **Start** | 5,000 tokens/mes |
| **Pro** | 50,000 tokens/mes |
| **Enterprise** | Ilimitado (-1) |

---

## Flujo Completo de Registro

```
1. Usuario completa formulario
   ├─ vendor_title (nombre del negocio)
   ├─ username, email, password
   └─ plan: free | plan_1 | plan_2

2. AuthController valida datos

3. AuthService::register()
   ├─ Crea Vendor con vendor_title
   ├─ Crea ManualSubscription
   │  ├─ plan_id = plan seleccionado
   │  ├─ ends_at = now() + trial_days (30 días para pagos)
   │  └─ status = 'active'
   ├─ Crea User con vendors__id
   └─ Inicializa vendor settings

4. Login automático

5. El simulador puede leer el plan
   └─ SimulatorUsageService → ManualSubscription → plan_id
```

## Flujo de Login para Usuarios Existentes

```
1. Usuario ingresa credenciales

2. AuthService::login()
   ├─ Busca User por email/username
   ├─ Verifica password
   └─ SI user_roles__id == 2 Y vendors__id está vacío:
       └─ Llama a ensureVendorForUser()

3. ensureVendorForUser()
   ├─ Crea Vendor con nombre por defecto
   ├─ Crea ManualSubscription plan 'free'
   ├─ Actualiza user->vendors__id
   └─ Inicializa vendor settings

4. Usuario puede usar el simulador
   └─ getVendorId() ahora devuelve un ID válido
```

---

## Estructura de Base de Datos

### Tablas involucradas:

1. **vendors** - Información del vendor
2. **users** - Usuarios vinculados a vendors (vendors__id)
3. **manual_subscriptions** - Suscripciones manuales
   - vendors__id
   - plan_id ('free', 'plan_1', 'plan_2')
   - status ('active', 'cancelled', 'pending')
   - ends_at (fecha fin trial/suscripción)

4. **vendor_production_usage** - Tracking de producción (nueva)
   - vendors__id
   - month (YYYY-MM)
   - conversations_count
   - total_tokens_used
   - meta_messages_sent

5. **agent_simulator_usage** - Tracking de simulador (ya existía)
   - vendors__id
   - month (YYYY-MM)
   - tokens_used

---

## Features por Plan

### Start (Free)
- 70 conversaciones/mes
- 150K tokens IA/mes
- 200 mensajes Meta API/día
- 5,000 tokens simulador/mes
- Con marca de agua (watermark enabled)
- Sin API externas (external_api_tools disabled)
- 1 AI Agent
- 10 contactos
- 5 campañas/mes
- 50 bot replies
- 3 bot flows

### Pro ($29/mes)
- 800 conversaciones/mes
- 1.5M tokens IA/mes
- 2,000 mensajes Meta API/día
- 50,000 tokens simulador/mes
- **30 días de trial gratis**
- Sin marca de agua
- API externas habilitadas (Function Calling)
- Chat history habilitado
- Human handoff habilitado
- 1 AI Agent
- 500 contactos
- 50 campañas/mes
- Bot replies ilimitados
- 50 bot flows
- 5 team members

### Enterprise ($99/mes)
- Conversaciones ilimitadas
- 5M tokens IA/mes
- 10,000 mensajes Meta API/día
- Tokens simulador ilimitados
- **30 días de trial gratis**
- Sin marca de agua
- API externas habilitadas
- Chat history habilitado
- Human handoff habilitado
- 5 AI Agents
- Contactos ilimitados
- Campañas ilimitadas
- Bot replies ilimitados
- Bot flows ilimitados
- Team members ilimitados
- API y Webhook access habilitado

---

## Modo Producción vs Sandbox

### Producción (`mode = 'production'`)
- Se crean conversaciones en `ai_agent_conversations`
- Se crean webhooks
- Se guarda en `chat_history`
- **SE trackea en** `vendor_production_usage`

### Sandbox/Simulador (`mode = 'sandbox'`)
- NO crea conversaciones
- NO crea webhooks
- NO guarda en chat_history
- SÍ ejecuta tools
- SÍ llama a la IA
- **NO trackea en producción**, se trackea en `agent_simulator_usage`

---

## Costos y Margen (DeepSeek API)

| Conversación | Tokens aprox | Costo DeepSeek |
|--------------|-------------|----------------|
| Simple | ~500 | $0.10 |
| Normal | ~1,500 | $0.30 |
| Con tools | ~3,000 | $0.60 |
| Compleja | ~5,000+ | $1.00+ |

### Costos mensuales por plan:

| Plan | Conversaciones | Tokens DeepSeek | Costo servidor | Margen |
|------|----------------|-----------------|----------------|--------|
| Start | ~70 | ~150K | ~$0 | GRATIS |
| Pro | ~800 | ~1.5M | ~$5 | $29/mes (5x) |
| Enterprise | ~5,000+ | ~7.5M+ | ~$15 | $99/mes (6x) |

**Nota**: DeepSeek es muy económico (~$0.0001-$0.0002 por 1K tokens)

---

## Archivos Clave para Referencia

### Configuración
- `config/lw-plans.php` - Configuración de planes y features

### Modelos
- `app/Models/Vendor.php` - Modelo Vendor
- `app/Models/ManualSubscription.php` - Suscripción manual
- `app/Models/VendorProductionUsage.php` - Tracking producción

### Servicios
- `app/Services/AuthService.php` - Registro con vendor/suscripción + `ensureVendorForUser()` para usuarios existentes
- `app/Services/SimulatorUsageService.php` - Tracking simulador (ya existía)
- `app/Services/VendorProductionUsageService.php` - Tracking producción (nuevo)
- `app/Services/AiAgentService.php` - Inyecta tracking producción
- `app/Services/AgentEngineService.php` - Tracking producción y modo sandbox

### Controladores
- `app/Http/Controllers/Auth/AuthController.php` - Validación registro

### Vistas
- `resources/views/auth/register.blade.php` - Formulario con selección de plan

### Migrations
- `database/migrations/2026_01_31_000001_create_vendor_production_usage_table.php`

---

## Próximos Pasos (Opcionales)

1. ~~**Auto-crear vendor para usuarios existentes**~~ ✅ COMPLETADO
   - Agregado `ensureVendorForUser()` en `AuthService`
   - Se ejecuta durante login si user->vendors__id está vacío

2. **Email de recordatorio**: 3 días antes de fin de trial
3. **Banner de upgrade**: Cuando se acercan al límite de tokens/conversaciones
4. **Vista de suscripción**: Mostrar días restantes de trial y uso actual
5. **Conversión automática**: Al fin del trial, ofrecer upgrade o bajar a Free
6. **Middleware de límites**: Bloquear si excede límites del plan

---

**Fecha de implementación**: Enero 2026
**Versión**: 1.0
