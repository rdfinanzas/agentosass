# Reorganización de Vistas SaaS - Implementation Plan



**Goal:** Separar las vistas en dos carpetas claras: `central/` (Admin SaaS) y `vendor/` (Usuario final), eliminando la confusión entre `vendor/` y `vendors/`.

**Architecture:** 
- `central/` - Vistas para el administrador de la plataforma SaaS (gestión de tenants, suscripciones globales)
- `vendor/` - Vistas para el usuario final que usa el SaaS (dashboard, chat, configuraciones)
- Se eliminarán las vistas duplicadas con if/else (separar en dos vistas claras)

**Tech Stack:** Laravel Blade, PHP, File System Operations

---

## 📊 Análisis Previo

### Estructura ACTUAL (problemática):
```
resources/views/
├── vendor/                          ← Vistas operativas del usuario
│   ├── chat/
│   │   ├── unified.blade.php
│   │   ├── instagram.blade.php
│   │   └── messenger.blade.php
│   ├── ai-agents/instructions/
│   │   └── edit.blade.php
│   ├── notifications/email.blade.php
│   └── subscription.blade.php
│
├── vendors/                         ← ¡MEZCLADO! Admin SaaS + Usuario
│   ├── list.blade.php               ← Admin SaaS (central.vendors)
│   ├── vendor-dashboard.blade.php   ← ¡TIENE if/else PARA AMBOS!
│   ├── vendor-subscription.blade.php
│   ├── settings/*.blade.php         ← Usuario
│   ├── ai-agent/*.blade.php         ← Usuario
│   └── tools/*.blade.php            ← Usuario
│
└── admin/                           ← Configuración del sistema (correcto)
    └── ai-agents/instructions/edit.blade.php
```

### Estructura OBJETIVO:
```
resources/views/
├── central/                         ← Admin SaaS (NUEVO)
│   ├── vendors/
│   │   ├── list.blade.php           ← (antes vendors/list.blade.php)
│   │   └── dashboard.blade.php      ← (parte admin de vendors/vendor-dashboard.blade.php)
│   └── subscriptions/
│       └── list.blade.php           ← (nuevo, si aplica)
│
├── vendor/                          ← Usuario final
│   ├── dashboard.blade.php          ← (parte vendor de vendors/vendor-dashboard.blade.php)
│   ├── subscription.blade.php       ← (antes vendors/vendor-subscription.blade.php)
│   ├── chat/                        ← (se mantiene)
│   ├── ai-agent/                    ← (antes vendors/ai-agent/)
│   ├── settings/                    ← (antes vendors/settings/)
│   ├── tools/                       ← (antes vendors/tools/)
│   └── notifications/               ← (nuevo, si aplica)
│
└── (eliminar vendors/ completamente)
```

---

## Fase 1: Preparación y Backup

### Task 1: Crear estructura de carpetas

**Files:**
- Create: `resources/views/central/vendors/`
- Create: `resources/views/central/subscriptions/`
- Create: `resources/views/vendor/notifications/`

**Step 1: Crear directorios**

```bash
mkdir -p resources/views/central/vendors
mkdir -p resources/views/central/subscriptions
mkdir -p resources/views/vendor/notifications
```

**Step 2: Verificar creación**

```bash
ls -la resources/views/central/
ls -la resources/views/vendor/
```

Expected: Directorios creados exitosamente

**Step 3: Commit estructura base**

```bash
git add resources/views/central/ resources/views/vendor/notifications/
git commit -m "chore: crear estructura de carpetas central/ y vendor/notifications/"
```

---

## Fase 2: Mover Vistas de Usuario Vendor

### Task 2: Mover vendors/settings/ a vendor/settings/

**Files:**
- Move: `resources/views/vendors/settings/*.blade.php` → `resources/views/vendor/settings/`
- Modify: `app/Http/Controllers/Vendor/VendorSettingsController.php`

**Step 1: Mover archivos**

```bash
mv resources/views/vendors/settings resources/views/vendor/settings
```

**Step 2: Actualizar controlador**

Modify `app/Http/Controllers/Vendor/VendorSettingsController.php`:

```php
// Líneas 79, 99, 119, 140, 160
// CAMBIAR:
return $this->loadView('vendors.settings.general', ...
return $this->loadView('vendors.settings.whatsapp-cloud-api-setup', ...
return $this->loadView('vendors.settings.ai-chat-bot-setup', ...
return $this->loadView('vendors.settings.api-access', ...
return $this->loadView('vendors.settings.meta-integration', ...

// POR:
return $this->loadView('vendor.settings.general', ...
return $this->loadView('vendor.settings.whatsapp-cloud-api-setup', ...
return $this->loadView('vendor.settings.ai-chat-bot-setup', ...
return $this->loadView('vendor.settings.api-access', ...
return $this->loadView('vendor.settings.meta-integration', ...
```

**Step 3: Verificar que no hay referencias hardcodeadas**

```bash
grep -r "vendors.settings" resources/views/ --include="*.blade.php"
```

Expected: Sin resultados (o solo en @include que necesitan actualización)

**Step 4: Verificar includes en las vistas movidas**

Check `resources/views/vendor/settings/index.blade.php` línea 25:
```php
// Si tiene:
@include('vendors.settings.'. $pageType)
// CAMBIAR A:
@include('vendor.settings.'. $pageType)
```

**Step 5: Commit**

```bash
git add -A
git commit -m "refactor: mover vendors/settings a vendor/settings"
```

---

### Task 3: Mover vendors/ai-agent/ a vendor/ai-agent/

**Files:**
- Move: `resources/views/vendors/ai-agent/` → `resources/views/vendor/ai-agent/`
- Modify: `app/Http/Controllers/Vendor/AgentSimulatorController.php`
- Modify: `app/Http/Controllers/Vendor/AiAgentController.php` (ambos archivos)

**Step 1: Mover archivos**

```bash
mv resources/views/vendors/ai-agent resources/views/vendor/ai-agent
```

**Step 2: Actualizar AgentSimulatorController.php**

Modify `app/Http/Controllers/Vendor/AgentSimulatorController.php` línea 70:
```php
// CAMBIAR:
return view('vendors.ai-agent.agent-simulator', [
// POR:
return view('vendor.ai-agent.agent-simulator', [
```

**Step 3: Actualizar AiAgentController.php**

Modify `app/Http/Controllers/Vendor/AiAgentController.php`:
```php
// Líneas 42, 75, 95, 112, 181
// CAMBIAR 'vendors.settings.ai-agent-config' → 'vendor.settings.ai-agent-config'
// CAMBIAR 'vendors.settings.ai-agent-edit' → 'vendor.settings.ai-agent-edit'
// CAMBIAR 'vendors.settings.ai-agent-analytics' → 'vendor.settings.ai-agent-analytics'
// CAMBIAR 'vendors.settings.ai-agent-channels-page' → 'vendor.settings.ai-agent-channels-page'
// CAMBIAR 'vendors.settings.ai-agent-setup' → 'vendor.settings.ai-agent-setup'
```

**Step 4: Actualizar AiAgentController2.php (si existe)**

Mismos cambios que arriba para el archivo 2.

**Step 5: Commit**

```bash
git add -A
git commit -m "refactor: mover vendors/ai-agent a vendor/ai-agent"
```

---

### Task 4: Mover vendors/tools/ a vendor/tools/

**Files:**
- Move: `resources/views/vendors/tools/` → `resources/views/vendor/tools/`
- Modify: `app/Http/Controllers/Vendor/AiAgentController.php`
- Modify: `app/Http/Controllers/Vendor/NativeToolsController.php`

**Step 1: Mover archivos**

```bash
mv resources/views/vendors/tools resources/views/vendor/tools
```

**Step 2: Actualizar controladores**

Modify `app/Http/Controllers/Vendor/AiAgentController.php`:
```php
// Líneas 4126, 4262, 4386
// CAMBIAR 'vendors.tools.products' → 'vendor.tools.products'
// CAMBIAR 'vendors.tools.appointments' → 'vendor.tools.appointments'
// CAMBIAR 'vendors.tools.orders' → 'vendor.tools.orders'
// Agregar si existe customers:
// CAMBIAR 'vendors.tools.customers' → 'vendor.tools.customers'
```

Modify `app/Http/Controllers/Vendor/NativeToolsController.php` línea 61:
```php
// CAMBIAR:
return view('vendors.tools.index', [
// POR:
return view('vendor.tools.index', [
```

**Step 3: Commit**

```bash
git add -A
git commit -m "refactor: mover vendors/tools a vendor/tools"
```

---

## Fase 3: Separar Vistas Duales (Admin + Vendor)

### Task 5: Separar vendor-dashboard.blade.php

**Current:** `resources/views/vendors/vendor-dashboard.blade.php` tiene `if(hasCentralAccess())` con lógica para admin y vendor.

**Files:**
- Create: `resources/views/central/vendors/dashboard.blade.php`
- Create: `resources/views/vendor/dashboard.blade.php`
- Delete: `resources/views/vendors/vendor-dashboard.blade.php`
- Modify: `app/Http/Controllers/Dashboard/DashboardController.php`
- Modify: `app/Http/Controllers/Vendor/VendorController.php`

**Step 1: Crear vista para Admin SaaS**

Create `resources/views/central/vendors/dashboard.blade.php`:
```blade
@extends('layouts.app', ['title' => __tr('Dashboard')])
@php
$vendorIdOrUid = $vendorIdOrUid ?? getVendorUid();
@endphp
@section('content')
@include('users.partials.header', [
'title' => __tr('__vendorTitle__ Dashboard', [
'__vendorTitle__' => $vendorInfo['title'] ?? getVendorSettings('title')
]),
'description' => '',
])
<div class="container-fluid">
    @php
    $currentActivePlanDetails = getVendorCurrentActiveSubscription($vendorInfo['id']);
    $planDetails = vendorPlanDetails(null, null, $vendorInfo['id']);
    @endphp
    <div class="col-xl-12 p-0">
        <!-- breadcrumbs -->
        <nav aria-label="breadcrumb" class="lw-breadcrumb-container">
            <ol class="breadcrumb bg-transparent text-light p-0 m-0">
                <li class=" breadcrumb-item mb-3">
                    <a class="text-decoration-none" href="{{ route('central.vendors') }}">{{ __tr('Manage Vendors') }}</a>
                </li>
                <li class="text-light breadcrumb-item" aria-current="page">{{ __tr('Dashboard') }}</li>
            </ol>
        </nav>
    </div>
    <br>
    @include('layouts.headers.cards')
    
    {{-- Vendor Details Section (solo para admin) --}}
    <div class="col-xl-12 pl-1">
        <div class="">
            <div class="card-body">
                <fieldset class="mb-5">
                    <legend>{{ __tr('Vendor Details') }}</legend>
                     <div class="col-xl-12 ">
                        <a data-method="post" class="btn btn-light btn-sm lw-ajax-link-action float-right" href="{{ route('central.vendors.user.write.login_as',['vendorUid'=>$vendorIdOrUid])}}" data-confirm="#lwLoginAs-template" title="{{ __tr('Login as Vendor Admin') }}"><i class="fa fa-sign-in-alt"></i> {{  __tr('Login') }}</a>
                    </div>
                    <div class="my-2 ">
                        <h4 class="text-dark font-weight-bold">{{ __tr('Vendor Title:') }}</h4>
                        <p class="card-text">{{$vendorInfo['title']}} </p>
                    </div>
                    <div class="my-2">
                        <h4 class="text-dark font-weight-bold">{{ __tr('Account Status:') }}</h4>
                        @if($vendorInfo['status']==0)
                        <p class="card-text">{{__tr('Inactive') }}</p>
                        @else
                        <p class="card-text">{{configItem('status_codes',$vendorInfo['status'])}}</p>
                        @endif
                    </div>
                    <div class="my-2">
                        <h4 class="text-dark font-weight-bold">{{ __tr('Created On:') }}</h4>
                        <p class="card-text">{{formatDate($vendorUserData['created_at'])}}</p>
                    </div>
                    <hr>
                    <div class="my-2">
                        <h4 class="text-dark font-weight-bold">{{ __tr('Admin User Name:') }}</h4>
                        <p class="card-text">{{maskForDemo($vendorUserData['first_name'] . ' ' . $vendorUserData['last_name'])}}</p>
                    </div>
                    <div class="my-2">
                        <h4 class="text-dark font-weight-bold">{{ __tr('Username:') }}</h4>
                        <p class="card-text">{{maskForDemo($vendorUserData['username'])}}</p>
                    </div>
                    @if($vendorUserData['mobile_number'])
                    <div class="my-2">
                        <h4 class="text-dark font-weight-bold">{{ __tr('Phone Number:') }}</h4>
                        <p class="card-text">{{maskForDemo($vendorUserData['mobile_number'])}}</p>
                    </div>
                    @endif
                </fieldset>
            </div>
        </div>
    </div>
</div>
@endsection
```

**Step 2: Crear vista para Usuario Vendor**

Create `resources/views/vendor/dashboard.blade.php`:
```blade
@extends('layouts.app', ['title' => __tr('Dashboard')])
@php
$vendorIdOrUid = $vendorIdOrUid ?? getVendorUid();
if(!isset($vendorViewBySuperAdmin)) {
$vendorViewBySuperAdmin = null;
}
@endphp
@section('content')
@include('users.partials.header', [
'title' => 'Hi ' . (getUserAuthInfo('profile.first_name') ?: 'User') . ',',
'description' => '',
])
<div class="container-fluid">
    @include('layouts.headers.cards')
    @if(hasVendorAccess() or $vendorViewBySuperAdmin )
<div class="container-fluid">
    @if (getVendorSettings('whatsapp_access_token_expired', null, null, $vendorIdOrUid))
    <div class="alert alert-danger">
        {{ __tr('Your WhatsApp token seems to be expired, Generate new token, prefer creating permanent token and save.') }}
        <br>
        <a class="btn btn-sm btn-white my-2"
            href="{{ route('vendor.settings.whatsapp') }}">{{ __tr('Cloud API setup') }}</a>
    </div>
    @elseif (!isWhatsAppBusinessAccountReady($vendorIdOrUid))
    <div class="alert alert-danger">
        {{ __tr('You are not ready to send messages, WhatsApp Setup is Incomplete') }}
        <br>
        <a class="btn btn-sm btn-white my-2"
            href="{{ route('vendor.settings.whatsapp') }}">{{ __tr('Complete your WhatsApp Cloud API setup') }}</a>
    </div>
    @endif
    @if (getAppSettings('pusher_by_vendor') and !getVendorSettings('pusher_app_id', null, null, $vendorIdOrUid))
    <div class="alert alert-warning">
        {{ __tr('Pusher keys needs to setup for realtime communication like Chat etc., You can get it from __pusherLink__, choose channel and create the app to get the required keys.', [
        '__pusherLink__' => '<a target="blank" href="https://pusher.com">pusher.com</a>'
        ]) }}
        <br>
        <a class="btn btn-sm btn-white my-2"
            href="{{ route('vendor.settings.general') }}#pusherKeysConfiguration">{{ __tr('Pusher Configuration') }}</a>
    </div>
    @endif
    @if(!$vendorViewBySuperAdmin)
    <div class="row">
        <div class="col-12 mb-5">
            <fieldset>
                <legend>{{ __tr('Quick Start') }}</legend>
                <h3>
                    <ol>
                        <li>{{ __tr('Login to your Facebook Account') }}</li>
                        <li>{!! __tr('Complete Setup as Shown in __cloudApiSetupLink__', [
                            '__cloudApiSetupLink__' => '<a
                                href="'. route('vendor.settings.whatsapp') .'">'.
                                __tr('WhatsApp Cloud API Setup').'</a>'
                            ]) !!}</li>
                        <li>{!! __tr('Manage and Sync WhatsApp templates at __manageContactsLink__',[
                            '__manageContactsLink__' => '<a href="'. route('vendor.whatsapp_service.templates.read.list_view') .'">'. __tr('Manage WhatsApp Templates').'</a>'
                            ]) !!}</li>
                        <li>{!! __tr('Create your contact groups using __manageGroupsLink__', [
                            '__manageGroupsLink__' => '<a href="'. route('vendor.contact.group.read.list_view') .'">'.
                            __tr('Manage Groups').'</a>'
                            ]) !!}</li>
                        <li>{!! __tr('Create your Contacts or Upload excel file with predefined exportable template at __manageContactsLink__',[
                            '__manageContactsLink__' => '<a href="'. route('vendor.contact.read.list_view') .'">'.
                            __tr('Manage Contacts').'</a>'
                            ]) !!}</li>
                        <li>{!! __tr('Create & Schedule your Campaigns at __manageCampaignsLink__',[
                            '__manageCampaignsLink__' => '<a href="'. route('vendor.campaign.read.list_view') .'">'.
                            __tr('Manage Campaigns').'</a>'
                            ]) !!}</li>
                    </ol>
                </h3>
            </fieldset>
        </div>
    </div>
    @endif
</div>
@endif
@endsection
```

**Step 3: Actualizar DashboardController.php**

Modify `app/Http/Controllers/Dashboard/DashboardController.php` línea 31:
```php
// CAMBIAR:
return view('vendors.vendor-dashboard', $this->dashboardService->prepareVendorDashboardData());
// POR:
if (hasCentralAccess()) {
    return view('central.vendors.dashboard', $this->dashboardService->prepareVendorDashboardData());
}
return view('vendor.dashboard', $this->dashboardService->prepareVendorDashboardData());
```

**Step 4: Actualizar VendorController.php**

Modify `app/Http/Controllers/Vendor/VendorController.php` línea 250:
```php
// CAMBIAR:
return view('vendors.vendor-dashboard', array_merge(...
// POR:
return view('vendor.dashboard', array_merge(...
```

**Step 5: Eliminar archivo original**

```bash
rm resources/views/vendors/vendor-dashboard.blade.php
```

**Step 6: Commit**

```bash
git add -A
git commit -m "refactor: separar vendor-dashboard en central/ y vendor/"
```

---

### Task 6: Separar vendor-subscription.blade.php

**Files:**
- Create: `resources/views/central/vendors/subscription.blade.php`
- Create: `resources/views/vendor/subscription.blade.php`
- Delete: `resources/views/vendors/vendor-subscription.blade.php`
- Modify: `app/Http/Controllers/Vendor/VendorController.php`
- Modify: `app/Http/Controllers/Subscription/SubscriptionController.php`

**Step 1-4:** (Similar a Task 5, extraer sección admin y vendor)

**Step 5: Eliminar archivo original**

```bash
rm resources/views/vendors/vendor-subscription.blade.php
```

**Step 6: Commit**

```bash
git commit -m "refactor: separar vendor-subscription en central/ y vendor/"
```

---

### Task 7: Mover list.blade.php (Admin SaaS)

**Files:**
- Move: `resources/views/vendors/list.blade.php` → `resources/views/central/vendors/list.blade.php`
- Modify: Buscar y actualizar controlador que retorna esta vista

**Step 1: Buscar controlador**

```bash
grep -r "vendors.list" app/Http/Controllers/ --include="*.php"
```

**Step 2: Mover archivo**

```bash
mv resources/views/vendors/list.blade.php resources/views/central/vendors/list.blade.php
```

**Step 3: Actualizar controlador encontrado**

Buscar la ruta `central.vendors` en routes/web.php y encontrar qué controlador/método la maneja.

```bash
grep -A 5 "central.vendors" routes/web.php | head -20
```

Luego actualizar ese controlador para retornar `central.vendors.list` en lugar de `vendors.list`.

**Step 4: Commit**

```bash
git add -A
git commit -m "refactor: mover vendors/list a central/vendors/list"
```

---

## Fase 4: Consolidar vendor/ (Vistas Operativas)

### Task 8: Mover vendor/subscription.blade.php a vendor/subscription/index.blade.php (opcional)

Si se quiere mantener consistencia con estructura de carpetas.

**Step 1:** (Opcional) Reorganizar si es necesario

---

### Task 9: Actualizar referencias a vendors/ en otras vistas

**Files:**
- Search: Todas las vistas que hagan `@include('vendors...')`

**Step 1: Buscar includes**

```bash
grep -r "@include('vendors" resources/views/ --include="*.blade.php"
grep -r "@extends('vendors" resources/views/ --include="*.blade.php"
grep -r "view('vendors" resources/views/ --include="*.blade.php"
```

**Step 2: Actualizar cada referencia encontrada**

Cambiar `vendors.` por `vendor.` o `central.` según corresponda.

**Step 3: Commit**

```bash
git add -A
git commit -m "refactor: actualizar referencias de vendors/ a vendor/ o central/"
```

---

## Fase 5: Limpieza Final

### Task 10: Eliminar carpeta vendors/ vacía

**Step 1: Verificar que está vacía**

```bash
ls -la resources/views/vendors/
```

Expected: Solo tmpclaude-* (temporales) o vacía

**Step 2: Eliminar si está vacía**

```bash
rm -rf resources/views/vendors/
```

**Step 3: Commit**

```bash
git add -A
git commit -m "chore: eliminar carpeta vendors/ vacía"
```

---

## Fase 6: Testing

### Task 11: Verificar rutas de vistas

**Step 1: Verificar sintaxis de todas las vistas movidas**

```bash
php artisan view:cache
```

Expected: Compilación exitosa sin errores

**Step 2: Verificar que no hay referencias rotas**

```bash
grep -r "vendors\." app/Http/Controllers/ --include="*.php" | grep -v "vendors.user"
```

Expected: Solo referencias a `central.vendors` en rutas, no en vistas

**Step 3: Probar acceso como Admin SaaS**

- Login como admin
- Ir a /central/vendors (lista de vendors)
- Click en "View Dashboard" de un vendor
- Verificar que carga `central/vendors/dashboard.blade.php`

**Step 4: Probar acceso como Vendor**

- Login como vendor
- Ir a /dashboard
- Verificar que carga `vendor/dashboard.blade.php`
- Probar settings, chat, tools

**Step 5: Commit final**

```bash
git add -A
git commit -m "test: verificar reorganización de vistas completada"
```

---

## 📋 Checklist Final

- [ ] Carpeta `resources/views/central/` creada con subcarpetas
- [ ] Carpeta `resources/views/vendor/settings/` movida y funcionando
- [ ] Carpeta `resources/views/vendor/ai-agent/` movida y funcionando
- [ ] Carpeta `resources/views/vendor/tools/` movida y funcionando
- [ ] `vendor-dashboard.blade.php` separado en `central/vendors/dashboard.blade.php` y `vendor/dashboard.blade.php`
- [ ] `vendor-subscription.blade.php` separado
- [ ] `list.blade.php` movido a `central/vendors/list.blade.php`
- [ ] Carpeta `resources/views/vendors/` eliminada
- [ ] Todos los controladores actualizados
- [ ] `php artisan view:cache` ejecuta sin errores
- [ ] Testing manual de rutas clave completado

---

## ⚠️ Notas Importantes

1. **Copias de seguridad:** Asegurarse de tener backup antes de empezar
2. **Git:** Commits frecuentes para poder hacer rollback si algo falla
3. **Staging:** Probar en ambiente de staging antes de producción
4. **Colaboración:** Notificar al equipo que está en progreso esta refactorización
