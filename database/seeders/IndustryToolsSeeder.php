<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AiAgentTool;

class IndustryToolsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Tools sin asignar a ningún agente específico (ai_agents__id = null)
        // Se asignan dinámicamente según el tipo de industria del agente

        $tools = $this->getPharmacyTools();
        $tools = array_merge($tools, $this->getClinicTools());
        $tools = array_merge($tools, $this->getRestaurantTools());
        $tools = array_merge($tools, $this->getRetailTools());
        $tools = array_merge($tools, $this->getServicesTools());

        foreach ($tools as $tool) {
            AiAgentTool::updateOrCreate(
                [
                    'name' => $tool['name'],
                    'ai_agents__id' => null, // System tools
                ],
                $tool
            );
        }

        $this->command->info(count($tools) . ' industry tools seeded successfully.');
    }

    /**
     * 🏥 FARMACIA - 6 Tools
     */
    private function getPharmacyTools(): array
    {
        return [
            [
                'name' => 'buscar_producto_farmacia',
                'display_name' => 'Buscar Producto',
                'description' => 'Busca medicamentos o productos por nombre, marca o principio activo. Devuelve información sobre disponibilidad, precio y presentación.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/productos/buscar',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'nombre' => [
                            'type' => 'string',
                            'description' => 'Nombre del producto o medicamento a buscar',
                        ],
                        'principio_activo' => [
                            'type' => 'string',
                            'description' => 'Principio activo del medicamento',
                        ],
                    ],
                    'required' => [],
                ],
                'external_api_mapping' => [
                    'results' => 'data.productos',
                    'product_name' => 'nombre',
                    'price' => 'precio',
                    'stock' => 'stock',
                    'presentation' => 'presentacion',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'consultar_stock_farmacia',
                'display_name' => 'Consultar Stock',
                'description' => 'Consulta la disponibilidad actual de stock para un producto específico.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/productos/{producto_id}/stock',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'producto_id' => [
                            'type' => 'string',
                            'description' => 'ID del producto a consultar',
                        ],
                    ],
                    'required' => ['producto_id'],
                ],
                'external_api_mapping' => [
                    'stock' => 'data.stock',
                    'available' => 'data.disponible',
                    'location' => 'data.ubicacion',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'verificar_obra_social_farmacia',
                'display_name' => 'Verificar Obra Social',
                'description' => 'Verifica si una obra social y plan son aceptados, y el porcentaje de cobertura.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/obras-sociales/verificar',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'obra_social' => [
                            'type' => 'string',
                            'description' => 'Nombre de la obra social',
                        ],
                        'plan' => [
                            'type' => 'string',
                            'description' => 'Plan de la obra social',
                        ],
                    ],
                    'required' => ['obra_social'],
                ],
                'external_api_mapping' => [
                    'accepted' => 'data.aceptada',
                    'coverage' => 'data.cobertura_porcentaje',
                    'message' => 'data.mensaje',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'buscar_por_principio_activo',
                'display_name' => 'Buscar por Principio Activo',
                'description' => 'Busca todos los medicamentos que contienen un principio activo específico.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/productos/principio-activo',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'principio' => [
                            'type' => 'string',
                            'description' => 'Principio activo a buscar (ej: ibuprofeno, paracetamol)',
                        ],
                    ],
                    'required' => ['principio'],
                ],
                'external_api_mapping' => [
                    'results' => 'data.medicamentos',
                    'product_name' => 'nombre_comercial',
                    'active_principle' => 'principio_activo',
                    'price' => 'precio',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'calcular_descuento_farmacia',
                'display_name' => 'Calcular Descuento',
                'description' => 'Calcula el precio final con descuento aplicado según categoría de cliente.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/productos/calcular-descuento',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'producto_id' => [
                            'type' => 'string',
                            'description' => 'ID del producto',
                        ],
                        'cliente_categoria' => [
                            'type' => 'string',
                            'description' => 'Categoría del cliente (ej: jubilado, particular)',
                        ],
                        'obra_social' => [
                            'type' => 'string',
                            'description' => 'Obra social del cliente',
                        ],
                    ],
                    'required' => ['producto_id'],
                ],
                'external_api_mapping' => [
                    'original_price' => 'data.precio_original',
                    'discount' => 'data.descuento',
                    'final_price' => 'data.precio_final',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'verificar_interacciones',
                'display_name' => 'Verificar Interacciones',
                'description' => 'Verifica posibles interacciones entre múltiples medicamentos.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/productos/verificar-interacciones',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'medicamento_ids' => [
                            'type' => 'array',
                            'items' => ['type' => 'string'],
                            'description' => 'Lista de IDs de medicamentos a verificar',
                        ],
                    ],
                    'required' => ['medicamento_ids'],
                ],
                'external_api_mapping' => [
                    'has_interactions' => 'data.tiene_interacciones',
                    'warnings' => 'data.advertencias',
                    'severity' => 'data.severidad',
                ],
                'is_active' => true,
                'status' => 1,
            ],
        ];
    }

    /**
     * 🏥 SANATORIO/CLÍNICA - 7 Tools
     */
    private function getClinicTools(): array
    {
        return [
            [
                'name' => 'buscar_turnos_disponibles',
                'display_name' => 'Buscar Turnos Disponibles',
                'description' => 'Busca turnos disponibles para una especialidad y fecha específica.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/turnos/disponibles',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'especialidad' => [
                            'type' => 'string',
                            'description' => 'Especialidad médica (ej: pediatría, clínica médica)',
                        ],
                        'fecha' => [
                            'type' => 'string',
                            'description' => 'Fecha en formato YYYY-MM-DD',
                        ],
                        'profesional' => [
                            'type' => 'string',
                            'description' => 'ID o nombre del profesional (opcional)',
                        ],
                    ],
                    'required' => [],
                ],
                'external_api_mapping' => [
                    'results' => 'data.turnos',
                    'professional' => 'profesional',
                    'specialty' => 'especialidad',
                    'datetime' => 'fecha_hora',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'reservar_turno',
                'display_name' => 'Reservar Turno',
                'description' => 'Reserva un turno médico específico.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/turnos/reservar',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'especialidad' => [
                            'type' => 'string',
                            'description' => 'Especialidad médica',
                        ],
                        'profesional' => [
                            'type' => 'string',
                            'description' => 'Nombre del profesional',
                        ],
                        'fecha' => [
                            'type' => 'string',
                            'description' => 'Fecha en formato YYYY-MM-DD',
                        ],
                        'hora' => [
                            'type' => 'string',
                            'description' => 'Hora en formato HH:MM',
                        ],
                        'paciente' => [
                            'type' => 'string',
                            'description' => 'Nombre del paciente',
                        ],
                        'obra_social' => [
                            'type' => 'string',
                            'description' => 'Obra social del paciente',
                        ],
                    ],
                    'required' => ['especialidad', 'profesional', 'fecha', 'hora', 'paciente'],
                ],
                'external_api_mapping' => [
                    'success' => 'data.reserva_exitosa',
                    'turno_id' => 'data.turno_id',
                    'confirmation' => 'data.mensaje_confirmacion',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'cancelar_turno',
                'display_name' => 'Cancelar Turno',
                'description' => 'Cancela un turno previamente reservado.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/turnos/cancelar',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'turno_id' => [
                            'type' => 'string',
                            'description' => 'ID del turno a cancelar',
                        ],
                        'motivo' => [
                            'type' => 'string',
                            'description' => 'Motivo de la cancelación',
                        ],
                    ],
                    'required' => ['turno_id'],
                ],
                'external_api_mapping' => [
                    'success' => 'data.cancelacion_exitosa',
                    'message' => 'data.mensaje',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'listar_especialidades',
                'display_name' => 'Listar Especialidades',
                'description' => 'Lista todas las especialidades médicas disponibles.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/especialidades',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [],
                ],
                'external_api_mapping' => [
                    'results' => 'data.especialidades',
                    'name' => 'nombre',
                    'description' => 'descripcion',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'listar_profesionales',
                'display_name' => 'Listar Profesionales',
                'description' => 'Lista los profesionales disponibles para una especialidad.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/profesionales',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'especialidad' => [
                            'type' => 'string',
                            'description' => 'Filtrar por especialidad (opcional)',
                        ],
                    ],
                ],
                'external_api_mapping' => [
                    'results' => 'data.profesionales',
                    'name' => 'nombre',
                    'specialty' => 'especialidad',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'verificar_obra_social_clinica',
                'display_name' => 'Verificar Obra Social',
                'description' => 'Verifica cobertura y prestaciones de una obra social.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/obras-sociales/verificar',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'obra_social' => [
                            'type' => 'string',
                            'description' => 'Nombre de la obra social',
                        ],
                        'plan' => [
                            'type' => 'string',
                            'description' => 'Plan de la obra social',
                        ],
                        'prestacion' => [
                            'type' => 'string',
                            'description' => 'Prestación a consultar (opcional)',
                        ],
                    ],
                    'required' => ['obra_social'],
                ],
                'external_api_mapping' => [
                    'accepted' => 'data.aceptada',
                    'coverage' => 'data.cobertura',
                    'message' => 'data.mensaje',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'consultar_prestaciones',
                'display_name' => 'Consultar Prestaciones',
                'description' => 'Consulta las prestaciones cubiertas por una obra social.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/obras-socales/prestaciones',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'obra_social' => [
                            'type' => 'string',
                            'description' => 'Nombre de la obra social',
                        ],
                    ],
                    'required' => ['obra_social'],
                ],
                'external_api_mapping' => [
                    'results' => 'data.prestaciones',
                    'name' => 'nombre',
                    'coverage' => 'cobertura',
                ],
                'is_active' => true,
                'status' => 1,
            ],
        ];
    }

    /**
     * 🍽️ RESTAURANTE - 5 Tools
     */
    private function getRestaurantTools(): array
    {
        return [
            [
                'name' => 'consultar_menu',
                'display_name' => 'Consultar Menú',
                'description' => 'Consulta el menú completo con categorías y precios.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/menu',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'categoria' => [
                            'type' => 'string',
                            'description' => 'Filtrar por categoría (opcional)',
                        ],
                    ],
                ],
                'external_api_mapping' => [
                    'results' => 'data.menu_items',
                    'name' => 'nombre',
                    'description' => 'descripcion',
                    'price' => 'precio',
                    'category' => 'categoria',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'buscar_platillo',
                'display_name' => 'Buscar Platillo',
                'description' => 'Busca un platillo específico por nombre.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/menu/buscar',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'nombre' => [
                            'type' => 'string',
                            'description' => 'Nombre del platillo a buscar',
                        ],
                    ],
                    'required' => ['nombre'],
                ],
                'external_api_mapping' => [
                    'results' => 'data.platillos',
                    'name' => 'nombre',
                    'price' => 'precio',
                    'available' => 'disponible',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'verificar_disponibilidad_restaurante',
                'display_name' => 'Verificar Disponibilidad',
                'description' => 'Verifica la disponibilidad de un platillo.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/menu/{platillo_id}/disponibilidad',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'platillo_id' => [
                            'type' => 'string',
                            'description' => 'ID del platillo',
                        ],
                        'cantidad' => [
                            'type' => 'integer',
                            'description' => 'Cantidad deseada',
                        ],
                    ],
                    'required' => ['platillo_id'],
                ],
                'external_api_mapping' => [
                    'available' => 'data.disponible',
                    'quantity' => 'data.cantidad_disponible',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'consultar_precios_restaurante',
                'display_name' => 'Consultar Precios',
                'description' => 'Consulta los precios actuales del menú.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/menu/precios',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [],
                ],
                'external_api_mapping' => [
                    'results' => 'data.precios',
                    'item' => 'item',
                    'price' => 'precio',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'reservar_mesa',
                'display_name' => 'Reservar Mesa',
                'description' => 'Reserva una mesa para un fecha y hora específica.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/reservas',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'fecha' => [
                            'type' => 'string',
                            'description' => 'Fecha en formato YYYY-MM-DD',
                        ],
                        'hora' => [
                            'type' => 'string',
                            'description' => 'Hora en formato HH:MM',
                        ],
                        'cantidad_personas' => [
                            'type' => 'integer',
                            'description' => 'Número de personas',
                        ],
                        'nombre' => [
                            'type' => 'string',
                            'description' => 'Nombre de la reserva',
                        ],
                        'telefono' => [
                            'type' => 'string',
                            'description' => 'Teléfono de contacto',
                        ],
                    ],
                    'required' => ['fecha', 'hora', 'cantidad_personas'],
                ],
                'external_api_mapping' => [
                    'success' => 'data.reserva_exitosa',
                    'reservation_id' => 'data.reserva_id',
                    'confirmation' => 'data.mensaje',
                ],
                'is_active' => true,
                'status' => 1,
            ],
        ];
    }

    /**
     * 🛒 MINI MERCADO/KIOSCO - 5 Tools
     */
    private function getRetailTools(): array
    {
        return [
            [
                'name' => 'buscar_producto_retail',
                'display_name' => 'Buscar Producto',
                'description' => 'Busca productos por nombre o categoría.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/productos/buscar',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'nombre' => [
                            'type' => 'string',
                            'description' => 'Nombre del producto a buscar',
                        ],
                        'categoria' => [
                            'type' => 'string',
                            'description' => 'Categoría del producto',
                        ],
                    ],
                    'required' => [],
                ],
                'external_api_mapping' => [
                    'results' => 'data.productos',
                    'name' => 'nombre',
                    'price' => 'precio',
                    'stock' => 'stock',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'consultar_stock_retail',
                'display_name' => 'Consultar Stock',
                'description' => 'Consulta el stock actual de un producto.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/productos/{producto_id}/stock',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'producto_id' => [
                            'type' => 'string',
                            'description' => 'ID del producto',
                        ],
                    ],
                    'required' => ['producto_id'],
                ],
                'external_api_mapping' => [
                    'stock' => 'data.stock',
                    'available' => 'data.disponible',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'consultar_precio_retail',
                'display_name' => 'Consultar Precio',
                'description' => 'Consulta el precio de un producto.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/productos/{producto_id}/precio',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'producto_id' => [
                            'type' => 'string',
                            'description' => 'ID del producto',
                        ],
                    ],
                    'required' => ['producto_id'],
                ],
                'external_api_mapping' => [
                    'price' => 'data.precio',
                    'currency' => 'data.moneda',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'listar_ofertas_vigentes',
                'display_name' => 'Listar Ofertas',
                'description' => 'Lista todas las ofertas y promociones vigentes.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/ofertas',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [],
                ],
                'external_api_mapping' => [
                    'results' => 'data.ofertas',
                    'product' => 'producto',
                    'discount' => 'descuento',
                    'valid_until' => 'valido_hasta',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'calcular_total_carrito',
                'display_name' => 'Calcular Total Carrito',
                'description' => 'Calcula el total de una lista de productos aplicando descuentos.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/carrito/calcular',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'productos_ids' => [
                            'type' => 'array',
                            'items' => ['type' => 'string'],
                            'description' => 'Lista de IDs de productos',
                        ],
                        'cantidades' => [
                            'type' => 'array',
                            'items' => ['type' => 'integer'],
                            'description' => 'Cantidad de cada producto',
                        ],
                    ],
                    'required' => ['productos_ids'],
                ],
                'external_api_mapping' => [
                    'subtotal' => 'data.subtotal',
                    'discounts' => 'data.descuentos',
                    'total' => 'data.total',
                ],
                'is_active' => true,
                'status' => 1,
            ],
        ];
    }

    /**
     * 🔧 SERVICIOS - 6 Tools
     */
    private function getServicesTools(): array
    {
        return [
            [
                'name' => 'listar_servicios_disponibles',
                'display_name' => 'Listar Servicios',
                'description' => 'Lista todos los servicios disponibles.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/servicios',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'categoria' => [
                            'type' => 'string',
                            'description' => 'Filtrar por categoría (opcional)',
                        ],
                    ],
                ],
                'external_api_mapping' => [
                    'results' => 'data.servicios',
                    'name' => 'nombre',
                    'description' => 'descripcion',
                    'price' => 'precio',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'consultar_disponibilidad_servicio',
                'display_name' => 'Consultar Disponibilidad',
                'description' => 'Consulta la disponibilidad de un servicio para una fecha.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/servicios/{servicio_id}/disponibilidad',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'servicio_id' => [
                            'type' => 'string',
                            'description' => 'ID del servicio',
                        ],
                        'fecha' => [
                            'type' => 'string',
                            'description' => 'Fecha en formato YYYY-MM-DD',
                        ],
                    ],
                    'required' => ['servicio_id'],
                ],
                'external_api_mapping' => [
                    'available' => 'data.disponible',
                    'slots' => 'data.horarios_disponibles',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'agendar_cita',
                'display_name' => 'Agendar Cita',
                'description' => 'Agenda una cita para un servicio.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/citas',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'servicio_id' => [
                            'type' => 'string',
                            'description' => 'ID del servicio',
                        ],
                        'fecha' => [
                            'type' => 'string',
                            'description' => 'Fecha en formato YYYY-MM-DD',
                        ],
                        'hora' => [
                            'type' => 'string',
                            'description' => 'Hora en formato HH:MM',
                        ],
                        'cliente' => [
                            'type' => 'string',
                            'description' => 'Nombre del cliente',
                        ],
                        'telefono' => [
                            'type' => 'string',
                            'description' => 'Teléfono del cliente',
                        ],
                    ],
                    'required' => ['servicio_id', 'fecha', 'hora', 'cliente'],
                ],
                'external_api_mapping' => [
                    'success' => 'data.cita_agendada',
                    'appointment_id' => 'data.cita_id',
                    'confirmation' => 'data.mensaje_confirmacion',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'cancelar_cita',
                'display_name' => 'Cancelar Cita',
                'description' => 'Cancela una cita previamente agendada.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/citas/cancelar',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'cita_id' => [
                            'type' => 'string',
                            'description' => 'ID de la cita a cancelar',
                        ],
                        'motivo' => [
                            'type' => 'string',
                            'description' => 'Motivo de cancelación',
                        ],
                    ],
                    'required' => ['cita_id'],
                ],
                'external_api_mapping' => [
                    'success' => 'data.cancelacion_exitosa',
                    'message' => 'data.mensaje',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'reprogramar_cita',
                'display_name' => 'Reprogramar Cita',
                'description' => 'Reprograma una cita existente a una nueva fecha/hora.',
                'tool_type' => 'external_api',
                'external_api_method' => 'POST',
                'external_api_url' => '/citas/reprogramar',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'cita_id' => [
                            'type' => 'string',
                            'description' => 'ID de la cita',
                        ],
                        'nueva_fecha' => [
                            'type' => 'string',
                            'description' => 'Nueva fecha en formato YYYY-MM-DD',
                        ],
                        'nueva_hora' => [
                            'type' => 'string',
                            'description' => 'Nueva hora en formato HH:MM',
                        ],
                    ],
                    'required' => ['cita_id', 'nueva_fecha', 'nueva_hora'],
                ],
                'external_api_mapping' => [
                    'success' => 'data.reprogramacion_exitosa',
                    'new_datetime' => 'data.nueva_fecha_hora',
                    'message' => 'data.mensaje',
                ],
                'is_active' => true,
                'status' => 1,
            ],
            [
                'name' => 'consultar_precios_servicios',
                'display_name' => 'Consultar Precios',
                'description' => 'Consulta los precios de los servicios.',
                'tool_type' => 'external_api',
                'external_api_method' => 'GET',
                'external_api_url' => '/servicios/precios',
                'parameters_schema' => [
                    'type' => 'object',
                    'properties' => [],
                ],
                'external_api_mapping' => [
                    'results' => 'data.precios',
                    'service' => 'servicio',
                    'price' => 'precio',
                ],
                'is_active' => true,
                'status' => 1,
            ],
        ];
    }
}
