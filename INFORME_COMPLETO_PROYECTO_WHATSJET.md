# INFORME COMPLETO - WHATSJET SAAS
## Análisis Exhaustivo del Proyecto para Reingeniería

---

## TABLA DE CONTENIDOS

1. [Qué es el Proyecto](#1-qué-es-el-proyecto)
2. [Módulos Principales](#2-módulos-principales-del-sistema)
3. [Base de Datos](#3-base-de-datos-28-modelos)
4. [Integraciones Externas](#4-integraciones-externas)
5. [Seguridad](#5-seguridad)
6. [Qué Hace el Sistema](#6-qué-hace-el-sistema)
7. [Qué No Hace el Sistema](#7-qué-no-hace-el-sistema)
8. [Arquitectura Técnica](#8-arquitectura-técnica)
9. [Estructura de Archivos](#9-estructura-de-archivos-clave)
10. [Puntos para Reingeniería](#10-para-reingeniería-puntos-clave)

---

## 1. QUÉ ES EL PROYECTO

**WhatsJet** es una plataforma **SaaS Multi-tenant** para gestión de WhatsApp Business API. Permite a empresas (vendors) gestionar sus comunicaciones por WhatsApp a través de una interfaz web completa.

### Tecnología Base
- **Framework**: Laravel 12.0 (PHP 8.2+)
- **Arquitectura**: MVC con Services Layer
- **Base de datos**: MySQL 8.0+ / PostgreSQL 10+ / SQLite
- **Tipo**: Software as a Service (SaaS)

### Stack Tecnológico Principal

| Componente | Versión/Descripción |
|------------|-------------------|
| Laravel Framework | ^12.0 |
| PHP | 8.2+ |
| Laravel Cashier | ^15.7.0 (Stripe pagos) |
| Laravel Socialite | ^5.21.0 (Login social) |
| Guzzle HTTP | ^7.9 (Cliente HTTP) |
| OpenAI PHP | ^0.14.0 (Integración OpenAI) |
| Pusher PHP | ^7.2 (WebSockets) |
| Razorpay | ^2.9 (Pagos India) |
| Yoomoney | ^3.9 (Pagos Rusia) |
| DomPDF | 3.1.0 (PDF) |
| QR Code | ^5.0 (Códigos QR) |
| Intervention Image | ^3.11.3 (Imágenes) |
| Spout | 3.3.0 (Excel) |
| Predis | ^3.0 (Redis) |
| Gettext | ^5.7.3 (Traducciones) |

### Estructura de Directorios
```
/app
├── Console/          # Comandos Artisan
├── Core/             # Motor base del sistema
├── Events/           # Eventos de Laravel
├── Exceptions/       # Manejo de excepciones
├── Helpers/          # Funciones helper globales
├── Http/
│   ├── Controllers/  # Controladores (MVC)
│   ├── Middleware/   # Middleware de rutas
│   └── Requests/     # Validaciones de formularios
├── Jobs/             # Trabajos en cola (Queue)
├── Libraries/        # Librerías personalizadas
├── Models/           # Modelos Eloquent
├── Providers/        # Service Providers
├── Repositories/     # Patrones Repository
├── Services/         # Lógica de negocio
├── Support/          # Clases de soporte
└── Traits/           # Traits reutilizables
/config               # Archivos de configuración
/database
├── factories/        # Factories para testing
├── migrations/       # Migraciones de BD
└── seeders/          # Seeders de datos
/lang                 # Archivos de idioma
/public               # Acceso web público
/resources
├── js/               # Assets JavaScript
├── css/              # Assets CSS
└── views/            # Plantillas Blade
/routes               # Definición de rutas
```

---

## 2. MÓDULOS PRINCIPALES DEL SISTEMA

### A. SISTEMA DE USUARIOS Y ROLES

#### Tipos de Usuario

| Rol ID | Nombre | Descripción | Acceso |
|--------|--------|-------------|--------|
| 1 | SuperAdmin | Administrador del sistema | Consola Central |
| 2 | Vendor Admin | Dueño de cuenta vendor | Consola Vendor |
| 3 | Team Member | Miembro del equipo vendor | Consola Vendor (limitado) |

#### Modelo: User (`users`)
**Campos principales:**
- `_id`, `_uid` - Identificadores
- `username`, `first_name`, `last_name`
- `email`, `password`
- `mobile_number`
- `user_roles__id` - Rol del usuario
- `vendors__id` - Vendor asociado
- `status` - Estado (1=activo)
- `timezone` - Zona horaria
- `countries__id` - País
- `preferred_locale` - Idioma preferido
- `email_verified_at` - Verificación de email
- `remember_token`

**Relaciones:**
- BelongsTo Vendor, Role
- HasOne VendorUser

**Características:**
- Usa trait `Billable` (Cashier para Stripe)
- MustVerifyEmail
- CanResetPassword
- Appends: `full_name`

#### Funcionalidades de Autenticación

1. **Registro de usuarios**
   - Verificación de email (opcional)
   - Asignación de rol por defecto
   - Creación de vendor si es Vendor Admin

2. **Login/Logout**
   - Sesión de Laravel
   - Remember me
   - Registro de login logs

3. **Recuperación de contraseña**
   - Token de 48 horas de validez
   - Email de recuperación
   - Reset de password

4. **Login social**
   - Facebook (Laravel Socialite)
   - Google (Laravel Socialite)

5. **Impersonación**
   - SuperAdmin puede login como Vendor
   - Vendor Admin puede login como Team Member
   - Logout seguro de impersonación

#### Modelo: LoginLog (`login_logs`)
**Campos:**
- `users__id`
- `ip_address`
- `user_agent`
- `logged_in_at`
- `logged_out_at`

---

### B. SISTEMA WHATSAPP (CORE DEL PROYECTO)

#### 1. Chat Individual

**Funcionalidades:**
- Conversaciones en tiempo real
- Envío de múltiples tipos de contenido
- Asignación de agentes
- Etiquetas personalizadas
- Notas en chat
- Historial completo
- Contador de mensajes no leídos

**Tipos de mensaje soportados:**
- `text` - Mensajes de texto
- `image` - Imágenes
- `video` - Videos
- `document` - Documentos (PDF, DOC, etc.)
- `audio` - Archivos de audio
- `template` - Plantillas de WhatsApp
- `interactive` - Mensajes interactivos (buttons, lists)

**Modelo: WhatsAppMessageLog**
**Campos:**
- `_id`, `_uid`
- `vendors__id`, `contacts__id`
- `message_type` - Tipo de mensaje
- `message_content` - Contenido
- `status` - sent, delivered, read, failed
- `messaged_at` - Fecha de envío
- `is_incoming_message` - Boolean
- `wa_message_id` - ID de WhatsApp
- `__data` - JSON adicional

**Rutas principales del chat:**
```
GET  /vendor-console/whatsapp/contact/chat/{contactUid?}
GET  /vendor-console/whatsapp/contact/contacts-data/{contactUid?}
GET  /vendor-console/whatsapp/contact/chat-data/{contactUid}/{way?}
POST /vendor-console/whatsapp/contact/chat/send
POST /vendor-console/whatsapp/contact/chat/assign-user
POST /vendor-console/whatsapp/contact/chat/assign-labels
POST /vendor-console/whatsapp/contact/chat/update-notes
GET  /vendor-console/whatsapp/contact/labels/{contactUid}
POST /vendor-console/whatsapp/contact/create-label
POST /vendor-console/whatsapp/contact/chat/edit-label
POST /vendor-console/whatsapp/contact/chat/delete-label/{labelUid}
GET  /vendor-console/whatsapp/contact/chat/prepare-send-media/{mediaType?}
POST /vendor-console/whatsapp/contact/chat/send-media
POST /vendor-console/whatsapp/contact/chat/clear-history/{contactUid}
GET  /vendor-console/whatsapp/chat/unread-count
```

#### 2. Plantillas (Templates)

**Modelo: WhatsAppTemplate**
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `name` - Nombre del template
- `status` - Activo/inactivo
- `category` - Marketing, Utility, Authentication
- `language` - Código de idioma
- `__data` - JSON con estructura del template

**Funcionalidades:**
- Sincronización con Meta Business Suite
- Creación de templates
- Edición de templates existentes
- Vista previa antes de enviar
- Múltiples idiomas
- Categorías: Marketing, Utility, Authentication

**Rutas:**
```
GET  /vendor-console/whatsapp/templates
GET  /vendor-console/whatsapp/templates/list-data
POST /vendor-console/whatsapp/templates/sync
POST /vendor-console/whatsapp/templates/delete/{whatsappTemplateUid}
GET  /vendor-console/whatsapp/templates/create
POST /vendor-console/whatsapp/templates/create-process
GET  /vendor-console/whatsapp/templates/update/{templateUid}
POST /vendor-console/whatsapp/templates/update-process
```

**Servicio: WhatsAppTemplateService**
- CRUD de plantillas
- Sincronización con Meta
- Validación de templates
- Gestión de componentes (header, body, footer, buttons)

#### 3. Campañas Masivas

**Modelo: Campaign**
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `title` - Nombre de la campaña
- `status` - 1=Active, 2=Scheduled, 3=Processing, 4=Completed, 5=Archived
- `campaign_type` - Tipo de campaña
- `scheduled_at` - Fecha programada
- `started_at` - Fecha de inicio
- `completed_at` - Fecha de finalización
- `__data` - JSON adicional

**Modelo: CampaignGroup**
- Tabla pivote entre campañas y grupos de contactos
- Define qué grupos reciben la campaña

**Modelo: WhatsAppMessageQueue**
**Campos:**
- `_id`, `_uid`
- `vendors__id`, `campaigns__id`, `contacts__id`
- `message_type`
- `message_content`
- `status`:
  - 1 = In Queue
  - 2 = Failed
  - 3 = Processing
  - 4 = Processed
  - 5 = Expired
  - 6 = Processed but Response Awaited
  - 7 = Aborted
- `__data` - JSON adicional

**Funcionalidades:**
- Creación de campañas
- Programación de envíos
- Procesamiento de colas
- Seguimiento de estadísticas
- Reencolado de mensajes fallidos
- Exportación de reportes
- Archivado de campañas

**Rutas:**
```
GET  /vendor-console/whatsapp/campaign
GET  /vendor-console/whatsapp/campaign/{status}/list-data
GET  /vendor-console/whatsapp/campaign/new
POST /vendor-console/whatsapp/campaign/schedule
GET  /vendor-console/whatsapp/campaign/status/{campaignUid}/view/{pageType?}
GET  /vendor-console/whatsapp/campaign/queue/{campaignUid}
GET  /vendor-console/whatsapp/campaign/executed/{campaignUid}
GET  /vendor-console/whatsapp/campaign/expired/{campaignUid}
POST /vendor-console/whatsapp/campaign/requeue/{campaignUid}
POST /vendor-console/whatsapp/campaign/{campaignIdOrUid}/delete-process
POST /vendor-console/whatsapp/campaign/{campaignIdOrUid}/archive-process
POST /vendor-console/whatsapp/campaign/{campaignIdOrUid}/unarchive-process
GET  /vendor-console/whatsapp/campaign/campaign-report/{campaignUid}
GET  /vendor-console/whatsapp/campaign/campaign-queue-log-report/{campaignUid}
GET  /vendor-console/whatsapp/campaign/campaign-expired-log-report/{campaignUid}
```

**Servicio: CampaignService**
- Creación y programación
- Procesamiento de colas
- Gestión de estados
- Reportes y estadísticas
- Reencolado de fallidos

#### 4. Webhooks de WhatsApp

**Modelo: WhatsAppWebhook**
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `webhook_type` - Tipo de evento
- `__data` - JSON con datos del webhook
- `created_at`

**Ruta:**
```
POST /whatsapp-webhook/{vendorUid}
```

**Eventos manejados:**
- Mensajes entrantes
- Actualización de estado (sent → delivered → read)
- Mensajes fallidos
- Eventos de cuenta
- Sincronización de contactos (SMB)

**Servicio: WhatsAppConnectApiService**
- Conexión con Meta Graph API v23.0
- Registro de webhooks
- Health checks
- Embedded Signup

---

### C. SISTEMA DE BOTS

#### 1. Bot Replies (Bots Simples)

**Modelo: BotReply**
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `keyword` - Palabra clave o trigger
- `reply_message` - Respuesta
- `status` - Activo/inactivo
- `__data` - JSON adicional

**Tipos de Triggers:**
| Trigger | Descripción |
|---------|-------------|
| `welcome` | Mensaje de bienvenida automático |
| `is` | Coincidencia exacta con el mensaje |
| `starts_with` | El mensaje comienza con |
| `ends_with` | El mensaje termina con |
| `contains_word` | Contiene la palabra completa |
| `contains` | Contiene el texto |
| `stop_promotional` | Detener mensajes promocionales |
| `start_promotional` | Iniciar mensajes promocionales |
| `start_ai_bot` | Activar chatbot IA |
| `stop_ai_bot` | Desactivar chatbot IA |

**Tipos de Respuesta:**
- Texto simple
- Media (imagen, video, documento)
- Interactive (buttons, lists)
- Template
- Flow (flujo simple)

**Rutas:**
```
GET  /vendor-console/bot-replies
GET  /vendor-console/bot-replies/list-data
POST /vendor-console/bot-replies/{botReplyIdOrUid}/delete-process
POST /vendor-console/bot-replies/{botReplyIdOrUid}/duplicate-process
POST /vendor-console/bot-replies/add-process
GET  /vendor-console/bot-replies/{botReplyIdOrUid}/get-update-data
POST /vendor-console/bot-replies/update-process
GET  /vendor-console/bot-replies/{contactIdOrUid}/all-active-bots
GET  /vendor-console/bot-replies/{botIdOrUid}/{contactIdOrUid}/bot-preview
POST /vendor-console/bot-replies/quick-reply-process
```

**Servicio: BotReplyService**
- Gestión de bots simples
- Procesamiento de triggers
- Respuestas de media
- Templates en bots
- Flujos simples

#### 2. Bot Flows (Flujos Conversacionales)

**Modelo: BotFlow**
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `title` - Nombre del flujo
- `status` - Activo/inactivo
- `__data` - JSON con estructura del flujo (nodos y conexiones)

**Estructura del Flujo:**
- Nodos: Puntos de decisión o acción
- Conexiones: Flechas entre nodos
- Condiciones: Lógica de bifurcación
- Acciones: Respuestas, saltos, etc.

**Rutas:**
```
GET  /vendor-console/bot-replies/bot-flows
GET  /vendor-console/bot-replies/bot-flows/list-data
POST /vendor-console/bot-replies/bot-flows/{botFlowIdOrUid}/delete-process
POST /vendor-console/bot-replies/bot-flows/add-process
GET  /vendor-console/bot-replies/bot-flows/{botFlowIdOrUid}/get-update-data
POST /vendor-console/bot-replies/bot-flows/update-process
GET  /vendor-console/bot-replies/bot-flows/builder/flow/{botFlowIdOrUid}
POST /vendor-console/bot-replies/bot-flows/builder/update-flow-data-process
```

**Editor Visual:**
- Interfaz drag & drop
- Nodos conectables
- Vista previa del flujo
- Testing de flujo

**Servicio: BotFlowService**
- Creación de flujos
- Gestión de nodos
- Lógica condicional
- Ejecución de flujos

#### 3. AI Chatbot (OpenAI)

**Integración con OpenAI:**
- GPT-4 y GPT-3.5 para chat
- text-embedding-3-small para embeddings

**Funcionalidades:**
- Chatbots inteligentes
- Contexto de conversación
- Personalización por vendor
- Entrenamiento con datos del negocio
- Búsqueda semántica
- Similitud coseno

**Configuración por vendor:**
- OpenAI API Key
- Organization ID
- Datos de entrenamiento (input y embedded)
- System prompt personalizable

**Rutas de configuración:**
```
POST /vendor-console/settings - OpenAI settings
```

**Servicio: OpenAiService**
- Chat completions
- Embeddings vectoriales
- División de datos en chunks
- Almacenamiento de embeddings
- Búsqueda semántica
- Similitud coseno

**Uso en Contactos:**
- Campo `disable_ai_bot` en Contact
- Toggle para activar/desactivar IA por contacto
- Respuesta automática cuando está activo

---

### D. GESTIÓN DE CONTACTOS

#### 1. Contactos

**Modelo: Contact**
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `wa_id` - ID de WhatsApp
- `phone_number` - Número de teléfono
- `profile_pic_url` - Foto de perfil
- `first_name`, `last_name`
- `email`
- `status` - Estado
- `messaged_at` - Último mensaje
- `unread_messages_count` - No leídos
- `disable_ai_bot` - Desactivar IA
- `assigned_users__id` - Agente asignado
- `countries__id` - País

**Relaciones:**
- BelongsTo Vendor, User (assigned), Country
- HasMany MessageLogs, CustomFieldValues
- BelongsToMany Groups

**Appends:**
- `full_name`
- `name_initials`

**Funcionalidades:**
- CRUD completo
- Importación CSV/XLSX
- Exportación en múltiples formatos
- Bloqueo/desbloqueo
- Asignación de agente
- Asignación de etiquetas
- Asignación de grupos

**Rutas:**
```
GET  /vendor-console/contacts/list/{groupUid?}
GET  /vendor-console/contacts/list-data/{groupUid?}
POST /vendor-console/contacts/{contactIdOrUid}/delete-process
POST /vendor-console/contacts/{contactIdOrUid}/{groupUid}/remove-process
POST /vendor-console/contacts/delete-selected-process
POST /vendor-console/contacts/process-delete-all
POST /vendor-console/contacts/assign-groups-selected-process
POST /vendor-console/contacts/add-process
GET  /vendor-console/contacts/{contactIdOrUid}/get-update-data
POST /vendor-console/contacts/update-process
POST /vendor-console/contacts/{contactIdOrUid}/toggle-ai-bot
GET  /vendor-console/contacts/export/{exportType?}/{fileType?}
POST /vendor-console/contacts/import
POST /vendor-console/contacts/abort-import
POST /vendor-console/contacts/{contactIdOrUid}/block-process
POST /vendor-console/contacts/{contactIdOrUid}/unblock-process
```

**Servicio: ContactService**
- Validación de números
- Detección de países
- Importación/Exportación
- Gestión de contactos

#### 2. Grupos de Contactos

**Modelo: ContactGroup**
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `title` - Nombre del grupo
- `status` - Active, Archived

**Modelo: GroupContact**
- Tabla pivote entre Contacts y ContactGroups

**Funcionalidades:**
- Segmentación de contactos
- Asignación masiva
- Archivado de grupos
- Múltiples grupos por contacto

**Rutas:**
```
GET  /vendor-console/contacts/groups
GET  /vendor-console/contacts/groups/{status?}/list-data
POST /vendor-console/contacts/groups/{contactGroupIdOrUid}/delete-process
POST /vendor-console/contacts/groups/delete-selected-process
POST /vendor-console/contacts/groups/archive-selected-process
POST /vendor-console/contacts/groups/unarchive-selected-process
POST /vendor-console/contacts/groups/{contactGroupIdOrUid}/archive-process
POST /vendor-console/contacts/groups/{contactGroupIdOrUid}/unarchive-process
POST /vendor-console/contacts/groups/add-process
GET  /vendor-console/contacts/groups/{contactGroupIdOrUid}/get-update-data
POST /vendor-console/contacts/groups/update-process
```

**Servicio: ContactGroupService**
- CRUD de grupos
- Segmentación
- Asignación masiva
- Archivado

#### 3. Campos Personalizados

**Modelo: ContactCustomField**
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `input_name` - Nombre del campo
- `title` - Título visible
- `input_type` - Tipo de input
- `status` - Activo/inactivo

**Tipos de campo:**
- `text` - Texto simple
- `number` - Numérico
- `email` - Email
- `url` - URL
- `date` - Fecha
- `time` - Hora
- `datetime-local` - Fecha y hora

**Modelo: ContactCustomFieldValue**
**Campos:**
- `contacts__id`
- `contact_custom_fields__id`
- `value` - Valor del campo

**Rutas:**
```
GET  /vendor-console/contacts/custom-fields
GET  /vendor-console/contacts/custom-fields/list-data
POST /vendor-console/contacts/custom-fields/{contactCustomFieldIdOrUid}/delete-process
POST /vendor-console/contacts/custom-fields/add-process
GET  /vendor-console/contacts/custom-fields/{contactCustomFieldIdOrUid}/get-update-data
POST /vendor-console/contacts/custom-fields/update-process
```

**Servicio: ContactCustomFieldService**
- CRUD de campos
- Validaciones
- Gestión de valores

---

### E. SISTEMA DE SUSCRIPCIONES

#### Planes Configurables

**Archivo:** `config/lw-plans.php`

| Feature | Free | Standard | Premium | Ultimate |
|---------|------|----------|---------|----------|
| Contactos | 2 | 5 | 15 | ∞ |
| Campañas/mes | 10 | 10 | 10 | ∞ |
| Bot Replies | 10 | 10 | 10 | ∞ |
| Bot Flows | 5 | 5 | 5 | ∞ |
| Custom Fields | 2 | 5 | 10 | ∞ |
| System Users | 0 | 5 | 10 | ∞ |
| AI Chat Bot | ✓ | ✓ | ✓ | ✓ |
| API Access | ✓ | ✓ | ✓ | ✓ |
| **Precio Mensual** | - | $10 | $20 | $30 |
| **Precio Anual** | - | $100 | $199 | $299 |

#### Modelo: Subscription
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `plan_id` - ID del plan
- `status` - active, cancelled, pending, initiated
- `starts_at`, `ends_at`
- `stripe_id` - ID de Stripe
- `stripe_status` - Estado en Stripe

**Relaciones:**
- BelongsTo Vendor

#### Modelo: ManualSubscription
**Campos:**
- `_id`, `_uid`
- `vendors__id`
- `plan_id`
- `status`
- `subscription_method` - auto (Stripe) o manual
- `amount`
- `currency`
- `starts_at`, `ends_at`
- `__data` - JSON adicional

#### Métodos de Pago

**1. Stripe (Automático Recurrente)**
- Paquete: Laravel Cashier v15.7.0
- Modelo: `Vendor` usa trait `Billable`
- Webhook: `/stripe/webhook`
- Características:
  - Cargo automático mensual/anual
  - Portal de facturación
  - Reintentos de pago automáticos
  - Facturas PDF
  - Prorrateo de cambios de plan

**2. PayPal (Manual)**
- Checkout manual
- Captura de order
- Webhook para confirmación

**3. Razorpay (India)**
- Checkout manual
- Webhook: `/razorpay/order-payment-razorpay-webhook`

**4. Paystack (Nigeria)**
- Verificación de referencia
- Webhook: `/paystack/paystack-webhook-order-payment`

**5. Yoomoney (Rusia)**
- Checkout y captura
- Webhook: `/yoomoney/yoomoney-webhook-order-payment`

**6. UPI (India)**
- Generación de QR
- Pago mediante app UPI

#### Rutas de Suscripción (Vendor)
```
GET  /vendor-console/subscription
GET  /vendor-console/subscription/cancel
GET  /vendor-console/subscription/resume
GET  /vendor-console/subscription/billing-portal
GET  /vendor-console/subscription/download-invoice/{invoice}
POST /vendor-console/subscription/create
POST /vendor-console/subscription/change-plan
POST /vendor-console/subscription/proceed-to-pay
POST /vendor-console/subscription/manual-pay/delete-request
POST /vendor-console/subscription/manual-pay/enter-payment-details
GET  /vendor-console/subscription/manual-pay/upi-payment-request-qr
```

#### Rutas de Pasarelas
```
POST /paypal/capture-paypal-order
POST /razorpay/checkout
GET  /paystack-verify/{reference}
GET  /yoomoney/checkout/{manualSubscriptionUid}
GET  /yoomoney/capture-payment/{manualSubscriptionUid}
GET  /{txnId}/payment-success
```

#### Rutas de Suscripción (SuperAdmin)
```
GET  /central-console/subscriptions
POST /central-console/subscriptions/delete-subscription-entries
GET  /central-console/subscription-list
GET  /central-console/manual-subscriptions
POST /central-console/manual-subscriptions/selected-plan-details
GET  /central-console/manual-subscriptions/list-data/{vendorUid?}
POST /central-console/manual-subscriptions/{manualSubscriptionIdOrUid}/delete-process
POST /central-console/manual-subscriptions/add-process
GET  /central-console/manual-subscriptions/{manualSubscriptionIdOrUid}/get-update-data
POST /central-console/manual-subscriptions/update-process
POST /central-console/subscription-list/cancel-and-discard/{vendorUid}
GET  /central-console/subscription-plans
POST /central-console/subscription-plans/add
GET  /central-console/subscription-plans/delete/{planId}
POST /central-console/create-stripe-webhook
```

**Servicio: SubscriptionService**
- Gestión de suscripciones Stripe
- Planes y precios
- Actualización de planes
- Cancelación/Reactivación
- Portal de facturación

**Servicio: ManualSubscriptionService**
- Pagos manuales/offline
- Múltiples pasarelas
- Generación de QR UPI
- Gestión de transacciones
- Webhooks de pago

---

### F. CONFIGURACIÓN Y SETTINGS

#### Por Vendor

**Modelo: VendorSettings**
- Almacenamiento dinámico de configuraciones
- Campos definidos en `config/__vendor-settings.php`

**Categorías de configuración:**
- WhatsApp Cloud API setup
- OpenAI configuration
- Bot timing settings
- AI bot settings
- General settings

**Rutas:**
```
GET  /vendor-console/settings/{pageType?}
POST /vendor-console/settings
POST /vendor-console/settings-basic
GET  /disable-sound-notifications-for-message
POST /vendor-console/upload/{uploadItem}
```

#### Global (SuperAdmin)

**Modelo: Configuration**
- Configuraciones globales del sistema
- Campos definidos en `config/__settings.php`

**Categorías:**
- General settings
- User settings
- Currency settings
- UPI payment settings

**Rutas:**
```
GET  /central-console/configuration/{pageType}
POST /central-console/configuration/{pageType}/process-configuration-store
POST /central-console/configuration/operations/optimize
POST /central-console/configuration/operations/optimize-clear
```

**Media (logos, favicons):**
```
POST /central-console/upload-logo
POST /central-console/upload-dark-theme-logo
POST /central-console/upload-small-logo
POST /central-console/upload-dark-theme-small-logo
POST /central-console/upload-favicon
POST /central-console/upload-dark-theme-favicon
```

**Servicio: VendorSettingsService**
- Configuraciones específicas por vendor
- WhatsApp Cloud API setup
- OpenAI configuration
- Bot settings
- General settings

---

### G. SISTEMA DE TRADUCCIONES

**Modelo:** No hay modelo específico, usa archivos Gettext

**Funcionalidades:**
- Multi-idioma completo
- Sistema Gettext (PO/MO files)
- Auto-traducción con OpenAI/DeepL
- Escaneo de cadenas traducibles
- Importación/Exportación

**Rutas:**
```
GET  /central-console/translations
POST /central-console/translations/process-language-store
POST /central-console/translations/process-language-update
POST /central-console/translations/{languageId}/process-language-delete
GET  /central-console/translations/language/{languageId}/{languageType?}
GET  /central-console/translations/scan/{languageId}/{preventReload?}
POST /central-console/translations/update/{languageType?}
GET  /central-console/translations/export/{languageId}
POST /central-console/translations/import/{languageId}
POST /central-console/translations/auto-translate/{serviceId}/{languageId}
POST /central-console/translations/auto-translate-all/{serviceId}
```

**Helper:**
```php
__tr($key, $replace = []) // Traducir cadena
```

**Servicio: TranslationService**
- Gestión de idiomas
- Importación/Exportación PO files
- Auto-traducción
- Escaneo de cadenas
- Gettext integration

---

### H. CMS DE PÁGINAS

**Modelo: Page**
**Campos:**
- `_id`, `_uid`
- `title`
- `slug`
- `content`
- `status`

**Funcionalidades:**
- Creación de páginas dinámicas
- Contenido HTML
- Páginas públicas
- Previsualización

**Rutas:**
```
GET  /central-console/pages
GET  /central-console/pages/list-data
POST /central-console/pages/{pageIdOrUid}/delete-process
POST /central-console/pages/add-process
GET  /central-console/pages/{pageIdOrUid}/get-update-data
POST /central-console/pages/update-process
GET  /page/{pageUId}/{slug}
```

**Servicio: PageService**
- CRUD de páginas
- Gestión de contenido
- Publicación

---

### I. DASHBOARD Y ANALYTICS

**Funcionalidades:**
- Estadísticas generales
- Métricas de uso
- Gráficos de actividad
- Contador de mensajes
- Estadísticas de campañas

**Rutas:**
```
GET  /vendor-console/
POST /vendor-console/dashboard-stats-filter-data
GET  /central-console/
GET  /central-console/{vendorIdOrUid}/dashboard
```

**Servicio: DashboardService**
- Estadísticas generales
- Métricas de uso
- Datos de gráficos

---

## 3. BASE DE DATOS (28 MODELOS)

### A. Sistema de Usuarios y Autenticación

| Modelo | Tabla | Descripción |
|--------|-------|-------------|
| User | users | Usuarios del sistema |
| Role | user_roles | Roles (SuperAdmin, Vendor, Team) |
| VendorUser | vendor_users | Pivote Vendor-User |
| LoginLog | login_logs | Registro de sesiones |

### B. Sistema Multi-tenant (Vendors)

| Modelo | Tabla | Descripción |
|--------|-------|-------------|
| Vendor | vendors | Cuentas vendor (usa Billable) |
| VendorSettings | vendor_settings | Configuraciones por vendor |

### C. Gestión de Contactos

| Modelo | Tabla | Descripción |
|--------|-------|-------------|
| Contact | contacts | Contactos de WhatsApp |
| ContactGroup | contact_groups | Grupos de contactos |
| ContactCustomField | contact_custom_fields | Campos personalizados |
| ContactCustomFieldValue | contact_custom_field_values | Valores de campos personalizados |
| ContactLabel | contact_labels | Etiquetas de contactos |
| GroupContact | group_contacts | Pivote Contact-Group |
| Country | countries | Catálogo de países |

### D. Sistema de WhatsApp

| Modelo | Tabla | Descripción |
|--------|-------|-------------|
| WhatsAppMessageLog | whatsapp_message_logs | Historial de mensajes |
| WhatsAppMessageQueue | whatsapp_message_queue | Cola de campañas |
| WhatsAppTemplate | whatsapp_templates | Plantillas de WhatsApp |
| WhatsAppWebhook | whatsapp_webhooks | Registro de webhooks |

### E. Sistema de Campañas

| Modelo | Tabla | Descripción |
|--------|-------|-------------|
| Campaign | campaigns | Campañas masivas |
| CampaignGroup | campaign_groups | Pivote Campaign-Group |

### F. Sistema de Bots

| Modelo | Tabla | Descripción |
|--------|-------|-------------|
| BotReply | bot_replies | Bots simples |
| BotFlow | bot_flows | Flujos conversacionales |

### G. Sistema de Suscripciones

| Modelo | Tabla | Descripción |
|--------|-------|-------------|
| Subscription | subscriptions | Suscripciones Stripe |
| ManualSubscription | manual_subscriptions | Pagos manuales |

### H. Sistema de Contenido

| Modelo | Tabla | Descripción |
|--------|-------|-------------|
| Page | pages | Páginas CMS |
| ActivityLog | activity_logs | Registro de actividad |

### I. Configuración del Sistema

| Modelo | Tabla | Descripción |
|--------|-------|-------------|
| Configuration | configurations | Configuraciones globales |
| Label | labels | Etiquetas genéricas |
| Model | (base) | Modelo base |

---

## 4. INTEGRACIONES EXTERNAS

### A. WhatsApp Business API (Meta Graph API)

**API Endpoint:** `https://graph.facebook.com/v23.0/`

**Servicios principales:**
- WhatsAppService - Cliente principal
- WhatsAppConnectApiService - Conexión inicial

**Funcionalidades:**
- Envío de mensajes (texto, media, templates, interactive)
- Embedded Signup (integración con Facebook Login)
- Gestión de plantillas
- Webhooks
- Múltiples números de teléfono

**Configuración requerida:**
- WhatsApp Business Account ID (WABA_ID)
- Phone Number ID
- Access Token
- Webhook URL
- Verify Token (SHA1 de vendor UID)

### B. OpenAI API

**Modelos soportados:**
- GPT-4 y GPT-3.5 para chat
- text-embedding-3-small para embeddings

**Funcionalidades:**
- Chatbots inteligentes
- Embeddings vectoriales
- Búsqueda semántica
- Auto-traducción

**Configuración por vendor:**
- OpenAI API Key
- Organization ID
- Datos de entrenamiento

### C. Pasarelas de Pago

| Servicio | Uso | Webhook |
|----------|-----|---------|
| Stripe (Cashier) | Suscripciones automáticas | /stripe/webhook |
| PayPal | Pagos manuales | IPN |
| Razorpay | Pagos India | /razorpay/order-payment-razorpay-webhook |
| Paystack | Pagos Nigeria | /paystack/paystack-webhook-order-payment |
| Yoomoney | Pagos Rusia | /yoomoney/yoomoney-webhook-order-payment |
| UPI | Pagos India (QR) | - |

### D. Servicios de Storage

**1. Amazon S3**
- Paquete: League Flysystem AWS S3 v3
- Almacenamiento de media

**2. Local Storage**
- Sistema de archivos local

### E. Servicios de Email

**Proveedores soportados:**
- SMTP
- SparkPost
- Mailgun

### F. Servicios de Traducción

**1. Gettext**
- Paquete: gettext/gettext v5.7.3
- Archivos PO/MO

**2. OpenAI**
- Auto-traducción
- Traducción masiva

### G. Otros Servicios

| Servicio | Uso |
|----------|-----|
| Redis | Caché, sesiones, colas |
| Pusher | Real-time websockets |
| Facebook Socialite | Login social |
| Google Socialite | Login social |
| libphonenumber | Validación de teléfonos |
| laravel-disposable-email | Validación de emails |

---

## 5. SEGURIDAD

### Medidas de Seguridad Implementadas

| Medida | Descripción |
|--------|-------------|
| CSRF Protection | Verificación de tokens en formularios |
| XSS Protection | Escaping automático de output Blade |
| SQL Injection | Eloquent ORM con prepared statements |
| Password Hashing | bcrypt/argon2 |
| Encryption | Laravel Encryption (AES-256-CBC) |
| HTTPS | Forzado en producción |
| Rate Limiting | Throttle de API |
| Input Validation | Form Request Validation |
| File Upload | Validación de tipos y tamaños |
| API Authentication | Token-based |
| Role-based Access Control | Middleware por rol |
| Soft Deletes | Protección de datos |

### Middleware de Seguridad

**1. Authenticate**
```php
// app/Http/Middleware/Authenticate.php
- Verifica si el usuario está logueado
- Redirige al login si no está autenticado
```

**2. CentralAccessCheckpost**
```php
- Solo permite acceso a SuperAdmin
- Verifica: hasCentralAccess()
- Protege modo demo
- Bloquea operaciones destructivas en demo
```

**3. VendorAccessCheckpost**
```php
- Verifica estatus del vendor y usuario
- Requiere cuentas activas (status = 1)
- Permite impersonación por superadmin
```

**4. ApiVendorAccessCheckpost**
```php
- Autenticación para API externa
- Valida token de API del vendor
```

**5. AppApiAuthenticateMiddleware**
```php
- Autenticación para app móvil
- Token-based authentication
```

**6. VerifyCsrfToken**
```php
- Protección CSRF
- Excepciones para webhooks
```

### Excepciones CSRF
```php
// VerifyCsrfToken.php
$except = [
    'whatsapp-webhook/*',
    'stripe/webhook',
    'razorpay/*',
    'paystack/*',
    'yoomoney/*',
];
```

### Headers de Seguridad
- X-Frame-Options
- X-XSS-Protection
- X-Content-Type-Options
- Strict-Transport-Security
- Content-Security-Policy

### Helpers de Seguridad
```php
isLoggedIn()              // Usuario autenticado
getUserId()               // ID del usuario actual
hasCentralAccess()        // Es SuperAdmin
hasVendorAccess()         // Es Vendor Admin
isDemo()                  // Modo demo activado
```

---

## 6. QUÉ HACE EL SISTEMA

### Funcionalidades Implementadas (✅)

| # | Funcionalidad | Descripción |
|---|---------------|-------------|
| 1 | ✅ Gestión de chats WhatsApp | Interfaz completa de mensajería en tiempo real |
| 2 | ✅ Envío de texto | Mensajes de texto simples |
| 3 | ✅ Envío de media | Imágenes, videos, documentos, audio |
| 4 | ✅ Plantillas de WhatsApp | Sincronizadas con Meta Business Suite |
| 5 | ✅ Mensajes interactivos | Buttons, lists, CTAs |
| 6 | ✅ Campañas masivas | Programación y envío a grupos |
| 7 | ✅ Cola de mensajes | Reintentos automáticos |
| 8 | ✅ Bots simples (triggers) | welcome, is, contains, etc. |
| 9 | ✅ Flujos conversacionales | Editor visual tipo diagrama de flujo |
| 10 | ✅ AI Chatbot | Integración con OpenAI GPT-4 |
| 11 | ✅ Gestión de contactos | CRUD completo |
| 12 | ✅ Importación de contactos | CSV/XLSX |
| 13 | ✅ Exportación de contactos | Múltiples formatos |
| 14 | ✅ Campos personalizados | text, number, email, url, date, time |
| 15 | ✅ Grupos de contactos | Segmentación |
| 16 | ✅ Etiquetas de chat | Labels personalizables |
| 17 | ✅ Asignación de agentes | Asignar contactos a usuarios |
| 18 | ✅ Multi-idioma | Sistema Gettext + auto-traducción |
| 19 | ✅ Suscripciones automáticas | Stripe con Cashier |
| 20 | ✅ Múltiples pasarelas de pago | PayPal, Razorpay, Paystack, Yoomoney |
| 21 | ✅ Roles y permisos | SuperAdmin, Vendor Admin, Team Member |
| 22 | ✅ API externa | Para integraciones de terceros |
| 23 | ✅ App móvil | Endpoints API para móvil |
| 24 | ✅ Analytics | Dashboard con estadísticas |
| 25 | ✅ Temas claro/oscuro | System, Dark, Light |
| 26 | ✅ Impersonación | Login como otro usuario |
| 27 | ✅ Activity logs | Registro de acciones |
| 28 | ✅ CMS de páginas | Páginas dinámicas |
| 29 | ✅ Modo demo | Protección de datos demo |
| 30 | ✅ Webhooks de WhatsApp | Recepción en tiempo real |
| 31 | ✅ Embedded Signup | Integración con Facebook |
| 32 | ✅ WebSockets | Chat en tiempo real con Pusher |
| 33 | ✅ Notas en chat | Notas privadas por contacto |
| 34 | ✅ Limpiar historial | Limpiar chat de contacto |
| 35 | ✅ Bloquear contactos | Bloqueo/desbloqueo |
| 36 | ✅ Multi-phone | Múltiples números de WhatsApp |
| 37 | ✅ Reportes de campañas | Exportación de logs |
| 38 | ✅ Archivar campañas | Archivado de campañas antiguas |
| 39 | ✅ Planes de suscripción | Free, Standard, Premium, Ultimate |
| 40 | ✅ Portal de facturación | Gestión de suscripciones Stripe |
| 41 | ✅ Facturas PDF | Descarga de facturas |
| 42 | ✅ Health checks | Estado de conexión WhatsApp |
| 43 | ✅ Business profile | Perfil de negocio WhatsApp |
| 44 | ✅ Two-step verification | Verificación 2 pasos |
| 45 | ✅ Login social | Facebook, Google |

---

## 7. QUÉ NO HACE EL SISTEMA

### Funcionalidades NO Implementadas (❌)

| # | Funcionalidad | Estado | Notas |
|---|---------------|--------|-------|
| 1 | ❌ Llamadas de WhatsApp | No implementado | Solo mensajes |
| 2 | ❌ Listas de difusión (Broadcast Lists) | No implementado | Las campañas son diferentes |
| 3 | ❌ Catálogo de productos | No implementado | Feature de WhatsApp Business |
| 4 | ❌ Stickers de WhatsApp | No implementado | Tipo de mensaje no incluido |
| 5 | ❌ Reacciones con emojis | No implementado | Feature de WhatsApp |
| 6 | ❌ Encuestas (Polls) | No implementado | Mensajes interactivos avanzados |
| 7 | ❌ Mensajes de ubicación | No implementado | Location messages |
| 8 | ❌ Edición de mensajes enviados | No implementado | Feature de WhatsApp |
| 9 | ❌ Chat en vivo con soporte | No implementado | Solo entre vendors y clientes |
| 10 | ❌ Sistema de tickets | No implementado | No hay sistema de tickets |
| 11 | ❌ WhatsApp Channel | No implementado | Feature de Meta |
| 12 | ❌ Métricas avanzadas de templates | No implementado | Estadísticas de plantillas |
| 13 | ❌ A/B testing de campañas | No implementado | No hay testing |
| 14 | ❌ Detección de spam | No implementado | No hay filtros antispam |
| 15 | ❌ Automatización de embudos de ventas | No implementado | No hay funnel automation |
| 16 | ❌ Integración con CRM populares | No implementado | Solo API genérica |
| 17 | ❌ Webhooks personalizados por vendor | No implementado | Solo webhooks del sistema |
| 18 | ❌ Multi-device WhatsApp | No implementado | Solo Cloud API |
| 19 | ❌ WhatsApp Communities | No implementado | Feature de Meta |
| 20 | ❌ Mentions en grupos | No implementado | @menciones |
| 21 | ❌ Citas de mensajes | No implementado | Reply con quote |
| 22 | ❌ Voice messages nativos | No implementado | Notas de voz |

---

## 8. ARQUITECTURA TÉCNICA

### Diagrama de Arquitectura

```
┌─────────────────────────────────────────────────────────────┐
│                        FRONTEND                             │
│  Blade Templates + Vanilla JS + CSS Framework Personalizado │
│  - Multi-idioma                                             │
│  - Temas (System/Dark/Light)                                │
│  - Responsive                                               │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────┴──────────────────────────────────────┐
│                    LARAVEL 12 MVC                           │
├─────────────────────────────────────────────────────────────┤
│  Controllers         │  Services        │  Models           │
│  - WhatsApp          │  - WhatsApp      │  - User           │
│  - Campaign          │  - Campaign      │  - Vendor         │
│  - Bot               │  - Bot           │  - Contact        │
│  - Contact           │  - Contact       │  - WhatsApp...    │
│  - Subscription      │  - Subscription  │  - Bot...         │
│  - Settings          │  - OpenAI        │                   │
│                      │  - Translation   │                   │
├─────────────────────────────────────────────────────────────┤
│  Middleware                                                  │
│  - Authenticate                                             │
│  - CentralAccessCheckpost                                   │
│  - VendorAccessCheckpost                                    │
│  - ApiVendorAccessCheckpost                                 │
├─────────────────────────────────────────────────────────────┤
│  Jobs (Queue)                                               │
│  - ProcessCampaignMessagesJob                               │
│  - ProcessMessageWebhookJob                                 │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────┴──────────────────────────────────────┐
│                   DATABASE LAYER                            │
│              MySQL / PostgreSQL / SQLite                    │
│  - 28 Modelos Eloquent                                      │
│  - Soft Deletes                                             │
│  - Relaciones                                               │
└──────────────────────┬──────────────────────────────────────┘
                       │
┌──────────────────────┴──────────────────────────────────────┐
│                  EXTERNAL SERVICES                          │
│  WhatsApp API │ OpenAI │ Stripe │ Pusher │ S3 │ Redis      │
│  PayPal │ Razorpay │ Paystack │ Yoomoney │ Socialite       │
└─────────────────────────────────────────────────────────────┘
```

### Servicios (21 detectados)

#### A. Servicios de Usuario
| Servicio | Tamaño | Descripción |
|----------|--------|-------------|
| AuthService | 13,455 bytes | Registro, login, recuperación |
| UserService | 14,434 bytes | Perfiles, CRUD, roles |

#### B. Servicios de WhatsApp
| Servicio | Tamaño | Descripción |
|----------|--------|-------------|
| WhatsAppService | 17,033 bytes | Envío de mensajes, webhooks |
| WhatsAppConnectApiService | 17,937 bytes | Conexión Meta API v23.0 |
| WhatsAppServiceService | 11,042 bytes | Configuración del servicio |
| WhatsAppTemplateService | 27,214 bytes | CRUD de plantillas |

#### C. Servicios de Campañas y Bots
| Servicio | Tamaño | Descripción |
|----------|--------|-------------|
| CampaignService | 45,483 bytes | Creación, programación, colas |
| BotReplyService | 36,545 bytes | Bots simples, triggers |
| BotFlowService | 16,111 bytes | Flujos conversacionales |

#### D. Servicios de Contactos
| Servicio | Tamaño | Descripción |
|----------|--------|-------------|
| ContactService | 8,126 bytes | CRUD, importación, exportación |
| ContactGroupService | 16,369 bytes | Grupos, segmentación |
| ContactCustomFieldService | 6,547 bytes | Campos personalizados |

#### E. Servicios de IA y Sistema
| Servicio | Tamaño | Descripción |
|----------|--------|-------------|
| OpenAiService | 12,895 bytes | GPT-4, embeddings |
| SubscriptionService | 18,085 bytes | Stripe Cashier |
| ManualSubscriptionService | 40,021 bytes | Pagos manuales |
| VendorService | 16,156 bytes | Gestión de vendors |
| VendorSettingsService | 28,654 bytes | Configuración vendor |
| MediaService | 9,349 bytes | Upload de archivos |
| DashboardService | 4,747 bytes | Estadísticas |
| TranslationService | 37,362 bytes | Multi-idioma |

### Patrones de Diseño Utilizados

1. **MVC (Model-View-Controller)**
   - Separación clara de responsabilidades

2. **Service Layer**
   - Lógica de negocio en servicios
   - Controllers delgados

3. **Repository Pattern** (Parcial)
   - Algunos modelos usan repositories

4. **Factory Pattern**
   - Database factories para testing

5. **Observer Pattern**
   - Eventos y listeners de Laravel

6. **Strategy Pattern**
   - Múltiples pasarelas de pago

7. **Middleware Pattern**
   - Filtros de petición/respuestas

---

## 9. ESTRUCTURA DE ARCHIVOS CLAVE

### Configuración Principal

```
/config
├── app.php                    # Configuración de la aplicación
├── auth.php                   # Configuración de autenticación
├── database.php               # Configuración de base de datos
├── __settings.php             # Configuraciones globales (53,359 bytes)
├── __vendor-settings.php      # Configuraciones por vendor (21,285 bytes)
├── __tech.php                 # Configuraciones técnicas (10,296 bytes)
├── lw-plans.php               # Definición de planes (6,257 bytes)
├── cashier.php                # Configuración Stripe Cashier
└── custom-tech-config.php     # Configuraciones personalizadas
```

### Rutas

```
/routes
├── web.php                    # 1320+ líneas de rutas web
├── api.php                    # Endpoints API
└── auth.php                   # Rutas de autenticación
```

### Estructura de Rutas Web

**Rutas Públicas:**
- `GET /` - Landing page
- `GET /console` - Redirección inteligente
- `GET /contact` - Formulario contacto
- `POST /contact-process` - Procesar formulario
- `GET /page/{pageUId}/{slug}` - Previsualizar página
- `GET /change-language/{localeID}` - Cambiar idioma
- `GET /change-theme/{themeID}` - Cambiar tema
- `GET /terms-and-policies/{contentName?}` - Términos
- `GET /whatsapp-qr/{vendorUid}/{phoneNumber}` - QR WhatsApp

**Consola Central (SuperAdmin):**
Prefijo: `/central-console`
- Vendors management
- Subscriptions
- Manual subscriptions
- Subscription plans
- Translations
- Configuration
- Pages
- Media upload
- Mobile app settings

**Consola Vendor (Cliente):**
Prefijo: `/vendor-console`
- Dashboard
- WhatsApp Chat
- WhatsApp Templates
- WhatsApp Campaigns
- WhatsApp Settings
- Bot Replies
- Bot Flows
- Contacts
- Contact Groups
- Custom Fields
- Users (Team Members)
- Subscription
- Settings

### Modelos

```
/app/Models
├── User.php                   # Usuario principal
├── Role.php                   # Roles de usuario
├── Vendor.php                 # Cuenta vendor (Billable)
├── VendorSettings.php         # Settings vendor
├── Contact.php                # Contactos WhatsApp
├── ContactGroup.php           # Grupos
├── ContactCustomField.php     # Campos personalizados
├── ContactCustomFieldValue.php # Valores de campos
├── WhatsAppMessageLog.php     # Historial mensajes
├── WhatsAppMessageQueue.php   # Cola de campañas
├── WhatsAppTemplate.php       # Plantillas
├── Campaign.php               # Campañas
├── CampaignGroup.php          # Pivote campaña-grupo
├── BotReply.php               # Bots simples
├── BotFlow.php                # Flujos conversacionales
├── Subscription.php           # Suscripciones Stripe
├── ManualSubscription.php     # Pagos manuales
├── Page.php                   # Páginas CMS
├── ActivityLog.php            # Logs de actividad
└── Configuration.php          # Configuración global
```

### Controladores

```
/app/Http/Controllers
├── Auth/
│   ├── AuthenticatedSessionController.php
│   ├── ConfirmablePasswordController.php
│   ├── EmailVerificationNotificationController.php
│   ├── EmailVerificationPromptController.php
│   ├── NewPasswordController.php
│   ├── PasswordController.php
│   ├── PasswordResetLinkController.php
│   └── RegisteredUserController.php
├── CentralConsole/
│   ├── DashboardController.php
│   ├── VendorController.php
│   ├── SubscriptionController.php
│   ├── ManualSubscriptionController.php
│   ├── SubscriptionPlanController.php
│   ├── TranslationController.php
│   ├── ConfigurationController.php
│   ├── PageController.php
│   └── MediaController.php
├── VendorConsole/
│   ├── DashboardController.php
│   ├── WhatsApp/
│   │   ├── ServiceController.php
│   │   ├── TemplateController.php
│   │   ├── CampaignController.php
│   │   └── ConnectApiController.php
│   ├── Bot/
│   │   ├── BotReplyController.php
│   │   └── BotFlowController.php
│   ├── Contact/
│   │   ├── ContactController.php
│   │   ├── ContactGroupController.php
│   │   └── ContactCustomFieldController.php
│   ├── UserController.php
│   ├── SubscriptionController.php
│   ├── SettingsController.php
│   └── MediaController.php
├── Api/
│   ├── VendorApiController.php
│   └── AppApiController.php
└── HomeController.php
```

### Vistas

```
/resources/views
├── layouts/
│   ├── app.blade.php           # Layout principal
│   └── vendor.blade.php        # Layout vendor
├── auth/
│   ├── login.blade.php
│   ├── register.blade.php
│   └── passwords/
├── vendor/                     # Vistas vendor
├── central-console/            # Vistas superadmin
├── whatsapp/                   # Chat y mensajería
├── campaign/                   # Campañas
├── bot-reply/                  # Configuración bots
├── contact/                    # Gestión contactos
├── users/                      # Equipo
├── subscription/               # Suscripciones
├── configuration/              # Configuración
├── components/                 # Componentes reutilizables
└── errors/                     # Páginas de error
```

### Helpers

```
/app/Helpers
├── functions.php               # Helpers globales (34,644 bytes)
├── app-helpers.php             # Helpers de app (18,745 bytes)
└── SecurityStubs.php           # Funciones de seguridad
```

### Jobs

```
/app/Jobs
├── ProcessCampaignMessagesJob.php
└── ProcessMessageWebhookJob.php
```

### Events y Listeners

```
/app/Events
├── UserRegistered.php
├── VendorCreated.php
├── SubscriptionCreated.php
├── MessageReceived.php
├── MessageSent.php
└── PaymentProcessed.php
```

---

## 10. PARA REINGENIERÍA: PUNTOS CLAVE

### Componentes Esenciales a Migrar

#### 1. Sistema Multi-tenant
- **Arquitectura de vendors**
- **Separación de datos por vendor**
- **Settings dinámicos por vendor**
- **Roles y permisos granulares**

#### 2. WhatsApp Service Layer
- **Integración con Meta Cloud API v23.0+**
- **Envío de todos los tipos de mensajes**
- **Gestión de plantillas sincronizadas**
- **Sistema de webhooks**
- **Cola de mensajes**

#### 3. Motor de Bots
- **Bots simples con triggers**
- **Editor visual de flujos**
- **Integración con OpenAI**
- **Contexto de conversación**

#### 4. Motor de Campañas
- **Programación de envíos**
- **Procesamiento de colas**
- **Reintentos automáticos**
- **Reportes y estadísticas**

#### 5. Sistema de Suscripciones
- **Stripe Cashier para automáticas**
- **Múltiples pasarelas manuales**
- **Planes configurables**
- **Límites de features**

#### 6. Sistema de Roles
- **3 niveles de acceso**
- **Impersonación**
- **Middleware específicos**

#### 7. Gestión de Contactos
- **CRUD completo**
- **Campos personalizados**
- **Importación/Exportación**
- **Segmentación en grupos**

#### 8. API Endpoints
- **API para integraciones externas**
- **API para app móvil**
- **Token-based authentication**

#### 9. Sistema de Plantillas
- **Sincronización con Meta**
- **CRUD de templates**
- **Vista previa**

#### 10. Multi-idioma
- **Sistema Gettext**
- **Auto-traducción OpenAI**
- **Escaneo de cadenas**

### Decisiones de Diseño a Preservar

| Decisión | Razón |
|----------|--------|
| ✅ Services Layer para lógica de negocio | Separación de responsabilidades |
| ✅ Separación Central/Vendor Console | Multi-tenant claro |
| ✅ Sistema de colas para operaciones pesadas | Performance |
| ✅ Soft deletes para protección de datos | Seguridad |
| ✅ UID system para URLs amigables | UX y SEO |
| ✅ Settings dinámicos por vendor | Flexibilidad |
| ✅ Middleware por rol | Seguridad granular |
| ✅ Traits reutilizables | DRY principle |
| ✅ Events/Listeners para procesos asíncronos | Desacoplamiento |

### Patrón de Migración Sugerido

```
FASE 1: Core Foundation
├── Configuración base del framework
├── Sistema de autenticación y roles
├── Multi-tenant architecture
└── Sistema de settings

FASE 2: WhatsApp Integration
├── Conexión con Meta API
├── Envío de mensajes básicos
├── Webhooks
└── Plantillas

FASE 3: Contact Management
├── CRUD de contactos
├── Grupos y segmentación
├── Campos personalizados
└── Importación/Exportación

FASE 4: Automation
├── Bot simples
├── Flujos conversacionales
├── Integración OpenAI
└── Campañas

FASE 5: Monetization
├── Sistema de planes
├── Stripe subscriptions
├── Pasarelas manuales
└── Límites de features

FASE 6: Advanced Features
├── Analytics y dashboard
├── API endpoints
├── Multi-idioma
└── CMS de páginas
```

### Puntos de Atención para Reingeniería

#### Performance
- **Implementar cache Redis** para consultas frecuentes
- **Optimizar queries** con eager loading
- **Usar colas** para operaciones pesadas
- **Indexar correctamente** la base de datos

#### Escalabilidad
- **Diseñar para multi-servidor** con colas distribuidas
- **Usar storage S3** para media
- **Implementar rate limiting** para API
- **Considerar sharding** para vendors grandes

#### Seguridad
- **Sanitizar toda la entrada** de usuario
- **Implementar rate limiting** en endpoints sensibles
- **Usar HTTPS** obligatorio
- **Validar webhooks** correctamente
- **Implementar 2FA** opcional para usuarios

#### UX
- **Optimizar tiempos de carga**
- **Implementar loading states**
- **Notificaciones en tiempo real**
- **Diseño responsive completo**

#### Testing
- **PHPUnit tests** para servicios críticos
- **Feature tests** para endpoints API
- **Browser tests** para flujos clave
- **Load tests** para campañas masivas

---

## CONCLUSIÓN

**WhatsJet** es una plataforma SaaS madura y completa para gestión de WhatsApp Business API. Su arquitectura está bien diseñada con separación clara de responsabilidades, servicios modulares y un sistema multi-tenant robusto.

### Puntos Fuertes
1. Arquitectura multi-tenant sólida
2. Integración completa con WhatsApp Cloud API
3. Sistema de bots potente y flexible
4. Sistema de campañas avanzado
5. Múltiples pasarelas de pago
6. Multi-idioma con auto-traducción
7. Roles y permisos granulares
8. API para integraciones
9. Analytics completo
10. CMS incluido

### Tecnología Moderna
- Laravel 12 (última versión)
- PHP 8.2+
- OpenAI Integration
- Real-time con Pusher
- Stripe Cashier
- Sistema de colas

### Escalabilidad
- Arquitectura preparada para escalado
- Colas distribuidas
- Cache con Redis
- Storage S3

Este reporte contiene **toda la funcionalidad** del sistema analizado y sirve como base completa para cualquier proyecto de reingeniería.

---

**Fecha del análisis:** 2026-01-14
**Versión del proyecto:** Laravel 12.0
**Total de modelos detectados:** 28
**Total de servicios detectados:** 21
**Total de rutas web:** 1320+ líneas
