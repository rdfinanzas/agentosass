<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SystemAiConfiguration;

class SystemAiConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedRoles();
        $this->seedIndustries();
        $this->seedFeatures();
        $this->seedPlans();
    }

    protected function seedRoles(): void
    {
        $exists = SystemAiConfiguration::byKey('available_ai_roles')->first();

        $rolesData = [
            'sales' => [
                'name' => 'Ventas',
                'description' => 'Persuasivo, orientado al cierre. Aumenta el ticket promedio.',
                'detailed_description' => 'Tu agente de ventas está diseñado para maximizar conversiones y aumentar el ticket promedio. Es amable pero persistente, sabe cuándo hacer upselling y cross-selling de forma natural.',
                'icon' => '💰',
                'color' => '#10b981',
                'is_active' => true,
                'sort_order' => 1,
                'tools' => [
                    'productos' => [
                        'name' => 'Gestión de Productos',
                        'icon' => '📦',
                        'description' => 'Buscar, consultar stock y precios de productos. También permite agregar, modificar, eliminar e importar productos.',
                        'enabled' => false,
                        'import_excel' => true,
                        'import_sheets' => true,
                        'functions' => [
                            'buscar_producto' => [
                                'name' => 'Buscar Producto',
                                'description' => 'Busca productos en el catálogo por nombre, categoría o características. Es útil cuando el cliente pregunta "¿Tienen X?" o "¿Qué productos tienen?"',
                                'parameters' => 'query (string): Texto de búsqueda, puede ser nombre, categoría o descripción',
                                'example' => 'Usuario: "¿Tienen arroz?" → buscar_producto(query="arroz")'
                            ],
                            'consultar_stock' => [
                                'name' => 'Consultar Stock',
                                'description' => 'Consulta la disponibilidad exacta de un producto específico. Usa cuando el cliente pregunte por stock o disponibilidad.',
                                'parameters' => 'product_name (string): Nombre exacto del producto',
                                'example' => 'Usuario: "¿Cuánto stock tienen de fideos?" → consultar_stock(product_name="fideos")'
                            ],
                            'consultar_precio' => [
                                'name' => 'Consultar Precio',
                                'description' => 'Consulta el precio de un producto específico. Usa cuando el cliente pregunte por precio.',
                                'parameters' => 'product_name (string): Nombre del producto',
                                'example' => 'Usuario: "¿Cuánto cuesta la leche?" → consultar_precio(product_name="leche")'
                            ],
                            'agregar_producto' => [
                                'name' => 'Agregar Producto',
                                'description' => 'Agrega un nuevo producto al catálogo. El usuario debe proporcionar: nombre, descripción (opcional), precio (opcional), stock (opcional).',
                                'parameters' => 'name (string, requerido): Nombre del producto, description (string): Descripción, price (float): Precio, stock (int): Cantidad en stock',
                                'example' => 'Usuario: "Agregá el producto arroz basmati a $500" → agregar_producto(name="Arroz Basmati", price=500.00, stock=50)'
                            ],
                            'modificar_producto' => [
                                'name' => 'Modificar Producto',
                                'description' => 'Modifica los datos de un producto existente. El usuario debe especificar el producto y qué datos cambiar.',
                                'parameters' => 'product_name (string): Nombre del producto a modificar, new_price (float, opcional): Nuevo precio, new_stock (int, opcional): Nuevo stock, new_description (string, opcional): Nueva descripción',
                                'example' => 'Usuario: "Cambiá el precio del arroz a 550" → modificar_producto(product_name="arroz", new_price=550)'
                            ],
                            'eliminar_producto' => [
                                'name' => 'Eliminar Producto',
                                'description' => 'Elimina un producto del catálogo. Use con precaución, requiere confirmación.',
                                'parameters' => 'product_name (string): Nombre del producto a eliminar',
                                'example' => 'Usuario: "Eliminen el producto fideos" → eliminar_producto(product_name="fideos")'
                            ],
                            'importar_productos' => [
                                'name' => 'Importar Productos',
                                'description' => 'Importa productos desde una URL de Google Sheets o indica al usuario que puede subir un archivo Excel. Solicita al usuario la fuente de datos.',
                                'parameters' => 'source (string): "sheets" para Google Sheets o "excel" para indicar al usuario que suba archivo. sheets_url (string, opcional): URL del Google Sheet (solo si source="sheets")',
                                'example' => 'Usuario: "Quiero importar productos desde mi Excel" → importar_productos(source="excel")'
                            ],
                        ]
                    ],
                    'pedidos' => [
                        'name' => 'Toma de Pedidos',
                        'icon' => '🛒',
                        'description' => 'Registrar y gestionar pedidos',
                        'enabled' => false,
                        'functions' => [
                            'tomar_pedido' => [
                                'name' => 'Tomar Pedido',
                                'description' => 'Registra un nuevo pedido con los productos seleccionados por el cliente. Solicita confirmación antes de finalizar.',
                                'parameters' => 'items (array): Array de productos con nombre y cantidad, contact_id (int): ID del cliente (opcional)',
                                'example' => 'Usuario: "Quiero 2 arroz y 1 aceite" → tomar_pedido(items=[{name: "arroz", quantity: 2}, {name: "aceite", quantity: 1}])'
                            ],
                        ]
                    ],
                    'citas' => [
                        'name' => 'Gestión de Citas',
                        'icon' => '📅',
                        'description' => 'Agendar, consultar y cancelar citas',
                        'enabled' => false,
                        'functions' => [
                            'agendar_cita' => [
                                'name' => 'Agendar Cita',
                                'description' => 'Programa una nueva cita o turno. Solicita la fecha, hora y motivo. Verifica disponibilidad antes de confirmar.',
                                'parameters' => 'appointment_time (string): Fecha y hora en formato YYYY-MM-DD HH:MM, reason (string): Motivo de la cita',
                                'example' => 'Usuario: "Quiero un turno para mañana" → agendar_cita(appointment_time="2024-01-15 10:00", reason="Consulta")'
                            ],
                            'consultar_cita' => [
                                'name' => 'Consultar Cita',
                                'description' => 'Consulta los detalles de una cita programada.',
                                'parameters' => 'contact_name (string): Nombre del cliente',
                                'example' => 'Usuario: "¿Tengo turno?" → consultar_cita(contact_name="Juan")'
                            ],
                            'cancelar_cita' => [
                                'name' => 'Cancelar Cita',
                                'description' => 'Cancela una cita programada.',
                                'parameters' => 'appointment_id (int): ID de la cita',
                                'example' => 'Usuario: "Cancelo mi turno" → cancelar_cita(appointment_id=123)'
                            ],
                        ]
                    ],
                    'citas' => [
                        'name' => 'Gestión de Citas',
                        'icon' => '📅',
                        'description' => 'Agendar, consultar, modificar y cancelar citas',
                        'enabled' => false,
                        'functions' => [
                            'agendar_cita' => [
                                'name' => 'Agendar Cita',
                                'description' => 'Programa una nueva cita o turno. Solicita la fecha, hora y motivo. Verifica disponibilidad antes de confirmar.',
                                'parameters' => 'appointment_time (string): Fecha y hora en formato YYYY-MM-DD HH:MM, reason (string): Motivo de la cita, contact_id (int): ID del cliente',
                                'example' => 'Usuario: "Quiero un turno para mañana a las 10" → agendar_cita(appointment_time="2024-01-15 10:00", reason="Consulta general")'
                            ],
                            'consultar_cita' => [
                                'name' => 'Consultar Cita',
                                'description' => 'Consulta los detalles de una cita programada. Usa el ID o nombre del cliente para buscar.',
                                'parameters' => 'appointment_id (int): ID de la cita, contact_name (string): Nombre del cliente (opcional)',
                                'example' => 'Usuario: "¿Tengo algún turno agendado?" → consultar_cita(contact_name="Juan Pérez")'
                            ],
                            'cancelar_cita' => [
                                'name' => 'Cancelar Cita',
                                'description' => 'Cancela una cita programada. Solicita confirmación antes de proceder.',
                                'parameters' => 'appointment_id (int): ID de la cita a cancelar, reason (string): Motivo de cancelación (opcional)',
                                'example' => 'Usuario: "Quiero cancelar mi turno" → cancelar_cita(appointment_id=123, reason="Cliente solicitó cancelación")'
                            ],
                        ]
                    ],
                    'conocimiento' => [
                        'name' => 'Base de Conocimiento',
                        'icon' => '🧠',
                        'description' => 'Buscar en la descripción e información del negocio',
                        'enabled' => false,
                        'functions' => [
                            'buscar_conocimiento' => [
                                'name' => 'Buscar en Base de Conocimiento',
                                'description' => 'Busca información en la descripción del negocio, políticas, horarios, medios de pago, etc.',
                                'parameters' => 'query (string): Texto de búsqueda sobre el negocio',
                                'example' => 'Usuario: "¿Cómo funciona el delivery?" → buscar_conocimiento(query="delivery")'
                            ],
                        ]
                    ],
                ],
            ],
            'accountant' => [
                'name' => 'Contabilidad',
                'description' => 'Metódico, preciso. Verifica cada dato dos veces.',
                'detailed_description' => 'Tu agente de contabilidad es extremadamente cuidadoso con los datos. Verifica cada información dos veces, es formal y no asume nada que no esté explícito.',
                'icon' => '📊',
                'color' => '#3b82f6',
                'is_active' => true,
                'sort_order' => 2,
                'tools' => [
                    'conocimiento' => [
                        'name' => 'Base de Conocimiento',
                        'icon' => '🧠',
                        'description' => 'Buscar en información contable y fiscal',
                        'enabled' => false,
                        'functions' => [
                            'buscar_conocimiento' => [
                                'name' => 'Buscar en Base de Conocimiento',
                                'description' => 'Busca información en la documentación contable, políticas fiscales y procedimientos.',
                                'parameters' => 'query (string): Texto de búsqueda',
                                'example' => 'Usuario: "¿Cuál es el período de facturación?" → buscar_conocimiento(query="facturación")'
                            ],
                        ]
                    ],
                ],
            ],
            'support' => [
                'name' => 'Soporte',
                'description' => 'Empático, resolutivo. Resuelve problemas rápidamente.',
                'detailed_description' => 'Tu agente de soporte prioriza la satisfacción del cliente. Es paciente, escucha activamente los problemas y busca soluciones rápidas y efectivas.',
                'icon' => '🎧',
                'color' => '#8b5cf6',
                'is_active' => true,
                'sort_order' => 3,
                'tools' => [
                    'citas' => [
                        'name' => 'Gestión de Citas',
                        'icon' => '📅',
                        'description' => 'Agendar, consultar, modificar y cancelar citas',
                        'enabled' => false,
                        'functions' => [
                            'agendar_cita' => [
                                'name' => 'Agendar Cita',
                                'description' => 'Programa una nueva cita o turno. Solicita la fecha, hora y motivo. Verifica disponibilidad antes de confirmar.',
                                'parameters' => 'appointment_time (string): Fecha y hora en formato YYYY-MM-DD HH:MM, reason (string): Motivo de la cita, contact_id (int): ID del cliente',
                                'example' => 'Usuario: "Quiero un turno para mañana a las 10" → agendar_cita(appointment_time="2024-01-15 10:00", reason="Consulta general")'
                            ],
                            'consultar_cita' => [
                                'name' => 'Consultar Cita',
                                'description' => 'Consulta los detalles de una cita programada. Usa el ID o nombre del cliente para buscar.',
                                'parameters' => 'appointment_id (int): ID de la cita, contact_name (string): Nombre del cliente (opcional)',
                                'example' => 'Usuario: "¿Tengo algún turno agendado?" → consultar_cita(contact_name="Juan Pérez")'
                            ],
                            'cancelar_cita' => [
                                'name' => 'Cancelar Cita',
                                'description' => 'Cancela una cita programada. Solicita confirmación antes de proceder.',
                                'parameters' => 'appointment_id (int): ID de la cita a cancelar, reason (string): Motivo de cancelación (opcional)',
                                'example' => 'Usuario: "Quiero cancelar mi turno" → cancelar_cita(appointment_id=123, reason="Cliente solicitó cancelación")'
                            ],
                            'reagendar_cita' => [
                                'name' => 'Reagendar Cita',
                                'description' => 'Cambia la fecha y/o hora de una cita existente.',
                                'parameters' => 'appointment_id (int): ID de la cita, new_time (string): Nueva fecha y hora',
                                'example' => 'Usuario: "Puedo mudar mi turno a la tarde?" → reagendar_cita(appointment_id=123, new_time="2024-01-15 14:00")'
                            ],
                        ]
                    ],
                    'conocimiento' => [
                        'name' => 'Base de Conocimiento',
                        'icon' => '🧠',
                        'description' => 'Buscar en información de ayuda y soporte',
                        'enabled' => false,
                        'functions' => [
                            'buscar_conocimiento' => [
                                'name' => 'Buscar en Base de Conocimiento',
                                'description' => 'Busca en la documentación de ayuda, FAQs y manuales del negocio.',
                                'parameters' => 'query (string): Texto de búsqueda',
                                'example' => 'Usuario: "¿Cómo hago para devolver un producto?" → buscar_conocimiento(query="devolución")'
                            ],
                        ]
                    ],
                ],
            ],
            'purchasing' => [
                'name' => 'Compras',
                'description' => 'Analítico, negociador. Optimiza costos de proveedores.',
                'detailed_description' => 'Tu agente de compras optimiza costos y busca los mejores proveedores. Es estratégico, compara opciones y negocia condiciones favorables.',
                'icon' => '🛒',
                'color' => '#f59e0b',
                'is_active' => true,
                'sort_order' => 4,
                'tools' => [
                    'productos' => [
                        'name' => 'Gestión de Productos',
                        'icon' => '📦',
                        'description' => 'Buscar y consultar productos del catálogo',
                        'enabled' => false,
                        'import_excel' => true,
                        'import_sheets' => true,
                        'functions' => [
                            'buscar_producto' => [
                                'name' => 'Buscar Producto',
                                'description' => 'Busca productos en el catálogo para comparación de precios y proveedores.',
                                'parameters' => 'query (string): Texto de búsqueda',
                                'example' => 'Usuario: "¿Qué proveedores tienen arroz?" → buscar_producto(query="arroz")'
                            ],
                            'consultar_precio' => [
                                'name' => 'Consultar Precio',
                                'description' => 'Consulta precios de productos para comparación.',
                                'parameters' => 'product_name (string): Nombre del producto',
                                'example' => 'Usuario: "¿Cuál es el mejor precio para aceite?" → consultar_precio(product_name="aceite")'
                            ],
                        ]
                    ],
                    'conocimiento' => [
                        'name' => 'Base de Conocimiento',
                        'icon' => '🧠',
                        'description' => 'Buscar políticas de compra y proveedores',
                        'enabled' => false,
                        'functions' => [
                            'buscar_conocimiento' => [
                                'name' => 'Buscar en Base de Conocimiento',
                                'description' => 'Busca políticas de compra, proveedores preferidos y procedimientos.',
                                'parameters' => 'query (string): Texto de búsqueda',
                                'example' => 'Usuario: "¿Cuál es el plazo de pago?" → buscar_conocimiento(query="pago")'
                            ],
                        ]
                    ],
                ],
            ],
            'logistics' => [
                'name' => 'Logística',
                'description' => 'Organizado, tracking-focused. Coordinación de entregas.',
                'detailed_description' => 'Tu agente de logística coordina entregas eficientemente. Es detallista con direcciones, horarios y estados de envío.',
                'icon' => '🚚',
                'color' => '#ef4444',
                'is_active' => true,
                'sort_order' => 5,
                'tools' => [
                    'envios' => [
                        'name' => 'Gestión de Envíos',
                        'icon' => '🚚',
                        'description' => 'Rastrear, consultar y gestionar envíos',
                        'enabled' => false,
                        'functions' => [
                            'rastrear_envio' => [
                                'name' => 'Rastrear Envío',
                                'description' => 'Consulta el estado actual de un envío usando el número de tracking.',
                                'parameters' => 'tracking_number (string): Número de seguimiento del envío',
                                'example' => 'Usuario: "¿Dónde está mi pedido?" → rastrear_envio(tracking_number="TRK123456")'
                            ],
                            'consultar_estados' => [
                                'name' => 'Consultar Estados',
                                'description' => 'Lista todos los estados posibles de un envío.',
                                'parameters' => '',
                                'example' => 'Usuario: "¿Qué estados puede tener mi pedido?" → consultar_estados()'
                            ],
                            'calcular_envio' => [
                                'name' => 'Calcular Costo de Envío',
                                'description' => 'Calcula el costo de envío basándose en origen, destino y peso.',
                                'parameters' => 'origin (string): Dirección de origen, destination (string): Dirección de destino, weight (float): Peso en kg',
                                'example' => 'Usuario: "¿Cuánto sale enviar a Buenos Aires?" → calcular_envio(origin="Córdoba", destination="Buenos Aires", weight=5)'
                            ],
                        ]
                    ],
                    'productos' => [
                        'name' => 'Consulta de Productos',
                        'icon' => '📦',
                        'description' => 'Consultar disponibilidad de productos',
                        'enabled' => false,
                        'functions' => [
                            'consultar_stock' => [
                                'name' => 'Consultar Stock',
                                'description' => 'Consulta disponibilidad de productos en bodega.',
                                'parameters' => 'product_name (string): Nombre del producto',
                                'example' => 'Usuario: "¿Tienen stock de arroz?" → consultar_stock(product_name="arroz")'
                            ],
                        ]
                    ],
                ],
            ],
            'general' => [
                'name' => 'General',
                'description' => 'Versátil, profesional. Comportamiento equilibrado.',
                'detailed_description' => 'Un asistente equilibrado que puede manejar múltiples tipos de consultas. Es profesional, amable y se adapta según la necesidad del momento.',
                'icon' => '🤖',
                'color' => '#6b7280',
                'is_active' => true,
                'sort_order' => 99,
                'tools' => [
                    'productos' => [
                        'name' => 'Gestión de Productos',
                        'icon' => '📦',
                        'description' => 'Buscar, consultar stock y precios de productos',
                        'enabled' => false,
                        'import_excel' => true,
                        'import_sheets' => true,
                        'functions' => [
                            'buscar_producto' => [
                                'name' => 'Buscar Producto',
                                'description' => 'Busca productos en el catálogo por nombre, categoría o características.',
                                'parameters' => 'query (string): Texto de búsqueda',
                                'example' => 'Usuario: "¿Tienen arroz?" → buscar_producto(query="arroz")'
                            ],
                            'consultar_stock' => [
                                'name' => 'Consultar Stock',
                                'description' => 'Consulta la disponibilidad de un producto específico.',
                                'parameters' => 'product_name (string): Nombre del producto',
                                'example' => 'Usuario: "¿Tienen fideos?" → consultar_stock(product_name="fideos")'
                            ],
                            'consultar_precio' => [
                                'name' => 'Consultar Precio',
                                'description' => 'Consulta el precio de un producto específico.',
                                'parameters' => 'product_name (string): Nombre del producto',
                                'example' => 'Usuario: "¿Cuánto cuesta la leche?" → consultar_precio(product_name="leche")'
                            ],
                        ]
                    ],
                    'pedidos' => [
                        'name' => 'Toma de Pedidos',
                        'icon' => '🛒',
                        'description' => 'Registrar y gestionar pedidos',
                        'enabled' => false,
                        'functions' => [
                            'tomar_pedido' => [
                                'name' => 'Tomar Pedido',
                                'description' => 'Registra un nuevo pedido con los productos seleccionados.',
                                'parameters' => 'items (array): Array de productos, contact_id (int): ID del cliente',
                                'example' => 'Usuario: "Quiero 2 arroz y 1 aceite" → tomar_pedido(items=[{name: "arroz", quantity: 2}])'
                            ],
                        ]
                    ],
                    'citas' => [
                        'name' => 'Gestión de Citas',
                        'icon' => '📅',
                        'description' => 'Agendar, consultar, modificar y cancelar citas',
                        'enabled' => false,
                        'functions' => [
                            'agendar_cita' => [
                                'name' => 'Agendar Cita',
                                'description' => 'Programa una nueva cita o turno.',
                                'parameters' => 'appointment_time (string): Fecha y hora, reason (string): Motivo',
                                'example' => 'Usuario: "Quiero un turno" → agendar_cita(appointment_time="2024-01-15 10:00", reason="Consulta")'
                            ],
                            'consultar_cita' => [
                                'name' => 'Consultar Cita',
                                'description' => 'Consulta los detalles de una cita.',
                                'parameters' => 'appointment_id (int): ID de la cita',
                                'example' => 'Usuario: "¿Tengo turno?" → consultar_cita(contact_name="Juan")'
                            ],
                            'cancelar_cita' => [
                                'name' => 'Cancelar Cita',
                                'description' => 'Cancela una cita programada.',
                                'parameters' => 'appointment_id (int): ID de la cita',
                                'example' => 'Usuario: "Cancelo mi turno" → cancelar_cita(appointment_id=123)'
                            ],
                        ]
                    ],
                    'conocimiento' => [
                        'name' => 'Base de Conocimiento',
                        'icon' => '🧠',
                        'description' => 'Buscar en información del negocio',
                        'enabled' => false,
                        'functions' => [
                            'buscar_conocimiento' => [
                                'name' => 'Buscar en Base de Conocimiento',
                                'description' => 'Busca información en la descripción del negocio.',
                                'parameters' => 'query (string): Texto de búsqueda',
                                'example' => 'Usuario: "¿Hacen envíos?" → buscar_conocimiento(query="envío")'
                            ],
                        ]
                    ],
                ],
            ],
        ];

        if ($exists) {
            // Actualizar datos existentes
            $exists->value = json_encode($rolesData);
            $exists->save();
            $this->command->info('Roles updated successfully.');
        } else {
            // Crear nuevos
            SystemAiConfiguration::create([
                'key' => 'available_ai_roles',
                'type' => 'json',
                'value' => json_encode($rolesData),
                'data_type' => 3,
                'group' => 'roles',
                'display_name' => 'Roles de Agentes Disponibles',
                'description' => 'Define qué roles de agentes AI están disponibles para que los vendors los usen',
                'is_active' => true,
            ]);
            $this->command->info('Roles seeded successfully.');
        }
    }

    protected function seedIndustries(): void
    {
        $exists = SystemAiConfiguration::byKey('available_industries')->first();
        
        if ($exists) {
            $this->command->info('Industries already exist, skipping...');
            return;
        }

        SystemAiConfiguration::create([
            'key' => 'available_industries',
            'type' => 'json',
            'value' => json_encode([
                'pharmacy' => [
                    'name' => 'Farmacia',
                    'description' => 'Farmacias y droguerías',
                    'icon' => '💊',
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                'clinic' => [
                    'name' => 'Clínica/Sanatorio',
                    'description' => 'Clínicas, consultorios médicos, centros de salud',
                    'icon' => '🏥',
                    'is_active' => true,
                    'sort_order' => 2,
                ],
                'retail' => [
                    'name' => 'Tienda/Retail',
                    'description' => 'Comercios minoristas, tiendas de ropa, electro',
                    'icon' => '🛒',
                    'is_active' => true,
                    'sort_order' => 3,
                ],
                'kiosco' => [
                    'name' => 'Kiosco/Almacén',
                    'description' => 'Kioscos, almacenes de barrio, despensas',
                    'icon' => '🏪',
                    'is_active' => true,
                    'sort_order' => 4,
                ],
                'distribuidora' => [
                    'name' => 'Distribuidora/Mayorista',
                    'description' => 'Distribuidoras, mayoristas, proveedores',
                    'icon' => '📦',
                    'is_active' => true,
                    'sort_order' => 5,
                ],
                'restaurant' => [
                    'name' => 'Restaurante/Bar',
                    'description' => 'Restaurantes, bares, cervecerías, pizzerías',
                    'icon' => '🍽️',
                    'is_active' => true,
                    'sort_order' => 6,
                ],
                'cafe' => [
                    'name' => 'Cafetería',
                    'description' => 'Cafeterías, teterías, pastelerías',
                    'icon' => '☕',
                    'is_active' => true,
                    'sort_order' => 7,
                ],
                'hotel' => [
                    'name' => 'Hotel/Alojamiento',
                    'description' => 'Hoteles, hostels, B&B, alojamientos turísticos',
                    'icon' => '🏨',
                    'is_active' => true,
                    'sort_order' => 8,
                ],
                'gym' => [
                    'name' => 'Gimnasio/Fitness',
                    'description' => 'Gimnasios, centros de fitness, CrossFit, yoga',
                    'icon' => '💪',
                    'is_active' => true,
                    'sort_order' => 9,
                ],
                'beauty' => [
                    'name' => 'Belleza/Estética',
                    'description' => 'Peluquerías, spas, centros de estética, uñas',
                    'icon' => '💅',
                    'is_active' => true,
                    'sort_order' => 10,
                ],
                'automotive' => [
                    'name' => 'Taller Mecánico/Automotriz',
                    'description' => 'Talleres mecánicos, gomerías, lubricentros',
                    'icon' => '🔧',
                    'is_active' => true,
                    'sort_order' => 11,
                ],
                'services' => [
                    'name' => 'Servicios Profesionales',
                    'description' => 'Abogados, contadores, consultores, agencias',
                    'icon' => '👔',
                    'is_active' => true,
                    'sort_order' => 12,
                ],
                'logistics' => [
                    'name' => 'Logística/Transporte',
                    'description' => 'Transporte de carga, mensajería, mudanzas',
                    'icon' => '🚚',
                    'is_active' => true,
                    'sort_order' => 13,
                ],
                'education' => [
                    'name' => 'Educación/Cursos',
                    'description' => 'Academias, cursos online, clases particulares',
                    'icon' => '📚',
                    'is_active' => true,
                    'sort_order' => 14,
                ],
                'realestate' => [
                    'name' => 'Inmobiliaria',
                    'description' => 'Inmobiliarias, alquileres, venta de propiedades',
                    'icon' => '🏠',
                    'is_active' => true,
                    'sort_order' => 15,
                ],
                'technology' => [
                    'name' => 'Tecnología/Software',
                    'description' => 'Desarrollo de software, IT, soporte técnico',
                    'icon' => '💻',
                    'is_active' => true,
                    'sort_order' => 16,
                ],
                'custom' => [
                    'name' => 'Otro/Personalizado',
                    'description' => 'Configuración personalizada para tu negocio específico',
                    'icon' => '⚙️',
                    'is_active' => true,
                    'sort_order' => 99,
                ],
            ]),
            'data_type' => 3,
            'group' => 'industries',
            'display_name' => 'Industrias Disponibles',
            'description' => 'Define qué industrias están disponibles para los vendors',
            'is_active' => true,
        ]);

        $this->command->info('Industries seeded successfully.');
    }

    protected function seedFeatures(): void
    {
        $exists = SystemAiConfiguration::byKey('available_agent_features')->first();
        
        if ($exists) {
            $this->command->info('Features already exist, skipping...');
            return;
        }

        SystemAiConfiguration::create([
            'key' => 'available_agent_features',
            'type' => 'json',
            'value' => json_encode([
                'role_based_agents' => [
                    'name' => 'Agentes por Rol',
                    'description' => 'Permite crear agentes especializados (ventas, contabilidad, etc.)',
                    'is_active' => true,
                ],
                'layered_prompts' => [
                    'name' => 'Prompts en Capas',
                    'description' => 'Sistema de arquitectura de prompts en capas',
                    'is_active' => true,
                ],
                'instruction_optimization' => [
                    'name' => 'Optimización de Instrucciones',
                    'description' => 'IA que optimiza las instrucciones del usuario',
                    'is_active' => true,
                ],
                'knowledge_base' => [
                    'name' => 'Base de Conocimiento',
                    'description' => 'Sistema de knowledge base con IA',
                    'is_active' => true,
                ],
                'custom_tools' => [
                    'name' => 'Herramientas Personalizadas',
                    'description' => 'Permite crear y configurar herramientas propias',
                    'is_active' => true,
                ],
                'fallback_tools' => [
                    'name' => 'Herramientas de Respaldo',
                    'description' => 'Herramientas básicas cuando no hay APIs configuradas',
                    'is_active' => true,
                ],
                'analytics' => [
                    'name' => 'Analíticas de Agentes',
                    'description' => 'Métricas y análisis de rendimiento',
                    'is_active' => true,
                ],
                'multi_channel' => [
                    'name' => 'Multi-Canal',
                    'description' => 'Soporte para WhatsApp, Instagram, Messenger',
                    'is_active' => true,
                ],
            ]),
            'data_type' => 3,
            'group' => 'features',
            'display_name' => 'Features de Agentes',
            'description' => 'Características disponibles para los agentes AI',
            'is_active' => true,
        ]);

        $this->command->info('Features seeded successfully.');
    }

    protected function seedPlans(): void
    {
        $exists = SystemAiConfiguration::byKey('ai_features_by_plan')->first();
        
        if ($exists) {
            $this->command->info('Plans already exist, skipping...');
            return;
        }

        SystemAiConfiguration::create([
            'key' => 'ai_features_by_plan',
            'type' => 'json',
            'value' => json_encode([
                'basic' => [
                    'max_agents' => 1,
                    'role_based_agents' => false,
                    'layered_prompts' => false,
                    'instruction_optimization' => false,
                    'knowledge_base' => false,
                    'custom_tools' => false,
                    'analytics' => true,
                    'multi_channel' => true,
                ],
                'pro' => [
                    'max_agents' => 5,
                    'role_based_agents' => true,
                    'layered_prompts' => true,
                    'instruction_optimization' => true,
                    'knowledge_base' => true,
                    'custom_tools' => true,
                    'analytics' => true,
                    'multi_channel' => true,
                ],
                'enterprise' => [
                    'max_agents' => -1,
                    'role_based_agents' => true,
                    'layered_prompts' => true,
                    'instruction_optimization' => true,
                    'knowledge_base' => true,
                    'custom_tools' => true,
                    'analytics' => true,
                    'multi_channel' => true,
                ],
            ]),
            'data_type' => 3,
            'group' => 'plans',
            'display_name' => 'Features por Plan',
            'description' => 'Define qué features están disponibles según el plan del vendor',
            'is_active' => true,
        ]);

        $this->command->info('Plans seeded successfully.');
    }
}
