<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\AiAgentToolTemplate;

class AiAgentToolTemplatesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Migra el HARDCODED industryToolsConfig a la base de datos
     */
    public function run(): void
    {
        $templates = $this->getTemplates();

        foreach ($templates as $template) {
            // Verificar si ya existe por slug
            $existing = AiAgentToolTemplate::where('slug', $template['slug'])->first();

            if (!$existing) {
                AiAgentToolTemplate::create($template);
                $this->command->info("Created template: {$template['name']}");
            } else {
                $this->command->comment("Skipped existing: {$template['name']}");
            }
        }
    }

    /**
     * Get all tool templates from the hardcoded JavaScript config
     */
    private function getTemplates(): array
    {
        $now = now();

        // Helper para crear una plantilla
        $make = function ($category, $id, $name, $description, $icon, $operationType, $supportedSources, $defaultSource, $suggestedDescriptions, $fields = []) use ($now) {
            return [
                'vendors__id' => null, // NULL = template del sistema
                'uid' => 'tpl_' . uniqid(),
                'slug' => "{$category}-{$id}",
                'name' => $id,
                'display_name' => $name,
                'icon' => $icon,
                'template_type' => 'system',
                'category' => $category === 'retail' ? 'ecommerce' : $category,
                'tags' => [$category === 'retail' ? 'ecommerce' : $category],
                'description' => $description,
                'user_description_template' => null,
                'suggested_descriptions' => $suggestedDescriptions,
                'data_source_type' => $defaultSource,
                'supported_data_sources' => $supportedSources,
                'default_data_source' => $defaultSource,
                'integration_provider' => null,
                'external_api_url_template' => null,
                'external_api_method' => 'GET',
                'external_api_headers_template' => null,
                'external_api_body_template' => null,
                'external_api_mapping' => null,
                'parameters_schema' => null,
                'parameters_ui_config' => $fields ?: null,
                'operation_type' => $operationType,
                'cache_ttl' => 300,
                'cache_key_prefix' => null,
                'is_active' => true,
                'is_public' => true,
                'usage_count' => 0,
                'metadata' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        };

        return [
            // ============================================
            // PHARMACY (Farmacia)
            // ============================================
            $make('pharmacy', 'productos', 'Consulta de Productos',
                'Permite consultar stock, precios y buscar medicamentos.',
                '📦', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'google_sheets',
                [
                    'Buscar productos y verificar stock antes de responder.',
                    'Si el producto no tiene stock, sugerir alternativas del mismo principio activo.',
                    'Priorizar resultados genéricos si el cliente menciona precio.'
                ],
                [
                    ['name' => 'api_productos', 'label' => 'API de Productos (URL)', 'placeholder' => 'https://api.tusistema.com/productos', 'type' => 'url'],
                    ['name' => 'api_productos_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('pharmacy', 'obra_social', 'Consulta de Obra Social',
                'Verifica cobertura y beneficios de obras sociales.',
                '🏥', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'google_sheets',
                [
                    'Para consultas de obra social, solo mencionar productos con cobertura.',
                    'Verificar el plan del cliente antes de responder cobertura.'
                ],
                [
                    ['name' => 'api_obra_social', 'label' => 'API de Obra Social (URL)', 'placeholder' => 'https://api.tusistema.com/obra-social', 'type' => 'url'],
                    ['name' => 'api_obra_social_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('pharmacy', 'sintomas', 'Búsqueda por Síntoma',
                'Busca medicamentos según síntomas del paciente.',
                '💊', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'google_sheets',
                [
                    'Recomendar productos basados en síntomas descritos.',
                    'Siempre incluir advertencia de consultar médico para síntomas graves.'
                ],
                [
                    ['name' => 'api_sintomas', 'label' => 'API de Búsqueda (URL)', 'placeholder' => 'https://api.tusistema.com/buscar-sintomas', 'type' => 'url'],
                    ['name' => 'api_sintomas_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            // ============================================
            // CLINIC (Clínica/Médico)
            // ============================================
            $make('clinic', 'turnos', 'Gestión de Turnos',
                'Permite agendar, cancelar y consultar turnos.',
                '📅', 'both',
                ['external_api', 'google_sheets'],
                'google_sheets',
                [
                    'Verificar disponibilidad del profesional antes de ofrecer turno.',
                    'Recordar al paciente traer documentación previa si aplica.',
                    'Para turnos pediátricos, verificar edad del paciente primero.',
                    'Si el especialista no tiene disponibilidad, ofrecer fechas alternativas.'
                ],
                [
                    ['name' => 'api_turnos', 'label' => 'API de Turnos (URL)', 'placeholder' => 'https://api.tusistema.com/turnos', 'type' => 'url'],
                    ['name' => 'api_turnos_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('clinic', 'turnos_read', 'Consulta de Turnos',
                'Solo consulta disponibilidad de turnos.',
                '🔍', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'excel_local',
                ['Consultar disponibilidad de turnos sin agendar.'],
                [
                    ['name' => 'api_turnos', 'label' => 'API de Turnos (URL)', 'placeholder' => 'https://api.tusistema.com/turnos', 'type' => 'url'],
                    ['name' => 'api_turnos_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('clinic', 'especialistas', 'Buscador de Especialistas',
                'Busca médicos por especialidad y disponibilidad.',
                '👨‍⚕️', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'google_sheets',
                [],
                [
                    ['name' => 'api_especialistas', 'label' => 'API de Especialistas (URL)', 'placeholder' => 'https://api.tusistema.com/especialistas', 'type' => 'url'],
                    ['name' => 'api_especialistas_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('clinic', 'disponibilidad', 'Consulta de Disponibilidad',
                'Consulta horarios disponibles para agendar.',
                '🕐', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'excel_local',
                [],
                [
                    ['name' => 'api_disponibilidad', 'label' => 'API de Disponibilidad (URL)', 'placeholder' => 'https://api.tusistema.com/disponibilidad', 'type' => 'url'],
                    ['name' => 'api_disponibilidad_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            // ============================================
            // ECOMMERCE (Retail/Tienda)
            // ============================================
            $make('ecommerce', 'productos', 'Consulta de Productos',
                'Permite consultar stock, precios y buscar productos.',
                '📦', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'google_sheets',
                [
                    'Buscar productos y verificar stock antes de responder.',
                    'Si hay promociones vigentes, mencionarlas al cliente.',
                    'Para productos sin stock, sugerir productos similares.',
                    'Priorizar resultados de la misma categoría si está disponible.'
                ],
                [
                    ['name' => 'api_productos', 'label' => 'API de Productos (URL)', 'placeholder' => 'https://api.tusistema.com/productos', 'type' => 'url'],
                    ['name' => 'api_productos_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('retail', 'categorias', 'Búsqueda por Categoría',
                'Busca productos por categoría.',
                '🔍', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'excel_local',
                [],
                [
                    ['name' => 'api_categorias', 'label' => 'API de Categorías (URL)', 'placeholder' => 'https://api.tusistema.com/categorias', 'type' => 'url'],
                    ['name' => 'api_categorias_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('retail', 'promociones', 'Promociones y Ofertas',
                'Consulta promociones vigentes.',
                '🏷️', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'excel_local',
                [],
                [
                    ['name' => 'api_promociones', 'label' => 'API de Promociones (URL)', 'placeholder' => 'https://api.tusistema.com/promociones', 'type' => 'url'],
                    ['name' => 'api_promociones_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            // ============================================
            // RESTAURANT (Restaurante)
            // ============================================
            $make('restaurant', 'menu', 'Carta de Menú',
                'Muestra el menú completo con precios.',
                '🍜', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'google_sheets',
                [
                    'Para consultas de menú, mencionar ingredientes alérgicos cuando aplique.',
                    'Si el cliente menciona dietary restrictions, filtrar resultados.'
                ],
                [
                    ['name' => 'api_menu', 'label' => 'API de Menú (URL)', 'placeholder' => 'https://api.tusistema.com/menu', 'type' => 'url'],
                    ['name' => 'api_menu_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('restaurant', 'reservas', 'Gestión de Reservas',
                'Permite hacer y consultar reservas.',
                '📅', 'both',
                ['external_api', 'google_sheets'],
                'google_sheets',
                [
                    'Para reservas grandes, mencionar que se requiere confirmación anticipada.',
                    'Mencionar tiempo de espera estimado si es relevante.',
                    'Verificar disponibilidad antes de confirmar reserva.'
                ],
                [
                    ['name' => 'api_reservas', 'label' => 'API de Reservas (URL)', 'placeholder' => 'https://api.tusistema.com/reservas', 'type' => 'url'],
                    ['name' => 'api_reservas_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('restaurant', 'reservas_read', 'Consulta de Reservas',
                'Solo consulta disponibilidad, sin reservar.',
                '🔍', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'excel_local',
                ['Consultar disponibilidad de mesas sin hacer reservas.'],
                [
                    ['name' => 'api_reservas', 'label' => 'API de Reservas (URL)', 'placeholder' => 'https://api.tusistema.com/reservas', 'type' => 'url'],
                    ['name' => 'api_reservas_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('restaurant', 'mesas', 'Disponibilidad de Mesas',
                'Consulta mesas disponibles por horario.',
                '🪑', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'excel_local',
                [],
                [
                    ['name' => 'api_mesas', 'label' => 'API de Mesas (URL)', 'placeholder' => 'https://api.tusistema.com/mesas', 'type' => 'url'],
                    ['name' => 'api_mesas_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            // ============================================
            // SERVICES (Servicios)
            // ============================================
            $make('services', 'citas', 'Agenda de Citas',
                'Permite agendar y consultar citas.',
                '📅', 'both',
                ['external_api', 'google_sheets'],
                'google_sheets',
                [
                    'Verificar disponibilidad antes de ofrecer cita.',
                    'Recordar al cliente traer documentos necesarios.',
                    'Para citas de seguimiento, verificar historial previo.',
                    'Mencionar duración estimada de la cita si aplica.'
                ],
                [
                    ['name' => 'api_citas', 'label' => 'API de Citas (URL)', 'placeholder' => 'https://api.tusistema.com/citas', 'type' => 'url'],
                    ['name' => 'api_citas_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('services', 'citas_read', 'Consulta de Citas',
                'Solo consulta disponibilidad, sin agendar.',
                '🔍', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'excel_local',
                ['Consultar disponibilidad de citas sin agendar.'],
                [
                    ['name' => 'api_citas', 'label' => 'API de Citas (URL)', 'placeholder' => 'https://api.tusistema.com/citas', 'type' => 'url'],
                    ['name' => 'api_citas_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('services', 'servicios', 'Catálogo de Servicios',
                'Muestra los servicios disponibles.',
                '📋', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'google_sheets',
                [],
                [
                    ['name' => 'api_servicios', 'label' => 'API de Servicios (URL)', 'placeholder' => 'https://api.tusistema.com/servicios', 'type' => 'url'],
                    ['name' => 'api_servicios_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),

            $make('services', 'servicios_disponibilidad', 'Consulta de Disponibilidad',
                'Consulta horarios disponibles.',
                '🕐', 'read',
                ['external_api', 'google_sheets', 'excel_local'],
                'excel_local',
                [],
                [
                    ['name' => 'api_servicios_disponibilidad', 'label' => 'API de Disponibilidad (URL)', 'placeholder' => 'https://api.tusistema.com/disponibilidad', 'type' => 'url'],
                    ['name' => 'api_servicios_disponibilidad_token', 'label' => 'Token de autenticación', 'placeholder' => 'Bearer token o API key', 'type' => 'password']
                ]
            ),
        ];
    }
}
