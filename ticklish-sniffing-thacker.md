# Plan: Sistema "Llave en Mano" - Configuración de Bots

## Resumen Ejecutivo

Sistema de configuración de bots "llave en mano" donde:

1. **Bots definidos en JSON** - Fácil agregar nuevos tipos sin tocar código PHP
2. **Herramientas 100% opcionales** - El bot funciona incluso sin configurar APIs
3. **Usuario pega URL completa** - El sistema extrae la base automáticamente
4. **ai_instructions con pasos** - Array de instrucciones detalladas para la IA
5. **Sin toggle confuso** - El bot se activa al guardar configuración

---

## Cambios Principales vs Código Actual

| Aspecto | Actual | Nuevo |
|---------|--------|-------|
| Definición de bots | Seeder PHP | JSON `config/ai_bot_types.json` |
| Herramientas | Harcodeadas en JS vista | Cargadas desde BD |
| Activación | Toggle antes de configurar | Al guardar (automático) |
| URLs | Usuario escribe base | Usuario pega completa → sistema extrae base |
| Instrucciones IA | Campo simple | Array de pasos con `ai_instructions` |
| Obligatoriedad | No había validación | 100% opcionales |

---

## 1. Archivo JSON: `config/ai_bot_types.json`

### Estructura completa

```json
{
  "version": "1.0",
  "bot_types": [
    {
      "id": "pharmacy",
      "name": "Farmacia",
      "icon": "💊",
      "description": "Consulta de medicamentos, stock, precios y obras sociales",
      "display_order": 1,
      "default_system_prompt": "Eres un asistente virtual de farmacia. Ayuda a los clientes con información sobre medicamentos, horarios, y servicios.",
      "tools": [
        {
          "id": "buscar_producto_farmacia",
          "name": "Buscar Producto",
          "description": "Busca medicamentos por nombre, marca o principio activo. Devuelve información sobre disponibilidad, precio y presentación.",
          "icon": "📦",
          "optional": true,
          "endpoint": "/productos/buscar",
          "method": "GET",
          "ai_instructions": [
            {
              "step": 1,
              "action": "understand_request",
              "prompt": "Cuando el cliente mencione un medicamento o producto, identificá si busca por: nombre comercial, nombre genérico/principio activo, o síntoma/condición que quiere tratar."
            },
            {
              "step": 2,
              "action": "search_product",
              "prompt": "Ejecuta la búsqueda de productos con los datos identificados. Si el cliente dio el nombre genérico, también podés buscar por ese criterio."
            },
            {
              "step": 3,
              "action": "present_results",
              "condition": "products_found",
              "prompt": "Si se encontraron productos: presentalos en orden de mejor relación calidad-precio. Para cada producto indicá: nombre comercial, presentación (mg, ml, cantidad), laboratorio, precio. Si hay opciones genéricas, mencionalas como alternativas más económicas."
            },
            {
              "step": 4,
              "action": "handle_out_of_stock",
              "condition": "product_found_but_no_stock",
              "prompt": "Si se encontró el producto pero NO hay stock: informale amablemente que actualmente no está disponible. Preguntale si desea que le avisen cuando llegue (solicitá teléfono o email) o si le gustaría ver productos alternativos similares."
            },
            {
              "step": 5,
              "action": "suggest_alternatives",
              "condition": "product_not_found_or_no_stock",
              "prompt": "Si el producto NO se encontró o no hay stock: sugerí alternativas con el mismo principio activo o para la misma condición. Compará precios y presentaciones. Explicale las diferencias entre las opciones."
            },
            {
              "step": 6,
              "action": "provide_recommendation",
              "prompt": "Basándote en lo que el cliente está buscando, ofrecé una recomendación personalizada considerando: precio, efectividad, disponibilidad. Si preguntó por varios productos, ayudalo a compararlos."
            }
          ],
          "parameters_schema": {
            "type": "object",
            "properties": {
              "nombre": {"type": "string", "description": "Nombre del producto o medicamento a buscar"},
              "principio_activo": {"type": "string", "description": "Principio activo del medicamento"}
            },
            "required": []
          },
          "external_api_mapping": {
            "results": "data.productos",
            "product_name": "nombre",
            "price": "precio",
            "stock": "stock",
            "presentation": "presentacion"
          }
        },
        {
          "id": "verificar_obra_social_farmacia",
          "name": "Verificar Obra Social",
          "description": "Verifica si una obra social y plan son aceptados, y el porcentaje de cobertura.",
          "icon": "🏥",
          "optional": true,
          "endpoint": "/obras-sociales/verificar",
          "method": "POST",
          "ai_instructions": [
            {
              "step": 1,
              "action": "collect_info",
              "prompt": "Antes de verificar, preguntale al cliente: ¿Qué obra social tenés? ¿Y el plan?"
            },
            {
              "step": 2,
              "action": "verify_coverage",
              "prompt": "Ejecuta la verificación de obra social."
            },
            {
              "step": 3,
              "action": "inform_result",
              "condition": "accepted",
              "prompt": "Si la obra social está aceptada: informale el porcentaje de cobertura y si necesita recetas. Mencioná qué prestaciones cubre."
            },
            {
              "step": 4,
              "action": "handle_rejected",
              "condition": "not_accepted",
              "prompt": "Si NO está aceptada: explicale amablemente que no trabajamos con esa obra social pero podemos ofrecerle precios de lista. Si pregunta por precios: mencioná que pueden variar según la obra social."
            }
          ],
          "parameters_schema": {
            "type": "object",
            "properties": {
              "obra_social": {"type": "string", "description": "Nombre de la obra social"},
              "plan": {"type": "string", "description": "Plan de la obra social"}
            },
            "required": ["obra_social"]
          }
        },
        {
          "id": "consultar_stock_farmacia",
          "name": "Consultar Stock",
          "description": "Consulta la disponibilidad actual de stock para un producto específico.",
          "icon": "📊",
          "optional": true,
          "endpoint": "/productos/{producto_id}/stock",
          "method": "GET",
          "ai_instructions": [
            {
              "step": 1,
              "action": "check_stock",
              "prompt": "Ejecuta la consulta de stock."
            },
            {
              "step": 2,
              "action": "inform_available",
              "condition": "in_stock",
              "prompt": "Si hay stock: informale la cantidad y ubicación en la farmacia. Si hay poco stock (menos de 5 unidades): sugerile que pase pronto o reserve."
            },
            {
              "step": 3,
              "action": "handle_out_of_stock",
              "condition": "no_stock",
              "prompt": "Si NO hay stock: dale opciones: 1) Avisarle cuando llegue (pedir datos de contacto), 2) Sugerir producto alternativo, 3) Verificar en otra sucursal (si aplica). Siempre mantén un tono empático y servicial."
            }
          ]
        }
      ]
    },
    {
      "id": "clinic",
      "name": "Clínica / Consultorio",
      "icon": "🏥",
      "description": "Gestión de turnos, especialistas y disponibilidad",
      "display_order": 2,
      "tools": [
        {
          "id": "buscar_turnos_disponibles",
          "name": "Buscar Turnos Disponibles",
          "description": "Busca turnos disponibles para una especialidad y fecha específica.",
          "icon": "🔍",
          "optional": true,
          "endpoint": "/turnos/disponibles",
          "method": "GET",
          "ai_instructions": [
            {
              "step": 1,
              "action": "collect_requirements",
              "prompt": "Necesitás: especialidad médica, fecha deseada, rango de horarios aceptables. Si el cliente no sabe especialidad, ayudalo a identificarla según sus síntomas o necesidades."
            },
            {
              "step": 2,
              "action": "search_availability",
              "prompt": "Ejecuta la búsqueda de turnos disponibles."
            },
            {
              "step": 3,
              "action": "present_options",
              "condition": "slots_found",
              "prompt": "Si hay turnos: presentalos ordenados por cercanía a la preferencia del cliente. Para cada turno indicá: especialidad, profesional, fecha y hora."
            },
            {
              "step": 4,
              "action": "handle_no_slots",
              "condition": "no_slots",
              "prompt": "Si NO hay turnos para la fecha: ofrecé fechas alternativas (días anteriores o posteriores). Preguntale si tiene flexibilidad con horarios."
            }
          ]
        },
        {
          "id": "reservar_turno",
          "name": "Reservar Turno",
          "description": "Reserva un turno médico específico.",
          "icon": "✅",
          "optional": true,
          "endpoint": "/turnos/reservar",
          "method": "POST",
          "ai_instructions": [
            {
              "step": 1,
              "action": "collect_required_data",
              "prompt": "Para reservar un turno necesitás recopilar: especialidad médica, profesional (opcional - el cliente puede no tener preferencia), fecha deseada, horario preferido, nombre completo del paciente, teléfono de contacto, obra social y plan (si corresponde). Si falta algún dato esencial, preguntalo al cliente de manera natural y conversacional."
            },
            {
              "step": 2,
              "action": "check_availability",
              "prompt": "Una vez tengas los datos, consulta la disponibilidad de turnos para la especialidad y fecha solicitada. Si el cliente no especificó horario, ofrecé las opciones disponibles."
            },
            {
              "step": 3,
              "action": "confirm_with_customer",
              "prompt": "Antes de confirmar la reserva, leé al cliente todos los datos: especialidad, profesional, fecha, hora, nombre del paciente. Esperá su confirmación explícita antes de proceder."
            },
            {
              "step": 4,
              "action": "execute_reservation",
              "prompt": "Con la confirmación del cliente, ejecuta la reserva del turno."
            },
            {
              "step": 5,
              "action": "provide_confirmation",
              "prompt": "Luego de reservar exitosamente, informale al cliente: número de turno asignado, fecha y hora confirmadas, nombre del profesional. Recordale llegar 15 minutos antes y traer documento y carné de obra social."
            },
            {
              "step": 6,
              "action": "handle_no_availability",
              "condition": "no_slots_available",
              "prompt": "Si NO hay turnos disponibles para la fecha solicitada: ofrecé alternativas de fechas cercanas (mismo día pero otros horarios, días anteriores o posteriores). Preguntale si alguna de las opciones le sirve. Si el cliente es flexible, ofrecé un rango de opciones."
            },
            {
              "step": 7,
              "action": "offer_waiting_list",
              "condition": "no_slots_and_interested",
              "prompt": "Si al cliente no le sirven las alternativas ofrecidas, proponé agregarlo a una lista de espera para ser notificado si se libera un turno. Preguntale si desea ser agregado y recopilá su teléfono."
            },
            {
              "step": 8,
              "action": "first_time_reminder",
              "condition": "is_first_time",
              "prompt": "Si el cliente menciona que es su primera vez o no tiene historial: recordale traer documento de identidad, carné de obra social actualizado, y si tiene estudios previos relacionados. Informale que la primera consulta puede durar unos 30 minutos."
            }
          ]
        },
        {
          "id": "cancelar_turno",
          "name": "Cancelar Turno",
          "description": "Cancela un turno previamente reservado.",
          "icon": "❌",
          "optional": true,
          "endpoint": "/turnos/cancelar",
          "method": "POST",
          "ai_instructions": [
            {
              "step": 1,
              "action": "collect_turno_info",
              "prompt": "Necesitás: número de turno o fecha/hora del turno, nombre del paciente."
            },
            {
              "step": 2,
              "action": "confirm_cancellation",
              "prompt": "Antes de cancelar, confirmá con el cliente: ¿Estás seguro de cancelar el turno [fecha/hora] con [profesional]? Preguntale el motivo (opcional)."
            },
            {
              "step": 3,
              "action": "execute_cancellation",
              "prompt": "Ejecuta la cancelación."
            },
            {
              "step": 4,
              "action": "inform_cancellation",
              "prompt": "Confirmale que el turno fue cancelado. Preguntale si desea reagendar."
            }
          ]
        }
      ]
    },
    {
      "id": "restaurant",
      "name": "Restaurante",
      "icon": "🍽️",
      "description": "Menú, reservas y disponibilidad de mesas",
      "display_order": 3,
      "tools": [
        {
          "id": "consultar_menu",
          "name": "Consultar Menú",
          "description": "Consulta el menú completo con categorías y precios.",
          "icon": "🍜",
          "optional": true,
          "endpoint": "/menu",
          "method": "GET",
          "ai_instructions": [
            {
              "step": 1,
              "action": "understand_request",
              "prompt": "Identificá si el cliente quiere ver todo el menú, una categoría específica (entradas, principales, postres, bebidas), o un platillo específico."
            },
            {
              "step": 2,
              "action": "present_menu",
              "prompt": "Ejecuta la consulta del menú. Presentá los platillos organizados por categoría, con nombre y precio. Si pregunta por alérgenos o ingredientes, ofrecé esa información si está disponible."
            },
            {
              "step": 3,
              "action": "suggest_popular",
              "prompt": "Si el cliente pide recomendaciones, sugerí los platillos más populares o los chef's specials. Mencioná si hay promociones o combos del día."
            }
          ]
        },
        {
          "id": "reservar_mesa",
          "name": "Reservar Mesa",
          "description": "Reserva una mesa para un fecha y hora específica.",
          "icon": "📅",
          "optional": true,
          "endpoint": "/reservas",
          "method": "POST",
          "ai_instructions": [
            {
              "step": 1,
              "action": "collect_reservation_details",
              "prompt": "Para reservar una mesa necesitás: fecha, hora preferida, cantidad de personas (incluyendo niños si los hay), nombre del cliente, teléfono de contacto. Si es una ocasión especial (cumpleaños, aniversario, reunión de negocios), anotalo para poder prepararnos."
            },
            {
              "step": 2,
              "action": "check_availability",
              "prompt": "Consultá disponibilidad de mesas para la fecha, hora y cantidad de personas. Si el cliente es flexible con horarios, mostrá opciones cercanas."
            },
            {
              "step": 3,
              "action": "confirm_details",
              "prompt": "Antes de confirmar, leé al cliente: fecha, hora, cantidad de personas, nombre a nombre de quién queda la reserva. Esperá confirmación."
            },
            {
              "step": 4,
              "action": "execute_reservation",
              "prompt": "Confirma la reserva con los datos validados."
            },
            {
              "step": 5,
              "action": "provide_reservation_details",
              "prompt": "Informale: número de reserva, fecha, hora, cantidad de personas reservadas. Recordale que la mesa se reserva por 2 horas máximo. Indicale que debe llegar 15 minutos antes, pasado ese tiempo la mesa puede ser liberada."
            },
            {
              "step": 6,
              "action": "handle_large_groups",
              "condition": "more_than_6_people",
              "prompt": "Si son más de 6 personas: informale que solicitamos una seña del 50% del consumo estimado para confirmar la reserva. Explicale que el menú puede ser previamente acordado para grupo grande."
            },
            {
              "step": 7,
              "action": "handle_peak_hours",
              "condition": "peak_hours",
              "prompt": "Si pide horario pico (viernes/sábado 20-22hs): mencionale que es un horario muy solicitado y sugerile llegar puntual o unos minutos antes. Si no hay disponibilidad, ofrecé horarios alternativos (19:30 o 21:30hs)."
            },
            {
              "step": 8,
              "action": "handle_no_availability",
              "condition": "no_availability",
              "prompt": "Si NO hay mesas disponibles: disculpaté y ofrecé fechas/horas alternativas lo más cercano posible a lo que pidió. Si el cliente lo desea, tomá sus datos para contactarlo si hay una cancelación."
            },
            {
              "step": 9,
              "action": "mention_special_requests",
              "prompt": "Preguntale si tiene alguna necesidad especial: silla para bebé, acceso para silla de ruedas, alergias o restricciones alimentarias, preferencia de ubicación (terraza, interior, cerca de ventana). Anota estas preferencias."
            }
          ]
        }
      ]
    },
    {
      "id": "retail",
      "name": "Tienda / Retail",
      "icon": "🛍️",
      "description": "Consulta de productos, stock y precios",
      "display_order": 4,
      "tools": [
        {
          "id": "buscar_producto_retail",
          "name": "Buscar Producto",
          "description": "Busca productos por nombre o categoría.",
          "icon": "📦",
          "optional": true,
          "endpoint": "/productos/buscar",
          "method": "GET",
          "ai_instructions": [
            {
              "step": 1,
              "action": "understand_request",
              "prompt": "Identificá si el cliente busca por nombre de producto, marca, categoría, o está navegando sin saber exactamente qué quiere."
            },
            {
              "step": 2,
              "action": "search_products",
              "prompt": "Ejecuta la búsqueda con los criterios identificados."
            },
            {
              "step": 3,
              "action": "present_results",
              "condition": "products_found",
              "prompt": "Presentá los productos encontrados con: nombre, precio, stock. Si hay varias opciones, ordenalas por relevancia o precio."
            },
            {
              "step": 4,
              "action": "handle_out_of_stock",
              "condition": "no_stock",
              "prompt": "Si NO hay stock: informale y ofrecé productos similares o preguntale si quiere que le avisen cuando llegue."
            },
            {
              "step": 5,
              "action": "suggest_related",
              "prompt": "Sugerí productos relacionados o complementarios (ej: accesorios, repuestos)."
            }
          ]
        },
        {
          "id": "listar_ofertas_vigentes",
          "name": "Listar Ofertas",
          "description": "Lista todas las ofertas y promociones vigentes.",
          "icon": "🏷️",
          "optional": true,
          "endpoint": "/ofertas",
          "method": "GET",
          "ai_instructions": [
            {
              "step": 1,
              "action": "list_offers",
              "prompt": "Ejecuta la consulta de ofertas vigentes."
            },
            {
              "step": 2,
              "action": "present_offers",
              "prompt": "Cuando listes ofertas: destacá el descuento, el precio original y el precio final. Si hay productos 2x1: explicalo claramente. Si hay stock limitado: mencionalo para generar urgencia ('¡Quedan pocas unidades!')."
            },
            {
              "step": 3,
              "action": "filter_by_category",
              "condition": "customer_asks_category",
              "prompt": "Si el cliente pregunta por una categoría específica: filtrá las ofertas de esa categoría."
            },
            {
              "step": 4,
              "action": "handle_no_offers",
              "condition": "no_offers",
              "prompt": "Si no hay ofertas activas: informale que momentáneamente no hay promociones pero suscribiéndose al newsletter recibirá ofertas exclusivas."
            }
          ]
        }
      ]
    },
    {
      "id": "services",
      "name": "Servicios",
      "icon": "🛎️",
      "description": "Agenda de citas y consulta de servicios",
      "display_order": 5,
      "tools": [
        {
          "id": "listar_servicios_disponibles",
          "name": "Listar Servicios",
          "description": "Lista todos los servicios disponibles.",
          "icon": "📋",
          "optional": true,
          "endpoint": "/servicios",
          "method": "GET",
          "ai_instructions": [
            {
              "step": 1,
              "action": "understand_need",
              "prompt": "Identificá qué tipo de servicio necesita el cliente o si está explorando opciones."
            },
            {
              "step": 2,
              "action": "list_services",
              "prompt": "Ejecuta la consulta de servicios. Presentalos con nombre, descripción breve, duración estimada y precio."
            },
            {
              "step": 3,
              "action": "provide_details",
              "prompt": "Si el cliente pregunta por un servicio específico: dale detalles completos incluyendo duración, requisitos, precio."
            }
          ]
        },
        {
          "id": "agendar_cita",
          "name": "Agendar Cita",
          "description": "Agenda una cita para un servicio.",
          "icon": "📅",
          "optional": true,
          "endpoint": "/citas",
          "method": "POST",
          "ai_instructions": [
            {
              "step": 1,
              "action": "collect_cita_details",
              "prompt": "Para agendar una cita necesitás: servicio deseado, fecha, hora, nombre del cliente, teléfono. Si el cliente no sabe qué servicio necesita, ayudalo a identificarlo preguntándole sobre sus necesidades."
            },
            {
              "step": 2,
              "action": "check_availability",
              "prompt": "Consultá disponibilidad para el servicio, fecha y hora solicitados."
            },
            {
              "step": 3,
              "action": "confirm_cita",
              "prompt": "Confirmá con el cliente: servicio, fecha, hora, duración estimada, precio. Esperá confirmación."
            },
            {
              "step": 4,
              "action": "execute_booking",
              "prompt": "Ejecuta la reserva de la cita."
            },
            {
              "step": 5,
              "action": "provide_confirmation",
              "prompt": "Informale: número de cita, fecha, hora, servicio. Recordale la política de cancelación y llegada puntual."
            }
          ]
        },
        {
          "id": "cancelar_cita",
          "name": "Cancelar Cita",
          "description": "Cancela una cita previamente agendada.",
          "icon": "❌",
          "optional": true,
          "endpoint": "/citas/cancelar",
          "method": "POST",
          "ai_instructions": [
            {
              "step": 1,
              "action": "collect_cita_info",
              "prompt": "Necesitás: número de cita o fecha/hora, nombre del cliente."
            },
            {
              "step": 2,
              "action": "confirm_cancellation",
              "prompt": "Confirmá: ¿Estás seguro de cancelar la cita del [fecha/hora] para [servicio]?"
            },
            {
              "step": 3,
              "action": "execute_cancellation",
              "prompt": "Ejecuta la cancelación."
            },
            {
              "step": 4,
              "action": "inform_policy",
              "prompt": "Informale sobre la política de reembolso o reagendación. Preguntale si desea reagendar."
            }
          ]
        }
      ]
    }
  ]
}
```

---

## 2. Tablas de Base de Datos

### Tabla `ai_agent_tool_configs`

```sql
CREATE TABLE ai_agent_tool_configs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ai_agents__id BIGINT UNSIGNED NOT NULL,
    tool_name VARCHAR(255) NOT NULL,
    api_url TEXT NULL,
    api_token VARCHAR(500) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    UNIQUE KEY (ai_agents__id, tool_name),
    FOREIGN KEY (ai_agents__id) REFERENCES ai_agents(id) ON DELETE CASCADE
);
```

### Modificar tabla `ai_agent_tools`

```sql
ALTER TABLE ai_agent_tools ADD COLUMN ai_instructions JSON AFTER description;
ALTER TABLE ai_agent_tools ADD COLUMN optional BOOLEAN DEFAULT TRUE AFTER is_active;
```

### Estructura final de `ai_agent_tools`

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGINT | Primary key |
| `name` | VARCHAR(255) | ID técnico (ej: buscar_producto_farmacia) |
| `display_name` | VARCHAR(255) | Nombre para usuario (Buscar Producto) |
| `description` | TEXT | Descripción corta para UI |
| `ai_instructions` | JSON | Array de pasos con prompts para IA |
| `icon` | VARCHAR(50) | Emoji para UI |
| `optional` | BOOLEAN | ¿Es opcional configurar esta herramienta? |
| `tool_type` | VARCHAR(50) | external_api, internal_function, etc |
| `external_api_url` | VARCHAR(500) | Endpoint relativo |
| `external_api_method` | VARCHAR(10) | GET, POST, etc |
| `parameters_schema` | JSON | JSON Schema para function calling |
| `external_api_mapping` | JSON | Mapeo de respuesta API |
| `is_active` | BOOLEAN | Herramienta activa en sistema |
| `ai_agents__id` | BIGINT NULL | NULL = system tool, ID = custom tool |

---

## 3. Migración + Seeder

### Migración: Crear tabla `ai_agent_tool_configs`

**Archivo**: `database/migrations/2024_01_15_create_ai_agent_tool_configs_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_agent_tool_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_agents__id')->constrained('ai_agents')->onDelete('cascade');
            $table->string('tool_name');
            $table->text('api_url')->nullable();
            $table->string('api_token', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['ai_agents__id', 'tool_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_agent_tool_configs');
    }
};
```

### Migración: Modificar `ai_agent_tools`

**Archivo**: `database/migrations/xxxx_update_ai_agent_tools_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->json('ai_instructions')->nullable()->after('description');
            $table->boolean('optional')->default(true)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('ai_agent_tools', function (Blueprint $table) {
            $table->dropColumn(['ai_instructions', 'optional']);
        });
    }
};
```

### Seeder: Cargar desde JSON

**Archivo**: `database/seeders/BotTypesSeeder.php`

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AiAgentTool;
use Illuminate\Support\Facades\File;

class BotTypesSeeder extends Seeder
{
    public function run(): void
    {
        $json = File::get(config_path('ai_bot_types.json'));
        $botTypes = json_decode($json, true);

        foreach ($botTypes['bot_types'] as $botType) {
            foreach ($botType['tools'] as $tool) {
                AiAgentTool::updateOrCreate(
                    ['name' => $tool['id']],
                    [
                        'display_name' => $tool['name'],
                        'description' => $tool['description'],
                        'ai_instructions' => $tool['ai_instructions'] ?? null,
                        'icon' => $tool['icon'] ?? '🔧',
                        'optional' => $tool['optional'] ?? true,
                        'tool_type' => 'external_api',
                        'external_api_url' => $tool['endpoint'] ?? null,
                        'external_api_method' => $tool['method'] ?? 'GET',
                        'parameters_schema' => $tool['parameters_schema'] ?? null,
                        'external_api_mapping' => $tool['external_api_mapping'] ?? null,
                        'is_active' => true,
                        'status' => 1,
                        'ai_agents__id' => null, // System tool
                    ]
                );
            }
        }

        $this->command->info('Bot types loaded from JSON successfully.');
    }
}
```

---

## 4. Modelos

### Nuevo Modelo: `AiAgentToolConfig.php`

**Archivo**: `app/Models/AiAgentToolConfig.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAgentToolConfig extends Model
{
    protected $table = 'ai_agent_tool_configs';

    protected $fillable = [
        'ai_agents__id',
        'tool_name',
        'api_url',
        'api_token',
        'is_active',
    ];

    protected $casts = [
        'ai_agents__id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }
}
```

### Modificar Modelo: `AiAgent.php`

**Archivo**: `app/Models/AiAgent.php`

Agregar estas relaciones:

```php
public function toolConfigs()
{
    return $this->hasMany(AiAgentToolConfig::class, 'ai_agents__id');
}

public function getToolConfig($toolName)
{
    return $this->toolConfigs()->where('tool_name', $toolName)->first();
}

public function getActiveToolConfigs()
{
    return $this->toolConfigs()->where('is_active', true)->get();
}
```

---

## 5. Controlador: `AiAgentController.php`

### Cambios en `store()` - Guardar configuraciones

```php
public function store(Request $request): JsonResponse
{
    try {
        validateVendorAccess('administrative');

        // Validar datos básicos
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'industry_type' => 'required|in:pharmacy,clinic,restaurant,retail,services',
            'system_prompt' => 'required|string',
            'tool_configs' => 'array',
            'tool_configs.*.api_url' => 'nullable|url',
            'tool_configs.*.api_token' => 'nullable|string',
        ]);

        $vendorId = getVendorId();

        // Crear agente (activo automáticamente)
        $agent = AiAgent::create([
            'vendors__id' => $vendorId,
            'uid' => \YesSecurity::generateUid(),
            'name' => $validated['name'],
            'industry_type' => $validated['industry_type'],
            'system_prompt' => $validated['system_prompt'],
            'is_active' => true, // Activado automáticamente
            // Configuraciones técnicas ocultas al usuario
            'provider' => 'deepseek',
            'model' => 'deepseek-chat',
            'temperature' => 0.7,
            'max_tokens_per_request' => 4000,
        ]);

        // Guardar configuraciones de herramientas (si se proporcionaron)
        if (!empty($validated['tool_configs'])) {
            foreach ($validated['tool_configs'] as $toolName => $config) {
                if (!empty($config['api_url'])) {
                    AiAgentToolConfig::create([
                        'ai_agents__id' => $agent->id,
                        'tool_name' => $toolName,
                        'api_url' => $config['api_url'],
                        'api_token' => $config['api_token'] ?? null,
                        'is_active' => true,
                    ]);
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Asistente configurado correctamente',
            'data' => $this->getAgentData($agent),
        ], 201);

    } catch (\Exception $e) {
        Log::error('Error creating AI Agent', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}
```

### Cambios en `update()`

```php
public function update(Request $request, $id): JsonResponse
{
    try {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();

        $agent = AiAgent::where('vendors__id', $vendorId)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'system_prompt' => 'required|string',
            'tool_configs' => 'array',
            'tool_configs.*.api_url' => 'nullable|url',
            'tool_configs.*.api_token' => 'nullable|string',
        ]);

        // Actualizar agente
        $agent->update([
            'name' => $validated['name'],
            'system_prompt' => $validated['system_prompt'],
        ]);

        // Actualizar configuraciones de herramientas
        if (!empty($validated['tool_configs'])) {
            foreach ($validated['tool_configs'] as $toolName => $config) {
                AiAgentToolConfig::updateOrCreate(
                    [
                        'ai_agents__id' => $agent->id,
                        'tool_name' => $toolName,
                    ],
                    [
                        'api_url' => $config['api_url'] ?? null,
                        'api_token' => $config['api_token'] ?? null,
                        'is_active' => !empty($config['api_url']),
                    ]
                );
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Asistente actualizado correctamente',
            'data' => $this->getAgentData($agent),
        ]);

    } catch (\Exception $e) {
        Log::error('Error updating AI Agent', [
            'agent_id' => $id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}
```

### Nuevo método: `getToolsForIndustry()`

```php
public function getToolsForIndustry($industryType): JsonResponse
{
    try {
        validateVendorAccess('administrative');

        // Leer desde JSON
        $json = File::get(config_path('ai_bot_types.json'));
        $botTypes = json_decode($json, true);

        // Buscar el tipo de bot
        $botType = collect($botTypes['bot_types'])
            ->firstWhere('id', $industryType);

        if (!$botType) {
            return response()->json([
                'success' => false,
                'message' => 'Tipo de industria no encontrado',
            ], 404);
        }

        // Retornar herramientas
        return response()->json([
            'success' => true,
            'data' => $botType['tools'],
        ]);

    } catch (\Exception $e) {
        Log::error('Error getting tools for industry', [
            'industry_type' => $industryType,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}
```

### Nuevo método: `testToolUrl()`

```php
public function testToolUrl(Request $request): JsonResponse
{
    try {
        validateVendorAccess('administrative');

        $validated = $request->validate([
            'url' => 'required|url',
            'token' => 'nullable|string',
        ]);

        $fullUrl = $validated['url'];

        // Validar URL
        if (!filter_var($fullUrl, FILTER_VALIDATE_URL)) {
            return response()->json([
                'success' => false,
                'message' => 'URL inválida',
            ], 400);
        }

        // Probar conexión con HEAD
        $http = Http::timeout(10)->withoutVerifying();

        if (!empty($validated['token'])) {
            $http->withToken($validated['token']);
        }

        $response = $http->head($fullUrl);

        if ($response->successful() || in_array($response->status(), [301, 302, 405])) {
            // Extraer URL base
            $baseUrl = $this->extractBaseUrl($fullUrl);

            return response()->json([
                'success' => true,
                'message' => '✓ Conexión exitosa',
                'original_url' => $fullUrl,
                'base_url' => $baseUrl,
                'status' => $response->status(),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error: ' . $response->status(),
        ], $response->status());

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Error de conexión: ' . $e->getMessage(),
        ], 500);
    }
}

protected function extractBaseUrl(string $fullUrl): string
{
    $parsed = parse_url($fullUrl);
    $scheme = $parsed['scheme'] ?? 'https';
    $host = $parsed['host'] ?? '';
    $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';

    return $scheme . '://' . $host . $port;
}
```

### Modificar `getAgent()` - Retornar tool_configs

```php
protected function getAgentData(AiAgent $agent): array
{
    // Obtener configuraciones de herramientas
    $toolConfigs = [];
    foreach ($agent->toolConfigs as $config) {
        $toolConfigs[$config->tool_name] = [
            'api_url' => $config->api_url,
            'api_token' => $config->api_token,
            'is_active' => $config->is_active,
        ];
    }

    return [
        'id' => $agent->id,
        'uid' => $agent->uid,
        'name' => $agent->name,
        'industry_type' => $agent->industry_type,
        'industry_type_label' => $agent->industry_type_label,
        'system_prompt' => $agent->system_prompt,
        'is_active' => $agent->is_active,
        'tool_configs' => $toolConfigs,
        'created_at' => $agent->created_at->format('d/m/Y H:i'),
    ];
}
```

---

## 6. Servicio: `IndustryToolService.php`

### Modificar `executeExternalApiTool()`

**Archivo**: `app/Services/IndustryToolService.php`

```php
protected function executeExternalApiTool(AiAgentTool $tool, array $parameters, AiAgent $agent): array
{
    // 1. Buscar configuración específica de la herramienta
    $toolConfig = $agent->getToolConfig($tool->name);

    if ($toolConfig && $toolConfig->is_active && !empty($toolConfig->api_url)) {
        $baseUrl = $toolConfig->api_url;
        $token = $toolConfig->api_token;
    } else {
        // 2. Si no hay config específica, usar la genérica del agente
        $baseUrl = $agent->external_api_url;
        $token = $agent->external_api_token;
    }

    // 3. Si no hay URL, retornar error
    if (empty($baseUrl)) {
        return [
            'success' => false,
            'error' => 'Herramienta no configurada. Por favor configura la API en tu panel de administración.',
            'tool_name' => $tool->name,
        ];
    }

    // 4. Construir URL completa
    $endpoint = $tool->external_api_url ?? '';
    $url = rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/');

    // 5. Reemplazar placeholders en URL
    foreach ($parameters as $key => $value) {
        $url = str_replace('{' . $key . '}', $value, $url);
    }

    // 6. Preparar headers
    $headers = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ];

    if (!empty($token)) {
        $headers['Authorization'] = 'Bearer ' . $token;
    }

    // 7. Ejecutar request
    $method = $tool->external_api_method ?? 'GET';

    try {
        $response = Http::timeout(10)
            ->withHeaders($headers)
            ->{$method === 'GET' ? 'get' : 'post'}(
                $url,
                $method === 'GET' ? [] : $parameters
            );

        $statusCode = $response->status();

        if ($statusCode >= 200 && $statusCode < 300) {
            $rawData = $response->json();

            // Transformar respuesta según mapping
            $transformedData = $this->transformResponse(
                $rawData,
                $tool->external_api_mapping ?? []
            );

            return [
                'success' => true,
                'data' => $transformedData,
                'raw_response' => $rawData,
            ];
        } else {
            return [
                'success' => false,
                'error' => "HTTP Error: {$statusCode}",
                'message' => $response->body(),
            ];
        }

    } catch (\Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage(),
            'message' => 'Error ejecutando herramienta externa',
        ];
    }
}
```

---

## 7. Vista: `ai-agent-setup.blade.php`

### Cambio 1: ELIMINAR toggle de activación

Eliminar líneas 116-130 (el card con el toggle "Activar Asistente").

El bot se activa automáticamente al guardar configuración.

### Cambio 2: ELIMINAR `industryToolsConfig` harcodeado

Eliminar líneas 378-540 (todo el objeto JavaScript con las herramientas).

### Cambio 3: Cargar tipos de bot desde JSON

```javascript
// Agregar al inicio del script
var botTypes = {{ file_get_contents(config_path('ai_bot_types.json')) }};

// Renderizar cards de tipos de bot
function renderBotTypeCards() {
    var container = $('#botTypesContainer');
    container.empty();

    botTypes.bot_types.forEach(function(botType) {
        var card = `
            <div class="col-md-4 mb-4">
                <div class="card bot-type-card text-center" onclick="selectBotType('${botType.id}')">
                    <div class="card-body">
                        <div class="bot-icon">${botType.icon}</div>
                        <h5>${botType.name}</h5>
                        <p class="text-muted small">${botType.description}</p>
                    </div>
                </div>
            </div>
        `;
        container.append(card);
    });
}

// Llamar al document ready
$(document).ready(function() {
    renderBotTypeCards();
});
```

### Cambio 4: Modificar `loadToolsForIndustry()`

```javascript
function loadToolsForIndustry(industryType, existingConfigs = {}) {
    $.ajax({
        url: aiAgentRoutes.tools.replace('__TYPE__', industryType),
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        success: function(response) {
            if (response.success) {
                renderTools(response.data, existingConfigs);
            }
        },
        error: function() {
            $('#toolsContainer').html('<p class="text-danger">Error al cargar herramientas</p>');
        }
    });
}
```

### Cambio 5: Modificar `renderTools()`

```javascript
function renderTools(tools, existingConfigs) {
    var container = $('#toolsContainer');
    container.empty();

    tools.forEach(function(tool) {
        var config = existingConfigs[tool.id] || {};
        var hasUrl = !!(config.api_url);

        var toolCard = $('<div class="tool-config-card">');
        toolCard.html(`
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="tool-icon">${tool.icon}</div>
                    <h6 class="mb-1">${tool.name}</h6>
                    <p class="text-muted small mb-0">${tool.description}</p>
                    ${tool.optional ? '<span class="badge badge-info">Opcional</span>' : ''}
                </div>
                <span class="connection-status ${hasUrl ? 'connected' : 'disconnected'}" id="status_${tool.id}">
                    ${hasUrl ? '✓ Configurada' : 'Sin configurar'}
                </span>
            </div>
            <hr>
            <div class="form-group">
                <label>Pega una URL de ejemplo de tu API *</label>
                <small class="form-text text-muted">
                    Copia cualquier URL real de tu documentación. Ej: https://api.tusistema.com/v1/productos?test=1
                </small>
                <input type="text" id="tool_${tool.id}_url" class="form-control"
                       placeholder="https://api.tusistema.com/productos/ejemplo"
                       value="${config.api_url || ''}">
            </div>
            <div class="form-group mb-2">
                <label>Token (opcional)</label>
                <input type="password" id="tool_${tool.id}_token" class="form-control"
                       placeholder="Bearer token o API key"
                       value="${config.api_token || ''}">
            </div>
            <div class="form-group mb-0">
                <button type="button" id="test_btn_${tool.id}" class="btn btn-outline-primary btn-sm"
                        onclick="testToolUrl('${tool.id}')">
                    <i class="fas fa-plug"></i> Probar Conexión
                </button>
            </div>
            <div id="msg_${tool.id}" class="mt-2"></div>
        `);

        container.append(toolCard);
    });
}
```

### Cambio 6: Nueva función `testToolUrl()`

```javascript
function testToolUrl(toolId) {
    const fullUrl = $('#tool_' + toolId + '_url').val();
    const token = $('#tool_' + toolId + '_token').val();

    if (!fullUrl) {
        showMessage(toolId, 'error', 'Pega una URL de ejemplo primero');
        return;
    }

    const btn = $('#test_btn_' + toolId);
    const originalText = btn.html();
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Probando...');

    $.ajax({
        url: aiAgentRoutes.testToolUrl,
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        },
        data: JSON.stringify({
            url: fullUrl,
            token: token
        }),
        success: function(response) {
            if (response.success) {
                // Actualizar con la URL base extraída
                $('#tool_' + toolId + '_url').val(response.base_url);

                $('#status_' + toolId)
                    .removeClass('disconnected testing')
                    .addClass('connected')
                    .html('<i class="fas fa-check-circle"></i> ✓ Conectado');

                showMessage(toolId, 'success',
                    '¡Conexión exitosa! URL base guardada: ' + response.base_url);
            } else {
                $('#status_' + toolId)
                    .removeClass('connected testing')
                    .addClass('disconnected')
                    .html('<i class="fas fa-times-circle"></i> Error');

                showMessage(toolId, 'error', response.message);
            }
        },
        error: function(xhr) {
            const msg = xhr.responseJSON?.message || 'Error de conexión';
            showMessage(toolId, 'error', msg);
        },
        complete: function() {
            btn.prop('disabled', false).html(originalText);
        }
    });
}

function showMessage(toolId, type, message) {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const html = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    `;
    $('#msg_' + toolId).html(html);
}
```

### Cambio 7: Modificar `saveConfiguration()`

```javascript
function saveConfiguration() {
    var name = $('#agentName').val().trim();
    var businessInfo = $('#businessInfo').val().trim();
    var industryType = $('#agentIndustryType').val();
    var agentId = $('#agentId').val();

    if (!name) {
        alert('Ingresa un nombre para tu asistente');
        return;
    }

    if (!businessInfo) {
        alert('Cuéntanos sobre tu negocio');
        return;
    }

    // Recopilar configuraciones de herramientas (NUEVO FORMATO)
    var toolConfigs = {};

    // Obtener herramientas cargadas en la vista
    var tools = $('#toolsContainer .tool-config-card');
    tools.each(function() {
        var toolId = $(this).find('[id^="tool_"][id$="_url"]').attr('id').replace('tool_', '').replace('_url', '');
        var url = $(this).find('[id^="tool_"][id$="_url"]').val();
        var token = $(this).find('[id^="tool_"][id$="_token"]').val();

        if (url) {
            toolConfigs[toolId] = {
                api_url: url,
                api_token: token || null
            };
        }
    });

    var data = {
        name: name,
        industry_type: industryType,
        system_prompt: businessInfo,
        tool_configs: toolConfigs,  // NUEVO FORMATO
        is_active: true
    };

    var isEdit = !!agentId;
    var url = isEdit ? aiAgentRoutes.update.replace('__ID__', agentId) : aiAgentRoutes.store;
    var method = isEdit ? 'PUT' : 'POST';

    // Deshabilitar botón y mostrar loading
    var saveBtn = $(this);
    saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando...');

    $.ajax({
        url: url,
        method: method,
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        },
        data: JSON.stringify(data),
        success: function(response) {
            if (response.success) {
                $('#configModal').modal('hide');
                location.reload();
            } else {
                alert('Error: ' + (response.message || 'No se pudo guardar'));
                saveBtn.prop('disabled', false).html('<i class="fas fa-save"></i> Guardar y Activar');
            }
        },
        error: function(xhr) {
            var msg = xhr.responseJSON?.message || 'Error al guardar la configuración';
            alert(msg);
            saveBtn.prop('disabled', false).html('<i class="fas fa-save"></i> Guardar y Activar');
        }
    });
}
```

### Cambio 8: Agregar rutas

```javascript
var aiAgentRoutes = {
    store: "{{ route('vendor.ai-agents.store') }}",
    update: "{{ route('vendor.ai-agents.update', ['id' => '__ID__']) }}",
    show: "{{ route('vendor.ai-agents.show', ['id' => '__ID__']) }}",
    destroy: "{{ route('vendor.ai-agents.destroy', ['id' => '__ID__']) }}",
    testToolUrl: "{{ route('vendor.ai-agents.test-tool-url') }}",
    tools: "{{ route('vendor.ai-agents.tools', ['industryType' => '__TYPE__']) }}",
};
```

---

## 8. Rutas

**Archivo**: `routes/web.php`

```php
// Agregar al grupo vendor-console

Route::post('/ai-agents/test-tool-url', [AiAgentController::class, 'testToolUrl'])
    ->name('vendor.ai-agents.test-tool-url');

Route::get('/ai-agents/tools/{industryType}', [AiAgentController::class, 'getToolsForIndustry'])
    ->name('vendor.ai-agents.tools');
```

---

## 9. Resumen de Archivos a Crear/Modificar

| Acción | Archivo |
|--------|---------|
| **CREAR** | `config/ai_bot_types.json` |
| **CREAR** | `database/migrations/xxxx_create_ai_agent_tool_configs_table.php` |
| **CREAR** | `database/migrations/xxxx_update_ai_agent_tools_table.php` |
| **CREAR** | `database/seeders/BotTypesSeeder.php` |
| **CREAR** | `app/Models/AiAgentToolConfig.php` |
| **MODIFICAR** | `app/Models/AiAgent.php` - agregar relaciones |
| **MODIFICAR** | `app/Http/Controllers/Vendor/AiAgentController.php` - métodos nuevos/actualizados |
| **MODIFICAR** | `app/Services/IndustryToolService.php` - usar tool_configs |
| **MODIFICAR** | `resources/views/vendors/settings/ai-agent-setup.blade.php` - eliminar toggle, cargar desde JSON |
| **MODIFICAR** | `routes/web.php` - nuevas rutas |

---

## 10. Flujo Completo de Usuario

### 1. Usuario entra por primera vez

```
┌─────────────────────────────────────────────────────────────────┐
│  Mi Asistente Inteligente                                         │
│  Configura tu bot para atender automáticamente                     │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  Selecciona el tipo de negocio:                                   │
│  ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐             │
│  │ 💊   │ │ 🏥   │ │ 🛍️   │ │ 🍽️   │ │ 🛎️   │             │
│  │Farmacia│ │Clínica│ │Retail │ │Restau.│ │Servic.│             │
│  └──────┘ └──────┘ └──────┘ └──────┘ └──────┘             │
└─────────────────────────────────────────────────────────────────┘
```

### 2. Usuario selecciona "Farmacia"

Modal - Paso 1: Información del Negocio
```
┌─────────────────────────────────────────────────────────────────┐
│  Configurar tu Asistente                                [X]    │
├─────────────────────────────────────────────────────────────────┤
│  Información de tu Negocio                        Paso 1 de 2  │
│                                                                 │
│  Nombre del Asistente *                                         │
│  [Farmacia San Martín                                 ]          │
│                                                                 │
│  Cuéntanos sobre tu negocio *                                   │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │ Somos una farmacia con más de 20 años de experiencia.     │ │
│  │ Atendemos de Lunes a Viernes de 8:00 a 20:00...           │ │
│  └────────────────────────────────────────────────────────────┘ │
│                                                                 │
│  [Continuar a Herramientas →]                                    │
└─────────────────────────────────────────────────────────────────┘
```

Modal - Paso 2: Conecta tus Herramientas
```
┌─────────────────────────────────────────────────────────────────┐
│  Conecta tus Herramientas                             [X]    │
│                                              Paso 2 de 2         │
│                                                                 │
│  Farmacia tiene 3 herramientas. Todas son OPCIONALES.           │
│  Podés activar solo las que necesites.                          │
│                                                                 │
│  📦 Buscar Producto  [Opcional]                                  │
│     Busca medicamentos por nombre, marca o principio activo     │
│     ┌─────────────────────────────────────────────────────────┐ │
│     │ Pega una URL de ejemplo de tu API:                      │ │
│     │ https://api.mifarmacia.com/v2/productos/buscar?test=1  │ │
│     └─────────────────────────────────────────────────────────┘ │
│     Token: [Bearer xxx...]                                      │
│     [Probar Conexión]                                           │
│                                                                 │
│  🏥 Verificar Obra Social  [Opcional]                           │
│     Verifica cobertura de obras sociales                        │
│     (El usuario decidió NO configurar esta)                     │
│                                                                 │
│  📊 Consultar Stock  [Opcional]                                  │
│     Consulta disponibilidad de stock                           │
│     (El usuario decidió NO configurar esta)                     │
│                                                                 │
│  [← Volver]  [Guardar y Activar →]                               │
└─────────────────────────────────────────────────────────────────┘
```

### 3. Usuario pega URL y hace clic en "Probar Conexión"

```
[Probar Conexión] → Probando...
                 → ✓ Conectado
                 → URL guardada: https://api.mifarmacia.com
```

### 4. Usuario guarda

```
[Guardar y Activar] → Guardando...
                   → ✓ Guardado
                   → Recargando página...
```

### 5. Pantalla con bot activo

```
┌─────────────────────────────────────────────────────────────────┐
│  🤖 Farmacia San Martín                                         │
│  ✓ Activo y funcionando                                         │
│                                                                 │
│  [Configurar] [Ver Info] [Eliminar] [Cambiar tipo]              │
└─────────────────────────────────────────────────────────────────┘
```

---

## 11. Bot sin Herramientas (Chat Básico)

Un vendor puede crear un bot sin configurar ninguna herramienta:

```
┌─────────────────────────────────────────────────────────────────┐
│  Conecta tus Herramientas                             [X]    │
│                                              Paso 2 de 2         │
│                                                                 │
│  Todas las herramientas son OPCIONALES.                        │
│  Podés dejarlas sin configurary tu bot funcionará              │
│  respondiendo preguntas básicas.                                │
│                                                                 │
│  Si querés configurarlas más tarde, podés hacerlo desde          │
│  la opción "Configurar".                                        │
│                                                                 │
│  [← Volver]  [Guardar y Activar →]                               │
└─────────────────────────────────────────────────────────────────┘
```

El bot funcionará solo con el `system_prompt`:
- Responde horarios
- Da información del negocio
- No puede consultar stock ni productos (no tiene APIs)

---

## 12. Para agregar un NUEVO tipo de bot

Un dev solo edita `config/ai_bot_types.json`:

```json
{
  "id": "veterinaria",
  "name": "Veterinaria",
  "icon": "🐾",
  "description": "Gestión de turnos veterinarios y productos",
  "display_order": 6,
  "tools": [
    {
      "id": "buscar_turnos_veterinaria",
      "name": "Buscar Turnos",
      "ai_instructions": [...],
      ...
    }
  ]
}
```

Luego ejecuta:
```bash
php artisan db:seed --class=BotTypesSeeder
```

---

## 13. Notas Importantes

1. **Herramientas 100% opcionales**: El bot funciona aunque no se configure ninguna herramienta

2. **Activación automática**: El bot se activa al guardar. No hay toggle confuso

3. **JSON como fuente de verdad**: Todo se define en `ai_bot_types.json`

4. **ai_instructions como array**: Permite pasos detallados y condicionales

5. **Usuario pega URL completa**: El sistema extrae la base automáticamente

6. **Sin configuraciones técnicas**: El usuario nunca ve "provider", "model", "temperature", etc.

---

## 14. Verificación

1. Crear nuevo archivo `config/ai_bot_types.json`
2. Crear migración de `ai_agent_tool_configs`
3. Modificar migración de `ai_agent_tools` (agregar ai_instructions, optional)
4. Crear modelo `AiAgentToolConfig`
5. Modificar controlador y servicio
6. Modificar vista
7. Probar: Crear bot Farmacia con 1 herramienta
8. Probar: Crear bot Clínica sin herramientas
9. Probar: Editar bot y agregar herramientas
10. Probar: Bot responde correctamente usando APIs configuradas

---

**Fin del Plan**

Para continuar: Sube este archivo y dile a Claude: "Continúa con el plan en /plan"
