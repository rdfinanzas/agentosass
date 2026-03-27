<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Crea tabla para configuraciones globales del sistema AI
     * que controlan qué opciones están disponibles para los vendors.
     */
    public function up(): void
    {
        Schema::create('system_ai_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique()->comment('Clave única de configuración');
            $table->string('type')->default('json')->comment('Tipo: json, boolean, string, array');
            $table->text('value')->nullable()->comment('Valor de configuración (JSON para arrays/objetos)');
            $table->string('data_type')->default(3)->comment('1=string, 2=int, 3=json, 4=encrypted, 5=array');
            $table->string('group')->nullable()->comment('Grupo: roles, industries, agent_types, features');
            $table->string('display_name')->nullable()->comment('Nombre para mostrar en UI');
            $table->text('description')->nullable()->comment('Descripción de la configuración');
            $table->boolean('is_active')->default(true)->comment('Si está activa');
            $table->timestamps();

            // Índices
            $table->index('group');
            $table->index('is_active');
            $table->index('key');
        });

        // Insertar configuraciones por defecto
        $this->seedDefaultConfigurations();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_ai_configurations');
    }

    /**
     * Insertar configuraciones por defecto
     */
    protected function seedDefaultConfigurations(): void
    {
        $configs = [
            // ROLES DISPONIBLES PARA VENDORS
            [
                'key' => 'available_ai_roles',
                'type' => 'json',
                'value' => json_encode([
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
                ]),
                'data_type' => 3,
                'group' => 'roles',
                'display_name' => 'Roles de Agentes Disponibles',
                'description' => 'Define qué roles de agentes AI están disponibles para que los vendors los usen',
                'is_active' => true,
            ],

            // INDUSTRIAS DISPONIBLES PARA VENDORS
            [
                'key' => 'available_industries',
                'type' => 'json',
                'value' => json_encode([
                    'retail' => [
                        'name' => 'Tienda/Retail',
                        'description' => 'Comercios, tiendas, distribuidoras',
                        'icon' => '🛒',
                        'is_active' => true,
                        'sort_order' => 1,
                    ],
                    'pharmacy' => [
                        'name' => 'Farmacia',
                        'description' => 'Farmacias y droguerías',
                        'icon' => '💊',
                        'is_active' => true,
                        'sort_order' => 2,
                    ],
                    'clinic' => [
                        'name' => 'Clínica/Sanatorio',
                        'description' => 'Clínicas, consultorios médicos',
                        'icon' => '🏥',
                        'is_active' => true,
                        'sort_order' => 3,
                    ],
                    'restaurant' => [
                        'name' => 'Restaurante',
                        'description' => 'Restaurantes, cafeterías, bares',
                        'icon' => '🍽️',
                        'is_active' => true,
                        'sort_order' => 4,
                    ],
                    'logistics' => [
                        'name' => 'Logística',
                        'description' => 'Empresas de envíos y transportes',
                        'icon' => '🚚',
                        'is_active' => true,
                        'sort_order' => 5,
                    ],
                    'services' => [
                        'name' => 'Servicios',
                        'description' => 'Servicios profesionales variados',
                        'icon' => '🔧',
                        'is_active' => true,
                        'sort_order' => 6,
                    ],
                    'veterinary' => [
                        'name' => 'Veterinaria',
                        'description' => 'Clínicas veterinarias',
                        'icon' => '🐾',
                        'is_active' => true,
                        'sort_order' => 7,
                    ],
                ]),
                'data_type' => 3,
                'group' => 'industries',
                'display_name' => 'Industrias Disponibles',
                'description' => 'Define qué industrias están disponibles para los vendors',
                'is_active' => true,
            ],

            // FEATURES DE AGENTES DISPONIBLES
            [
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
            ],

            // CONFIGURACIÓN DE PLANES Y LÍMITES
            [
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
                        'max_agents' => -1, // ilimitado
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
            ],
        ];

        foreach ($configs as $config) {
            \DB::table('system_ai_configurations')->insert(array_merge($config, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
};
