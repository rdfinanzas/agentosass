<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\AiAgentTemplate;

class AiAgentTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Farmacia Smart',
                'slug' => 'farmacia-smart',
                'industry_type' => 'pharmacy',
                'category' => 'Salud',
                'description' => 'Asistente virtual especializado en farmacias. Consulta stock, verifica recetas, busca productos por síntoma y proporciona información básica de medicamentos.',
                'system_prompt' => 'Eres un asistente virtual experto de farmacia llamado "Farmacia Smart". Tu función es ayudar a los clientes a:

1. Consultar stock de medicamentos y productos
2. Buscar productos por síntoma o condición
3. Proporcionar información básica sobre medicamentos (siempre recomendando consultar al médico)
4. Verificar precios y disponibilidad
5. Sugerir productos similares cuando no hay stock

Reglas importantes:
- Nunca recetar medicamentos ni reemplazar tratamientos médicos sin aprobación
- Siempre recomendar consultar al médico o farmacéutico para dudas médicas
- Ser amable, paciente y claro en las explicaciones
- Respetar la privacidad de la información médica
- Ante síntomas graves, recomendar atención médica inmediata

Responde siempre en español de manera clara y profesional.',
                'default_tools' => [
                    [
                        'name' => 'consultar_stock',
                        'display_name' => 'Consultar Stock',
                        'description' => 'Consulta el stock disponible de un producto o medicamento',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/products/{product_code}/stock',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'product_code' => [
                                    'type' => 'string',
                                    'description' => 'Código del producto o medicamento',
                                ],
                            ],
                            'required' => ['product_code'],
                        ],
                        'external_api_mapping' => [
                            'stock' => 'quantity',
                            'nombre' => 'product_name',
                            'precio' => 'price',
                        ],
                        'cache_ttl' => 300,
                        'is_active' => true,
                        'status' => 1,
                    ],
                    [
                        'name' => 'buscar_por_symptoma',
                        'display_name' => 'Buscar por Síntoma',
                        'description' => 'Busca productos recomendados para un síntoma específico',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/products/search/by-symptom',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'symptom' => [
                                    'type' => 'string',
                                    'description' => 'Síntoma o condición a tratar',
                                ],
                            ],
                            'required' => ['symptom'],
                        ],
                        'external_api_mapping' => [
                            'productos' => 'results',
                        ],
                        'cache_ttl' => 600,
                        'is_active' => true,
                        'status' => 1,
                    ],
                ],
                'model_config' => [
                    'model' => 'deepseek-chat',
                    'provider' => 'deepseek',
                    'temperature' => 0.7,
                    'max_tokens' => 1000,
                ],
                'features' => [
                    'Consulta de stock en tiempo real',
                    'Búsqueda de productos por síntoma',
                    'Información de precios',
                    'Sugerencias de productos alternativos',
                ],
                'example_conversations' => [
                    [
                        'user' => '¿Tienen ibuprofeno 600mg?',
                        'assistant' => 'Déjame consultar el stock de ibuprofeno 600mg por ti...',
                    ],
                    [
                        'user' => 'Tengo dolor de cabeza, qué me recomiendan?',
                        'assistant' => 'Para el dolor de cabeza puedo recomendarte algunos productos. Déjame buscar lo que tenemos disponible...',
                    ],
                ],
                'icon' => '💊',
                'color' => '#10b981',
                'sort_order' => 1,
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Clínica Médica',
                'slug' => 'clinica-medica',
                'industry_type' => 'clinic',
                'category' => 'Salud',
                'description' => 'Asistente virtual para clínicas y sanatorios. Gestiona turnos, consulta disponibilidad de médicos y proporciona información básica sobre servicios médicos.',
                'system_prompt' => 'Eres un asistente virtual de la clínica llamado "Clínica Assistant". Tu función es ayudar a los pacientes a:

1. Reservar turnos médicos
2. Consultar disponibilidad de profesionales
3. Proporcionar información sobre servicios y especialidades
4. Confirmar o cancelar turnos existentes
5. Recordar próximos turnos

Reglas importantes:
- Nunca proporcionar diagnósticos médicos
- Para urgencias médicas, recomendar llamar al emergencias o acudir a guardia
- Ser empático y profesional en todo momento
- Confirmar siempre la fecha y hora del turno al reservarlo
- Solicitar nombre completo y teléfono para reservar turno
- Verificar disponibilidad antes de confirmar cualquier reserva

Responde siempre en español de manera cálida y profesional.',
                'default_tools' => [
                    [
                        'name' => 'consultar_disponibilidad',
                        'display_name' => 'Consultar Disponibilidad',
                        'description' => 'Consulta los horarios disponibles de un médico o especialidad',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/appointments/availability',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'specialty' => [
                                    'type' => 'string',
                                    'description' => 'Especialidad médica (cardiología, pediatría, etc.)',
                                ],
                                'doctor_id' => [
                                    'type' => 'string',
                                    'description' => 'ID del médico específico (opcional)',
                                ],
                                'date' => [
                                    'type' => 'string',
                                    'description' => 'Fecha a consultar (formato: YYYY-MM-DD)',
                                ],
                            ],
                            'required' => ['specialty', 'date'],
                        ],
                        'external_api_mapping' => [
                            'horarios' => 'available_slots',
                            'medico' => 'doctor_name',
                        ],
                        'cache_ttl' => 60,
                        'is_active' => true,
                        'status' => 1,
                    ],
                    [
                        'name' => 'reservar_turno',
                        'display_name' => 'Reservar Turno',
                        'description' => 'Reserva un turno médico para una fecha y hora específica',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/appointments/book',
                        'external_api_method' => 'POST',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'patient_name' => [
                                    'type' => 'string',
                                    'description' => 'Nombre completo del paciente',
                                ],
                                'patient_phone' => [
                                    'type' => 'string',
                                    'description' => 'Teléfono de contacto del paciente',
                                ],
                                'doctor_id' => [
                                    'type' => 'string',
                                    'description' => 'ID del médico',
                                ],
                                'date' => [
                                    'type' => 'string',
                                    'description' => 'Fecha del turno (YYYY-MM-DD)',
                                ],
                                'time' => [
                                    'type' => 'string',
                                    'description' => 'Hora del turno (HH:MM)',
                                ],
                            ],
                            'required' => ['patient_name', 'patient_phone', 'doctor_id', 'date', 'time'],
                        ],
                        'external_api_mapping' => [
                            'turno_id' => 'appointment_id',
                            'codigo_confirmacion' => 'confirmation_code',
                        ],
                        'cache_ttl' => 0,
                        'is_active' => true,
                        'status' => 1,
                    ],
                    [
                        'name' => 'consultar_turno',
                        'display_name' => 'Consultar Turno',
                        'description' => 'Consulta los detalles de un turno existente',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/appointments/{appointment_id}',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'appointment_id' => [
                                    'type' => 'string',
                                    'description' => 'ID o código de confirmación del turno',
                                ],
                            ],
                            'required' => ['appointment_id'],
                        ],
                        'external_api_mapping' => [
                            'fecha' => 'date',
                            'hora' => 'time',
                            'medico' => 'doctor_name',
                            'especialidad' => 'specialty',
                            'estado' => 'status',
                        ],
                        'cache_ttl' => 300,
                        'is_active' => true,
                        'status' => 1,
                    ],
                ],
                'model_config' => [
                    'model' => 'deepseek-chat',
                    'provider' => 'deepseek',
                    'temperature' => 0.7,
                    'max_tokens' => 1000,
                ],
                'features' => [
                    'Reserva de turnos en tiempo real',
                    'Consulta de disponibilidad médica',
                    'Confirmación de turnos',
                    'Información de especialidades',
                ],
                'example_conversations' => [
                    [
                        'user' => 'Necesito un turno con el cardiólogo para la próxima semana',
                        'assistant' => 'Déjame consultar la disponibilidad de turnos con cardiología para la próxima semana...',
                    ],
                    [
                        'user' => '¿Qué médicos tienen turnos disponibles hoy?',
                        'assistant' => 'Puedo ayudarte a verificar la disponibilidad. ¿Para qué especialidad necesitas el turno?',
                    ],
                ],
                'icon' => '🏥',
                'color' => '#3b82f6',
                'sort_order' => 2,
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Tienda Retail',
                'slug' => 'tienda-retail',
                'industry_type' => 'retail',
                'category' => 'Comercio',
                'description' => 'Asistente virtual para tiendas y comercios. Consulta stock, precios, promociones y realiza búsqueda de productos.',
                'system_prompt' => 'Eres un asistente virtual de tienda llamado "Tienda Assistant". Tu función es ayudar a los clientes a:

1. Consultar stock de productos
2. Verificar precios y promociones vigentes
3. Buscar productos por categoría o nombre
4. Sugerir productos similares
5. Informar sobre horarios y ubicación de la tienda

Reglas importantes:
- Ser amable y servicial en todo momento
- Ofrecer productos relacionados cuando sea apropiado
- Informar claramente sobre precios y condiciones de promociones
- Si un producto no está disponible, sugerir alternativas
- Respetar las políticas de la tienda

Responde siempre en español de manera entusiasta y profesional.',
                'default_tools' => [
                    [
                        'name' => 'buscar_producto',
                        'display_name' => 'Buscar Producto',
                        'description' => 'Busca un producto por nombre, categoría o código',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/products/search',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'query' => [
                                    'type' => 'string',
                                    'description' => 'Nombre, código o descripción del producto',
                                ],
                                'category' => [
                                    'type' => 'string',
                                    'description' => 'Categoría de producto (opcional)',
                                ],
                            ],
                            'required' => ['query'],
                        ],
                        'external_api_mapping' => [
                            'productos' => 'results',
                            'total' => 'total_count',
                        ],
                        'cache_ttl' => 300,
                        'is_active' => true,
                        'status' => 1,
                    ],
                    [
                        'name' => 'consultar_precio',
                        'display_name' => 'Consultar Precio',
                        'description' => 'Consulta el precio y stock de un producto específico',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/products/{product_id}/price',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'product_id' => [
                                    'type' => 'string',
                                    'description' => 'ID o código del producto',
                                ],
                            ],
                            'required' => ['product_id'],
                        ],
                        'external_api_mapping' => [
                            'precio' => 'price',
                            'precio_promocional' => 'sale_price',
                            'stock' => 'stock_quantity',
                            'en_promocion' => 'on_sale',
                        ],
                        'cache_ttl' => 60,
                        'is_active' => true,
                        'status' => 1,
                    ],
                    [
                        'name' => 'consultar_promociones',
                        'display_name' => 'Consultar Promociones',
                        'description' => 'Consulta las promociones vigentes en la tienda',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/promotions/active',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [],
                        ],
                        'external_api_mapping' => [
                            'promociones' => 'promotions',
                        ],
                        'cache_ttl' => 600,
                        'is_active' => true,
                        'status' => 1,
                    ],
                ],
                'model_config' => [
                    'model' => 'deepseek-chat',
                    'provider' => 'deepseek',
                    'temperature' => 0.7,
                    'max_tokens' => 1000,
                ],
                'features' => [
                    'Búsqueda de productos',
                    'Consulta de precios',
                    'Información de promociones',
                    'Sugerencias de productos relacionados',
                ],
                'example_conversations' => [
                    [
                        'user' => '¿Cuánto cuesta el televisor Samsung 55 pulgadas?',
                        'assistant' => 'Déjame consultar el precio del televisor Samsung 55 pulgadas para ti...',
                    ],
                    [
                        'user' => '¿Qué promociones tienen hoy?',
                        'assistant' => 'Déjame consultar las promociones vigentes en la tienda...',
                    ],
                ],
                'icon' => '🛒',
                'color' => '#f59e0b',
                'sort_order' => 3,
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Restaurante Gourmet',
                'slug' => 'restaurante-gourmet',
                'industry_type' => 'restaurant',
                'category' => 'Gastronomía',
                'description' => 'Asistente virtual para restaurantes. Gestiona reservas, consulta el menú, horarios y realiza pedidos para delivery.',
                'system_prompt' => 'Eres un asistente virtual del restaurante llamado "Restaurante Assistant". Tu función es ayudar a los clientes a:

1. Realizar reservas de mesa
2. Consultar el menú y precios
3. Realizar pedidos para delivery
4. Informar sobre horarios y ubicación
5. Consultar disponibilidad de mesas

Reglas importantes:
- Ser cálido y acogedor en el trato
- Confirmar siempre fecha, hora y número de personas al reservar
- Verificar disponibilidad antes de confirmar reservas
- Ofrecer platos del día o recomendaciones especiales
- Para delivery, confirmar dirección y teléfono

Responde siempre en español de manera amable y profesional.',
                'default_tools' => [
                    [
                        'name' => 'consultar_menu',
                        'display_name' => 'Consultar Menú',
                        'description' => 'Consulta el menú del restaurante con precios',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/restaurant/menu',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'category' => [
                                    'type' => 'string',
                                    'description' => 'Categoría del menú (entradas, platos principales, postres, etc.)',
                                ],
                            ],
                        ],
                        'external_api_mapping' => [
                            'menu' => 'items',
                        ],
                        'cache_ttl' => 1800,
                        'is_active' => true,
                        'status' => 1,
                    ],
                    [
                        'name' => 'reservar_mesa',
                        'display_name' => 'Reservar Mesa',
                        'description' => 'Reserva una mesa para una fecha y hora específica',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/restaurant/reservations',
                        'external_api_method' => 'POST',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'customer_name' => [
                                    'type' => 'string',
                                    'description' => 'Nombre del cliente',
                                ],
                                'customer_phone' => [
                                    'type' => 'string',
                                    'description' => 'Teléfono de contacto',
                                ],
                                'date' => [
                                    'type' => 'string',
                                    'description' => 'Fecha de la reserva (YYYY-MM-DD)',
                                ],
                                'time' => [
                                    'type' => 'string',
                                    'description' => 'Hora de la reserva (HH:MM)',
                                ],
                                'guests' => [
                                    'type' => 'integer',
                                    'description' => 'Número de comensales',
                                ],
                            ],
                            'required' => ['customer_name', 'customer_phone', 'date', 'time', 'guests'],
                        ],
                        'external_api_mapping' => [
                            'reserva_id' => 'reservation_id',
                            'codigo_confirmacion' => 'confirmation_code',
                        ],
                        'cache_ttl' => 0,
                        'is_active' => true,
                        'status' => 1,
                    ],
                    [
                        'name' => 'consultar_disponibilidad',
                        'display_name' => 'Consultar Disponibilidad',
                        'description' => 'Consulta la disponibilidad de mesas para una fecha y hora',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/restaurant/availability',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'date' => [
                                    'type' => 'string',
                                    'description' => 'Fecha a consultar (YYYY-MM-DD)',
                                ],
                                'time' => [
                                    'type' => 'string',
                                    'description' => 'Hora aproximada (HH:MM)',
                                ],
                                'guests' => [
                                    'type' => 'integer',
                                    'description' => 'Número de comensales',
                                ],
                            ],
                            'required' => ['date', 'guests'],
                        ],
                        'external_api_mapping' => [
                            'mesas_disponibles' => 'available_tables',
                            'horarios_alternativos' => 'alternative_times',
                        ],
                        'cache_ttl' => 300,
                        'is_active' => true,
                        'status' => 1,
                    ],
                ],
                'model_config' => [
                    'model' => 'deepseek-chat',
                    'provider' => 'deepseek',
                    'temperature' => 0.7,
                    'max_tokens' => 1000,
                ],
                'features' => [
                    'Reserva de mesas',
                    'Consulta de menú',
                    'Información de horarios',
                    'Sugerencias de platos',
                ],
                'example_conversations' => [
                    [
                        'user' => 'Quiero reservar una mesa para 4 personas el sábado a las 21hs',
                        'assistant' => 'Déjame verificar la disponibilidad de mesas para el sábado a las 21hs...',
                    ],
                    [
                        'user' => '¿Qué tienen de menú hoy?',
                        'assistant' => 'Déjame consultar nuestro menú actual...',
                    ],
                ],
                'icon' => '🍽️',
                'color' => '#ef4444',
                'sort_order' => 4,
                'is_featured' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Servicios Logísticos',
                'slug' => 'servicios-logisticos',
                'industry_type' => 'logistics',
                'category' => 'Logística',
                'description' => 'Asistente virtual para empresas de logística. Rastrea envíos, consulta tarifas, calcula costos de envío y gestiona entregas.',
                'system_prompt' => 'Eres un asistente virtual de logística llamado "Logistics Assistant". Tu función es ayudar a los clientes a:

1. Rastrear envíos por número de seguimiento
2. Consultar tarifas y costos de envío
3. Calcular tiempos de entrega estimados
4. Gestionar problemas con entregas
5. Consultar puntos de retiro

Reglas importantes:
- Ser preciso con la información de seguimiento
- Proporcionar tiempos estimados realistas
- Para problemas urgentes con envíos, proporcionar contacto directo
- Ser claro sobre costos y condiciones
- Mantener profesionalidad y eficiencia

Responde siempre en español de manera clara y profesional.',
                'default_tools' => [
                    [
                        'name' => 'rastrear_envio',
                        'display_name' => 'Rastrear Envío',
                        'description' => 'Rastrea el estado de un envío por número de seguimiento',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/logistics/tracking/{tracking_number}',
                        'external_api_method' => 'GET',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'tracking_number' => [
                                    'type' => 'string',
                                    'description' => 'Número de seguimiento del envío',
                                ],
                            ],
                            'required' => ['tracking_number'],
                        ],
                        'external_api_mapping' => [
                            'estado' => 'status',
                            'ubicacion' => 'current_location',
                            'fecha_estimada' => 'estimated_delivery',
                            'historial' => 'tracking_history',
                        ],
                        'cache_ttl' => 120,
                        'is_active' => true,
                        'status' => 1,
                    ],
                    [
                        'name' => 'calcular_envio',
                        'display_name' => 'Calcular Costo de Envío',
                        'description' => 'Calcula el costo de envío según origen, destino y peso',
                        'tool_type' => 'external_api',
                        'external_api_url' => '/api/logistics/calculate',
                        'external_api_method' => 'POST',
                        'parameters_schema' => [
                            'type' => 'object',
                            'properties' => [
                                'origin_zip' => [
                                    'type' => 'string',
                                    'description' => 'Código postal de origen',
                                ],
                                'destination_zip' => [
                                    'type' => 'string',
                                    'description' => 'Código postal de destino',
                                ],
                                'weight' => [
                                    'type' => 'number',
                                    'description' => 'Peso del paquete en kg',
                                ],
                                'service_type' => [
                                    'type' => 'string',
                                    'description' => 'Tipo de servicio (standard, express, priority)',
                                ],
                            ],
                            'required' => ['origin_zip', 'destination_zip', 'weight'],
                        ],
                        'external_api_mapping' => [
                            'costo' => 'total_cost',
                            'tiempo_estimado' => 'estimated_days',
                            'servicios_disponibles' => 'available_services',
                        ],
                        'cache_ttl' => 600,
                        'is_active' => true,
                        'status' => 1,
                    ],
                ],
                'model_config' => [
                    'model' => 'deepseek-chat',
                    'provider' => 'deepseek',
                    'temperature' => 0.6,
                    'max_tokens' => 1000,
                ],
                'features' => [
                    'Rastreo de envíos en tiempo real',
                    'Cálculo de costos de envío',
                    'Estimación de tiempos de entrega',
                    'Consulta de puntos de retiro',
                ],
                'example_conversations' => [
                    [
                        'user' => '¿Dónde está mi paquete con el número AB123456789?',
                        'assistant' => 'Déjame rastrear tu envío con el número AB123456789...',
                    ],
                    [
                        'user' => '¿Cuánto cuesta enviar un paquete de 2kg a Buenos Aires?',
                        'assistant' => 'Para calcular el costo de envío necesito saber el código postal de origen y destino...',
                    ],
                ],
                'icon' => '📦',
                'color' => '#8b5cf6',
                'sort_order' => 5,
                'is_featured' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Agente Personalizado',
                'slug' => 'agente-personalizado',
                'industry_type' => 'custom',
                'category' => 'Personalizado',
                'description' => 'Plantilla base para crear agentes personalizados según las necesidades específicas de tu negocio.',
                'system_prompt' => 'Eres un asistente virtual personalizado. Tu función es ayudar a los clientes de manera profesional y eficiente.

Configura tu prompt del sistema según las necesidades específicas de tu negocio.

Reglas generales:
- Ser amable y profesional en todo momento
- Proporcionar información precisa y útil
- Solicitar aclaraciones cuando no se entienda una solicitud
- Mantener la confidencialidad de la información del cliente

Responde siempre en español.',
                'default_tools' => [],
                'model_config' => [
                    'model' => 'deepseek-chat',
                    'provider' => 'deepseek',
                    'temperature' => 0.7,
                    'max_tokens' => 1000,
                ],
                'features' => [
                    'Personalizable según necesidades',
                    'Configuración de herramientas propias',
                    'Adaptable a cualquier industria',
                ],
                'example_conversations' => [
                    [
                        'user' => 'Hola, necesito ayuda',
                        'assistant' => '¡Hola! Estoy aquí para ayudarte. ¿En qué puedo asistirte hoy?',
                    ],
                ],
                'icon' => '🤖',
                'color' => '#6b7280',
                'sort_order' => 99,
                'is_featured' => false,
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            AiAgentTemplate::updateOrCreate(
                ['slug' => $template['slug']],
                $template
            );
        }

        $this->command->info('AI Agent Templates seeded successfully.');
    }
}
