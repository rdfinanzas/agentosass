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
            ],
            'accountant' => [
                'name' => 'Contabilidad',
                'description' => 'Metódico, preciso. Verifica cada dato dos veces.',
                'detailed_description' => 'Tu agente de contabilidad es extremadamente cuidadoso con los datos. Verifica cada información dos veces, es formal y no asume nada que no esté explícito.',
                'icon' => '📊',
                'color' => '#3b82f6',
                'is_active' => true,
                'sort_order' => 2,
            ],
            'support' => [
                'name' => 'Soporte',
                'description' => 'Empático, resolutivo. Resuelve problemas rápidamente.',
                'detailed_description' => 'Tu agente de soporte prioriza la satisfacción del cliente. Es paciente, escucha activamente los problemas y busca soluciones rápidas y efectivas.',
                'icon' => '🎧',
                'color' => '#8b5cf6',
                'is_active' => true,
                'sort_order' => 3,
            ],
            'purchasing' => [
                'name' => 'Compras',
                'description' => 'Analítico, negociador. Optimiza costos de proveedores.',
                'detailed_description' => 'Tu agente de compras optimiza costos y busca los mejores proveedores. Es estratégico, compara opciones y negocia condiciones favorables.',
                'icon' => '🛒',
                'color' => '#f59e0b',
                'is_active' => true,
                'sort_order' => 4,
            ],
            'logistics' => [
                'name' => 'Logística',
                'description' => 'Organizado, tracking-focused. Coordinación de entregas.',
                'detailed_description' => 'Tu agente de logística coordina entregas eficientemente. Es detallista con direcciones, horarios y estados de envío.',
                'icon' => '🚚',
                'color' => '#ef4444',
                'is_active' => true,
                'sort_order' => 5,
            ],
            'general' => [
                'name' => 'General',
                'description' => 'Versátil, profesional. Comportamiento equilibrado.',
                'detailed_description' => 'Un asistente equilibrado que puede manejar múltiples tipos de consultas. Es profesional, amable y se adapta según la necesidad del momento.',
                'icon' => '🤖',
                'color' => '#6b7280',
                'is_active' => true,
                'sort_order' => 99,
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
