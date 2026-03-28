# Documentación: Sistema de Crédito Prepago y Almacenamiento - Panel Superadmin

## Índice
1. [Visión General](#visión-general)
2. [Estructura del Panel](#estructura-del-panel)
3. [Configuración de Precios de Tokens](#configuración-de-precios-de-tokens)
4. [Configuración de Pasarelas de Pago](#configuración-de-pasarelas-de-pago)
5. [Seguimiento de Créditos](#seguimiento-de-créditos)
6. [Planes de Almacenamiento](#planes-de-almacenamiento)
7. [Reportes de Ganancia](#reportes-de-ganancia)
8. [Flujos de Trabajo](#flujos-de-trabajo)
9. [API y Webhooks](#api-y-webhooks)
10. [Migración desde Sistema Antiguo](#migración-desde-sistema-antiguo)

---

## Visión General

### Cambio de Modelo de Negocio

**ANTES (Sistema Antiguo):**
- Suscripciones mensuales fijas (Pro $29, Enterprise $99)
- Límites rígidos de conversaciones/tokens
- Vendors pagan independientemente del uso

**AHORA (Nuevo Sistema):**
- Crédito prepago (pay-as-you-go)
- Vendors cargan crédito y se descuenta por token usado
- 1 GB almacenamiento gratuito + planes mensuales para más espacio
- Costo real de tokens + margen configurable

### Ventajas del Nuevo Sistema

1. **Para el Vendor:**
   - Paga solo lo que usa
   - Control total del gasto
   - Sin compromisos mensuales

2. **Para el Admin (Tú):**
   - Margen de ganancia configurable
   - Visibilidad completa de costos vs ingresos
   - Escalable sin modificar planes

---

## Estructura del Panel

### Menú de Navegación

```
💰 Billing & Credits
   ├── 💳 Credit Pricing
   │   └── Configurar precios de tokens y márgenes
   ├── 💵 Payment Gateways  
   │   └── Stripe y MercadoPago
   ├── 📊 Credit Tracking
   │   └── Ver créditos de todos los vendors
   ├── 💾 Storage Plans
   │   └── Configurar planes de almacenamiento
   └── 📈 Profit Reports
       └── Reportes de ganancia y costos
```

### Acceso

**URL:** `http://tudominio.com/central-console/billing`

**Permisos:** Solo usuarios con acceso central (superadmin)

---

## Configuración de Precios de Tokens

### Ubicación
`Central Console > Billing & Credits > Credit Pricing`

### Parámetros Configurables

#### 1. Margen de Ganancia

| Campo | Descripción | Ejemplo |
|-------|-------------|---------|
| `token_percentage` | Porcentaje sobre costo real | 120% = 20% ganancia |

**Cálculo:**
```
Precio Costo: $0.10 por 1M tokens
Margen: 20%
Precio Venta: $0.10 × 1.20 = $0.12 por 1M tokens
```

#### 2. Precios por Modelo

**DeepSeek Chat:**
- Input: $___ por 1M tokens
- Output: $___ por 1M tokens

**DeepSeek Coder:**
- Input: $___ por 1M tokens  
- Output: $___ por 1M tokens

#### 3. Configuración de Crédito

| Campo | Descripción | Default |
|-------|-------------|---------|
| `low_balance_threshold` | Alertar cuando crédito < $X | $1.00 |
| `credit_amounts` | Montos disponibles para cargar | [5, 10, 20, 50, 100] |

### Preview de Precios

El sistema muestra una tabla con:

| Modelo | Tokens | Costo Real | Precio Venta | Ganancia |
|--------|--------|------------|--------------|----------|
| DeepSeek Chat | 1M input | $0.10 | $0.12 | $0.02 |
| DeepSeek Chat | 1M output | $0.20 | $0.24 | $0.04 |

---

## Configuración de Pasarelas de Pago

### Ubicación
`Central Console > Billing & Credits > Payment Gateways`

### Stripe

#### Campos Requeridos

| Campo | Descripción | Dónde Obtenerlo |
|-------|-------------|-----------------|
| `stripe_enabled` | Activar/Desactivar Stripe | - |
| `stripe_publishable_key` | Clave pública | Stripe Dashboard > Developers > API Keys |
| `stripe_secret_key` | Clave secreta | Stripe Dashboard > Developers > API Keys |
| `stripe_webhook_secret` | Secreto del webhook | Stripe Dashboard > Developers > Webhooks |
| `stripe_currency` | Moneda (USD, EUR, etc.) | - |

#### Webhook URL
```
https://tudominio.com/webhooks/stripe/credit
```

**Eventos a configurar:**
- `checkout.session.completed` - Pago exitoso
- `invoice.payment_succeeded` - Suscripción pagada
- `invoice.payment_failed` - Pago fallido

### MercadoPago

#### Campos Requeridos

| Campo | Descripción | Dónde Obtenerlo |
|-------|-------------|-----------------|
| `mercadopago_enabled` | Activar/Desactivar MP | - |
| `mercadopago_public_key` | Clave pública | MercadoPago > Credenciales |
| `mercadopago_access_token` | Token de acceso | MercadoPago > Credenciales |
| `mercadopago_webhook_secret` | Secreto del webhook | MercadoPago > Webhooks |
| `mercadopago_currency` | Moneda (ARS) | - |
| `mercadopago_countries` | Países habilitados | ['AR'] |

#### Webhook URL
```
https://tudominio.com/webhooks/mercadopago/credit
```

#### Restricción Geográfica

MercadoPago solo está disponible para vendors de Argentina. El sistema detecta automáticamente el país del vendor y solo muestra MP como opción si es de Argentina.

---

## Seguimiento de Créditos

### Ubicación
`Central Console > Billing & Credits > Credit Tracking`

### Vista General

**Datatable con todos los vendors:**

| Columna | Descripción |
|---------|-------------|
| Vendor ID | Identificador único |
| Nombre | Nombre del vendor |
| Balance | Crédito disponible actual |
| Total Cargado | Histórico de cargas |
| Total Gastado | Histórico de consumo |
| Tokens (Mes) | Tokens consumidos este mes |
| Estado | 🟢 Activo / 🟡 Bajo / 🔴 Sin crédito |
| Acciones | Ver detalle / Agregar crédito |

### Estados de Crédito

- **🟢 Activo:** Balance > $1.00
- **🟡 Bajo:** Balance entre $0.01 y $1.00
- **🔴 Sin crédito:** Balance = $0

### Filtros Disponibles

- Rango de fechas (último cargo, último consumo)
- Estado de crédito
- Balance mínimo/máximo
- Total gastado

### Vista de Detalle por Vendor

**URL:** `/central-console/billing/credit-tracking/{vendorId}`

#### Resumen

```
┌─────────────────────────────────────────┐
│  Vendor: Mi Empresa SA                  │
│                                         │
│  Balance Actual:        $125.50         │
│  Total Cargado:         $500.00         │
│  Total Gastado:         $374.50         │
│  Tokens Consumidos:     1,245,000       │
│                                         │
│  Promedio Diario:       $12.50          │
│  Estimación Días Rest:  10 días         │
└─────────────────────────────────────────┘
```

#### Historial de Transacciones

Tabla con:
- Fecha/Hora
- Tipo (Crédito/Consumo/Reembolso)
- Descripción
- Tokens (si aplica)
- Monto
- Balance resultante

**Filtros:**
- Tipo de transacción
- Rango de fechas
- Modelo de AI (solo consumos)

#### Gráficos

1. **Gasto de Tokens (30 días)**
   - Línea de tiempo con tokens consumidos por día

2. **Evolución del Balance**
   - Línea de tiempo con balance a lo largo del tiempo

3. **Top Modelos Usados**
   - Pie chart con distribución por modelo

#### Acciones de Admin

**Agregar Crédito Manual:**
- Monto
- Descripción
- Razón (compensación, promoción, etc.)

**Nota:** El crédito manual no genera cobro real, es un ajuste administrativo.

---

## Planes de Almacenamiento

### Ubicación
`Central Console > Billing & Credits > Storage Plans`

### Configuración de Planes

| Plan | GB | Precio/Mes | Descripción |
|------|-----|------------|-------------|
| Básico | 1 | $0 | Incluido gratis para todos |
| Extra 5GB | 5 | $5 | 5GB adicionales |
| Extra 10GB | 10 | $8 | 10GB adicionales |
| Extra 25GB | 25 | $15 | 25GB adicionales |

### Parámetros Generales

| Campo | Descripción | Default |
|-------|-------------|---------|
| `free_storage_gb` | Almacenamiento gratuito base | 1 GB |
| `storage_price_per_gb` | Precio por GB adicional | $1 |
| `high_storage_threshold` | Umbral de alerta | 80% |

### Cálculo de Almacenamiento

El almacenamiento total incluye **dos componentes**:

#### 1. Archivos (Cloudflare R2)
- Imágenes, documentos, videos subidos por vendors
- Avatares, logos, archivos de WhatsApp
- Almacenado en Cloudflare R2

#### 2. Base de Datos (Estimación Simple)

Espacio ocupado por datos en la base de datos:

| Tabla | Tipo de dato | Multiplicador |
|-------|-------------|---------------|
| `ai_agent_messages` | Mensajes del agente | 500 bytes/msg |
| `unified_messages` | Mensajes unificados (chat) | 500 bytes/msg |
| `unified_contacts` | Contactos de clientes | 200 bytes/contact |
| `conversations` | Conversaciones | 100 bytes/conv |
| `ai_agent_logs` | Logs del agente AI | 300 bytes/log |
| `vendor_files` | Metadata de archivos | 150 bytes/file |

**Fórmula de cálculo:**
```php
$dbStorageMB = (
    (count(messages) × 500) +
    (count(contacts) × 200) +
    (count(conversations) × 100) +
    (count(logs) × 300)
) / 1024 / 1024
```

**Total:**
```
Almacenamiento Total = Archivos (R2) + Base de Datos (estimada)
```

**Desglose mostrado al vendor:**
```
Almacenamiento Usado: 650 MB

Desglose:
├── Archivos: 500 MB
└── Base de Datos: 150 MB
    ├── Mensajes: 100 MB (200,000 msgs)
    ├── Contactos: 30 MB (150,000 contacts)
    ├── Conversaciones: 15 MB (150,000 convs)
    └── Logs: 5 MB (16,000 logs)
```

**Ventajas del método simple:**
- ✅ Fácil de implementar (solo contar registros)
- ✅ Rápido (queries COUNT, no cálculos complejos)
- ✅ Transparente para el vendor (ve qué consume espacio)
- ✅ Ajustable (se pueden calibrar los multiplicadores)
- ✅ Suficiente para el propósito (no necesitamos precisión de bytes)

**Configuración:**
```php
// config/pricing.php
'db_storage_multipliers' => [
    'messages' => 500,        // bytes por mensaje
    'contacts' => 200,        // bytes por contacto
    'conversations' => 100,   // bytes por conversación
    'logs' => 300,           // bytes por log
    'files_metadata' => 150,  // bytes por archivo
],
```

**Nota:** Los multiplicadores son estimaciones conservadoras. Se pueden ajustar si se detecta que la estimación se desvía significativamente del uso real.

### Gestión de Suscripciones

**Vista de suscripciones activas:**

| Columna | Descripción |
|---------|-------------|
| Vendor | Nombre del vendor |
| Plan | GB contratados |
| Precio | $/mes |
| Estado | Active/Cancelled/Past Due |
| Inicio | Fecha de inicio |
| Próx. Cobro | Fecha siguiente pago |
| Acciones | Cancelar / Ver facturas |

### Flujo de Suscripción

1. **Vendor contrata plan**
   - Selecciona plan en `/vendor-console/storage`
   - Redirige a Stripe Checkout
   - Crea suscripción recurrente

2. **Cobro mensual**
   - Stripe cobra automáticamente cada mes
   - Webhook actualiza `billing_cycle_end`
   - Sistema envía email de confirmación

3. **Pago fallido**
   - Estado cambia a `past_due`
   - Vendor pierde almacenamiento extra inmediatamente
   - Se envía email de notificación
   - Reintentos automáticos (configurable en Stripe)

4. **Cancelación**
   - Vendor puede cancelar desde panel
   - Mantiene almacenamiento hasta fin del período pagado
   - No hay reembolsos prorrateados

---

## Reportes de Ganancia

### Ubicación
`Central Console > Billing & Credits > Profit Reports`

### KPIs Principales

**Cards superiores:**

```
┌──────────────┬──────────────┬──────────────┬──────────────┐
│   INGRESOS   │    COSTOS    │   GANANCIA   │   MARGEN %   │
│              │              │              │              │
│   $12,450    │   $8,320     │   $4,130     │    33.2%     │
│   Este mes   │   Este mes   │   Este mes   │   Este mes   │
└──────────────┴──────────────┴──────────────┴──────────────┘
```

### Reportes por Período

**Opciones:**
- Hoy
- Últimos 7 días
- Este mes
- Mes anterior
- Últimos 30 días
- Personalizado (rango de fechas)

### Desglose por Modelo

| Modelo | Tokens Input | Tokens Output | Costo | Ingreso | Ganancia |
|--------|--------------|---------------|-------|---------|----------|
| DeepSeek Chat | 5M | 2M | $0.90 | $1.20 | $0.30 |
| DeepSeek Coder | 1M | 0.5M | $0.20 | $0.26 | $0.06 |
| **Total** | **6M** | **2.5M** | **$1.10** | **$1.46** | **$0.36** |

### Desglose por Vendor

| Vendor | Crédito Cargado | Tokens Usados | Costo | Ganancia |
|--------|-----------------|---------------|-------|----------|
| Vendor A | $500 | 2M | $0.40 | $100 |
| Vendor B | $300 | 1.5M | $0.30 | $60 |
| Vendor C | $200 | 0.8M | $0.16 | $40 |

### Desglose por Método de Pago

| Método | Ingresos | % del Total |
|--------|----------|-------------|
| Stripe | $8,500 | 68% |
| MercadoPago | $3,950 | 32% |
| **Total** | **$12,450** | **100%** |

### Gráficos

1. **Ingresos vs Costos (Línea de tiempo)**
   - Comparativa diaria/mensual

2. **Margen de Ganancia % (Tendencia)**
   - Evolución del margen en el tiempo

3. **Top 10 Vendors por Gasto**
   - Barras horizontales

4. **Distribución de Ingresos**
   - Pie chart por método de pago

5. **Tokens Consumidos (Tendencia)**
   - Línea de tiempo

### Exportación

**Formatos disponibles:**
- PDF (reporte completo con gráficos)
- Excel (.xlsx con múltiples hojas)
- CSV (datos crudos)

---

## Flujos de Trabajo

### Flujo 1: Vendor Carga Crédito

```
1. Vendor entra a /vendor-console/credit
2. Selecciona monto ($5, $10, $20, $50, $100)
3. Selecciona método de pago (Stripe/MercadoPago)
4. Redirige a checkout del gateway
5. Vendor completa pago
6. Gateway redirige a success URL
7. Webhook confirma pago
8. Sistema agrega crédito al vendor
9. Crea registro en vendor_credit_transactions
10. Vendor ve balance actualizado
```

### Flujo 2: Consumo de Tokens

```
1. Cliente envía mensaje al agente AI
2. Sistema verifica si vendor tiene crédito
3. Si no tiene crédito → Bloquea y muestra error
4. Si tiene crédito → Procesa con AI
5. Recibe respuesta con usage (tokens)
6. Calcula costo: tokens × precio × margen
7. Descuenta crédito del vendor
8. Crea registro en vendor_credit_transactions
9. Si balance < $1 → Envía alerta
```

### Flujo 3: Suscripción de Almacenamiento

```
1. Vendor entra a /vendor-console/storage
2. Ve uso actual y planes disponibles
3. Selecciona plan (5GB, 10GB, 25GB)
4. Redirige a Stripe Checkout (suscripción)
5. Vendor ingresa datos de tarjeta
6. Stripe crea suscripción recurrente
7. Webhook confirma suscripción activa
8. Sistema crea vendor_storage_subscription
9. Vendor tiene almacenamiento inmediatamente
10. Cada mes Stripe cobra automáticamente
```

### Flujo 4: Reporte de Ganancia

```
1. Admin entra a /central-console/billing/profit-reports
2. Selecciona período (ej: "Este mes")
3. Sistema consulta:
   - vendor_credit_transactions (tipo: credit_added)
   - vendor_credit_transactions (tipo: token_consumed)
4. Calcula:
   - Ingresos = SUM(credit_added.amount)
   - Costos = SUM(token_consumed.metadata.real_cost)
   - Ganancia = Ingresos - Costos
5. Genera gráficos y tablas
6. Admin puede exportar a PDF/Excel
```

---

## API y Webhooks

### Endpoints de Webhook

#### Stripe

**URL:** `POST /webhooks/stripe/credit`

**Eventos manejados:**

| Evento | Acción |
|--------|--------|
| `checkout.session.completed` | Agregar crédito al vendor |
| `invoice.payment_succeeded` | Renovar suscripción de almacenamiento |
| `invoice.payment_failed` | Marcar suscripción como past_due |
| `customer.subscription.deleted` | Cancelar suscripción de almacenamiento |

**Payload de checkout.session.completed:**
```json
{
  "id": "evt_1234567890",
  "type": "checkout.session.completed",
  "data": {
    "object": {
      "id": "cs_1234567890",
      "amount_total": 5000,
      "currency": "usd",
      "customer": "cus_1234567890",
      "metadata": {
        "vendor_id": "20",
        "type": "credit"
      }
    }
  }
}
```

#### MercadoPago

**URL:** `POST /webhooks/mercadopago/credit`

**Eventos manejados:**

| Evento | Acción |
|--------|--------|
| `payment.created` | Pago iniciado |
| `payment.approved` | Agregar crédito al vendor |
| `payment.rejected` | Notificar fallo |

**Payload de payment.approved:**
```json
{
  "id": "123456789",
  "type": "payment",
  "action": "payment.approved",
  "data": {
    "id": "123456789"
  }
}
```

### Endpoints Internos

#### Agregar Crédito (Admin)

```http
POST /central-console/billing/credit-tracking/{vendorId}/add-credit
Content-Type: application/json

{
  "amount": 50.00,
  "description": "Compensación por error",
  "reason": "compensation"
}
```

**Respuesta:**
```json
{
  "success": true,
  "data": {
    "vendor_id": 20,
    "amount_added": 50.00,
    "new_balance": 75.50,
    "transaction_id": 123
  }
}
```

#### Obtener Reporte

```http
GET /central-console/billing/profit-reports/data?period=month&start_date=2024-01-01&end_date=2024-01-31
```

**Respuesta:**
```json
{
  "period": "2024-01-01 to 2024-01-31",
  "summary": {
    "total_revenue": 12450.00,
    "total_cost": 8320.00,
    "profit": 4130.00,
    "margin_percentage": 33.2
  },
  "by_model": [
    {
      "model": "deepseek-chat",
      "input_tokens": 5000000,
      "output_tokens": 2000000,
      "cost": 0.90,
      "revenue": 1.20,
      "profit": 0.30
    }
  ],
  "by_vendor": [
    {
      "vendor_id": 20,
      "vendor_name": "Mi Empresa SA",
      "credit_loaded": 500.00,
      "tokens_used": 2000000,
      "cost": 0.40,
      "profit": 100.00
    }
  ]
}
```

---

## Migración desde Sistema Antiguo

### Opciones de Migración

#### Opción A: Conversión Automática (Recomendada)

**Para vendors con suscripciones activas:**

```php
// Calcular crédito equivalente
$dias_restantes = $fecha_fin - $fecha_actual;
$valor_diario = $precio_plan / 30;
$credito_equivalente = $dias_restantes * $valor_diario;

// Agregar crédito al vendor
VendorCredit::create([
    'vendors__id' => $vendor_id,
    'balance' => $credito_equivalente,
    'total_spent' => 0
]);

// Crear transacción de migración
VendorCreditTransaction::create([
    'vendors__id' => $vendor_id,
    'type' => 'credit_added',
    'amount' => $credito_equivalente,
    'description' => 'Migración desde suscripción ' . $plan_nombre
]);

// Cancelar suscripción antigua
Subscription::where('vendors__id', $vendor_id)->delete();
```

#### Opción B: Período de Gracia

1. Mantener suscripciones antiguas activas hasta que expiren
2. Notificar a vendors del cambio
3. Al expirar, migrar automáticamente
4. Ofrecer bonus de crédito por la migración

#### Opción C: Crédito de Compensación

1. Cancelar todas las suscripciones inmediatamente
2. Calcular reembolso proporcional
3. Agregar como crédito al vendor
4. Notificar con email explicativo

### Script de Migración

```bash
# Ejecutar migración
php artisan migrate:vendor-subscriptions-to-credits

# Opciones:
# --method=convert    # Opción A
# --method=grace      # Opción B  
# --method=compensate # Opción C
# --dry-run          # Simular sin ejecutar
```

### Comunicación a Vendors

**Email de migración:**

```
Asunto: ¡Nuevo sistema de crédito prepago!

Hola [Nombre],

Hemos actualizado nuestro sistema de facturación para darte más 
flexibilidad y control.

**Cambios:**
- Ahora pagas solo por lo que usas (tokens consumidos)
- Carga crédito cuando quieras ($5, $10, $20, $50, $100)
- Sin compromisos mensuales
- 1 GB de almacenamiento incluido gratis

**Tu migración:**
- Crédito migrado: $[monto]
- Balance actual: $[balance]
- Almacenamiento: 1 GB gratis

Accede a tu panel para cargar más crédito cuando lo necesites.

[Ir al Panel]
```

---

## Configuración Inicial (Checklist)

### Paso 1: Configurar Precios
- [ ] Definir margen de ganancia (%)
- [ ] Configurar precios por modelo
- [ ] Definir montos de crédito disponibles
- [ ] Configurar umbral de alerta bajo crédito

### Paso 2: Configurar Stripe
- [ ] Crear cuenta Stripe (si no existe)
- [ ] Obtener API Keys (test y live)
- [ ] Configurar webhooks
- [ ] Verificar URLs de webhook
- [ ] Probar con tarjeta de prueba

### Paso 3: Configurar MercadoPago (Opcional)
- [ ] Crear cuenta MercadoPago
- [ ] Obtener credenciales
- [ ] Configurar webhook
- [ ] Probar en modo sandbox

### Paso 4: Configurar Almacenamiento
- [ ] Definir planes y precios
- [ ] Configurar almacenamiento gratuito base
- [ ] Crear productos en Stripe para cada plan

### Paso 5: Migración
- [ ] Elegir método de migración
- [ ] Ejecutar script de migración
- [ ] Verificar créditos migrados
- [ ] Enviar emails de notificación

### Paso 6: Testing
- [ ] Cargar crédito con Stripe
- [ ] Cargar crédito con MercadoPago
- [ ] Consumir tokens y verificar descuento
- [ ] Suscribirse a plan de almacenamiento
- [ ] Verificar reportes de ganancia

---

## Troubleshooting

### Problema: Webhook no recibe eventos

**Verificar:**
1. URL de webhook es pública (no localhost)
2. HTTPS habilitado
3. Secret de webhook configurado correctamente
4. Eventos seleccionados en Stripe/MP

**Debug:**
```bash
# Ver logs de webhooks
tail -f storage/logs/webhooks.log

# Reenviar evento desde Stripe Dashboard
# Developers > Webhooks > [Webhook] > Send test event
```

### Problema: Crédito no se descuenta

**Verificar:**
1. Vendor tiene crédito suficiente
2. Servicio VendorCreditService está registrado
3. TokenCalculatorService calcula costo correctamente
4. Transacción se crea en base de datos

**Debug:**
```php
// En VendorProductionUsageService
try {
    $consumed = $creditService->consumeCredit($vendor, $tokens, $breakdown, $model);
    Log::info('Credit consumed', ['vendor_id' => $vendor->id, 'consumed' => $consumed]);
} catch (Exception $e) {
    Log::error('Failed to consume credit', ['error' => $e->getMessage()]);
}
```

### Problema: Reporte muestra datos incorrectos

**Verificar:**
1. Transacciones tienen metadata completa
2. Precios de costo están configurados
3. Margen de ganancia es correcto
4. Rango de fechas incluye transacciones

---

## Soporte y Contacto

**Documentación Técnica:**
- README: `/docs/billing-system.md`
- API Reference: `/docs/api/billing.md`

**Soporte:**
- Email: soporte@tudominio.com
- Slack: #billing-support

---

*Documento versión 1.0 - Última actualización: [Fecha]*
