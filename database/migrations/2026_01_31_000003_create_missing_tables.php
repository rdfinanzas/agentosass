<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tabla: ai_agent_tool_templates
        if (!Schema::hasTable('ai_agent_tool_templates')) {
            Schema::create('ai_agent_tool_templates', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('vendors__id')->nullable()
                    ->comment('NULL = plantilla global del sistema, ID = plantilla personalizada del vendor');

                // Identificación
                $table->string('uid', 50)->unique();
                $table->string('slug', 100)->unique()
                    ->comment('Slug único para URLs: ej: check-stock-shopify');
                $table->string('name', 100)
                    ->comment('Nombre técnico de la herramienta: ej: check_stock_shopify');
                $table->string('display_name', 255)
                    ->comment('Nombre visible para el usuario: ej: Consultar Stock en Shopify');

                // Categorización
                $table->enum('template_type', ['system', 'user_custom'])->default('user_custom')
                    ->comment('system = creada por el sistema, user_custom = creada por el usuario');
                $table->enum('category', [
                    'ecommerce',
                    'pharmacy',
                    'clinic',
                    'restaurant',
                    'logistics',
                    'services',
                    'crm',
                    'payment',
                    'custom'
                ])->default('custom');
                $table->json('tags')->nullable()
                    ->comment('Tags para búsqueda: ["shopify", "stock", "ecommerce"]');

                // Descripción para la IA
                $table->text('description')
                    ->comment('Descripción técnica que se usa para generar el prompt de la IA');
                $table->text('user_description_template')->nullable()
                    ->comment('Template de descripción que el usuario puede personalizar');

                // Tipo de fuente de datos
                $table->enum('data_source_type', [
                    'external_api',
                    'google_sheets',
                    'excel_local',
                    'third_party_integration'
                ])->default('external_api')
                    ->comment('third_party_integration para Shopify, WooCommerce, etc.');

                // Configuración de integración con terceros
                $table->string('integration_provider')->nullable()
                    ->comment('Proveedor: shopify, woocommerce, mercadolibre, etc.');

                // Configuración de la API externa
                $table->string('external_api_url_template')->nullable()
                    ->comment('Template de URL con placeholders: {shop_url}/admin/api/{version}/products/{id}.json');
                $table->string('external_api_method', 10)->default('GET');
                $table->json('external_api_headers_template')->nullable()
                    ->comment('Headers con placeholders: {"Authorization": "Bearer {api_key}"}');
                $table->text('external_api_body_template')->nullable()
                    ->comment('Template del body para POST/PUT');
                $table->json('external_api_mapping')->nullable()
                    ->comment('Mapeo de respuesta: {"stock": "inventory_quantity", "price": "price"}');

                // Parámetros (JSON Schema)
                $table->json('parameters_schema')->nullable()
                    ->comment('JSON Schema de parámetros requeridos');
                $table->json('parameters_ui_config')->nullable()
                    ->comment('Configuración de UI para parámetros (labels, placeholders, etc.)');

                // Tipo de operación
                $table->enum('operation_type', ['read', 'write', 'both'])->default('read')
                    ->comment('read = solo consulta, write = solo escritura, both = ambas');

                // Configuración de caché
                $table->unsignedInteger('cache_ttl')->default(300)
                    ->comment('Tiempo de caché en segundos para operaciones de lectura');
                $table->string('cache_key_prefix')->nullable();

                // Estado y metadata
                $table->boolean('is_active')->default(true);
                $table->boolean('is_public')->default(false)
                    ->comment('Si es true, otros vendors pueden ver/usar esta plantilla');
                $table->unsignedInteger('usage_count')->default(0)
                    ->comment('Contador de cuántas veces se usa esta plantilla');
                $table->json('metadata')->nullable()
                    ->comment('Metadata adicional flexible');

                $table->timestamps();
                $table->softDeletes();

                // Índices
                $table->index(['vendors__id', 'template_type', 'is_active'], 'vendor_type_active_idx');
                $table->index('category', 'category_idx');
                $table->index('data_source_type', 'data_source_idx');
                $table->index('integration_provider', 'provider_idx');
                $table->index(['slug', 'is_active'], 'slug_active_idx');
                $table->index('is_public', 'is_public_idx');
            });
        }

        // Tabla: vendor_third_party_integrations
        if (!Schema::hasTable('vendor_third_party_integrations')) {
            Schema::create('vendor_third_party_integrations', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('vendors__id');
                $table->string('uid', 50)->unique();

                // Tipo de integración
                $table->enum('provider', [
                    'shopify',
                    'woocommerce',
                    'mercadolibre',
                    'tiendanube',
                    'google_analytics',
                    'facebook',
                    'instagram',
                    'whatsapp_business',
                    'stripe',
                    'mercado_pago',
                    'custom'
                ])->default('custom');

                // Credenciales (se recomienda encriptarlas a nivel de aplicación)
                $table->string('api_key')->nullable();
                $table->string('api_secret')->nullable();
                $table->string('access_token')->nullable()
                    ->comment('Token de acceso OAuth o Bearer');
                $table->string('refresh_token')->nullable()
                    ->comment('Token para refrescar el access_token');
                $table->text('credentials_json')->nullable()
                    ->comment('Credenciales adicionales en JSON flexible');

                // Configuración específica del proveedor
                $table->string('shop_url')->nullable()
                    ->comment('URL de la tienda para Shopify/WooCommerce/TiendaNube');
                $table->string('store_id')->nullable()
                    ->comment('ID de la tienda en el proveedor');
                $table->json('provider_config')->nullable()
                    ->comment('Configuración específica del proveedor (webhooks, webhooks_url, etc.)');

                // Estado
                $table->boolean('is_active')->default(true);
                $table->boolean('is_verified')->default(false)
                    ->comment('Si las credenciales fueron verificadas exitosamente');
                $table->timestamp('last_verified_at')->nullable();
                $table->text('verification_error')->nullable()
                    ->comment('Último error de verificación para mostrar al usuario');

                // Estadísticas
                $table->unsignedInteger('total_requests')->default(0)
                    ->comment('Total de requests realizados a esta integración');
                $table->unsignedInteger('failed_requests')->default(0)
                    ->comment('Total de requests fallidos');
                $table->timestamp('last_used_at')->nullable()
                    ->comment('Última vez que se usó esta integración');

                $table->timestamps();
                $table->softDeletes();

                // Foreign key
                $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');

                // Índices
                $table->index(['vendors__id', 'provider', 'is_active'], 'vendor_provider_active_idx');
                $table->index(['vendors__id', 'is_active'], 'vendor_active_idx');
                $table->index('provider', 'provider_idx');
                $table->index('is_verified', 'verified_idx');
            });
        }

        // Tabla: agent_simulator_usage
        if (!Schema::hasTable('agent_simulator_usage')) {
            Schema::create('agent_simulator_usage', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('vendors__id');
                $table->string('month', 7)->comment('Formato: YYYY-MM');
                $table->unsignedInteger('tokens_used')->default(0)->comment('Tokens usados este mes');
                $table->unsignedInteger('messages_count')->default(0)->comment('Mensajes procesados este mes');
                $table->unsignedInteger('sessions_count')->default(0)->comment('Sesiones creadas este mes');
                $table->unsignedInteger('tools_executed')->default(0)->comment('Herramientas ejecutadas este mes');
                $table->timestamps();

                // Unique constraint para un vendor en un mes específico
                $table->unique(['vendors__id', 'month'], 'unique_vendor_month');
                $table->index(['vendors__id', 'month'], 'idx_vendor_month');
            });
        }

        // Tabla: agent_simulator_sessions
        if (!Schema::hasTable('agent_simulator_sessions')) {
            Schema::create('agent_simulator_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('vendors__id');
                $table->unsignedBigInteger('ai_agents__id');
                $table->string('session_id', 50)->unique()->comment('UUID de la sesión');
                $table->enum('mode', ['sandbox', 'preview'])->default('sandbox')
                    ->comment('sandbox = no guarda datos, preview = testing real');
                $table->unsignedInteger('message_count')->default(0);
                $table->unsignedInteger('tokens_used')->default(0);
                $table->unsignedInteger('tools_executed')->default(0);
                $table->enum('status', ['active', 'completed', 'error'])->default('active');
                $table->json('metadata')->nullable()->comment('Info adicional');
                $table->timestamps();

                $table->index(['vendors__id', 'ai_agents__id'], 'idx_vendor_agent');
                $table->index('session_id', 'idx_session');
            });
        }

        // Tabla: agent_simulator_messages
        if (!Schema::hasTable('agent_simulator_messages')) {
            Schema::create('agent_simulator_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agent_simulator_session_id');
                $table->enum('direction', ['incoming', 'outgoing']);
                $table->text('content');
                $table->enum('role', ['user', 'assistant', 'system', 'tool']);
                $table->unsignedInteger('tokens_used')->default(0);
                $table->json('tool_calls')->nullable()->comment('Herramientas ejecutadas');
                $table->string('intention_detected')->nullable()->comment('Intención detectada');
                $table->decimal('confidence_score', 3, 2)->nullable()->comment('Confianza de la intención');
                $table->json('debug_info')->nullable()->comment('Info de debug completa');
                $table->timestamp('created_at')->nullable();

                $table->index('agent_simulator_session_id', 'idx_session');
                $table->index('direction', 'idx_direction');

                $table->foreign('agent_simulator_session_id')
                    ->references('id')
                    ->on('agent_simulator_sessions')
                    ->onDelete('cascade');
            });
        }

        // Tabla: vendor_production_usage
        if (!Schema::hasTable('vendor_production_usage')) {
            Schema::create('vendor_production_usage', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('vendors__id');
                $table->string('month', 7)->comment('Formato: YYYY-MM');
                $table->unsignedInteger('conversations_count')->default(0)->comment('Conversaciones únicas');
                $table->unsignedInteger('total_tokens_used')->default(0)->comment('Tokens de DeepSeek usados');
                $table->unsignedInteger('meta_messages_sent')->default(0)->comment('Mensajes de Meta API enviados');
                $table->timestamps();

                $table->unique(['vendors__id', 'month'], 'unique_vendor_month');
                $table->index(['vendors__id', 'month'], 'idx_vendor_month');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_production_usage');
        Schema::dropIfExists('agent_simulator_messages');
        Schema::dropIfExists('agent_simulator_sessions');
        Schema::dropIfExists('agent_simulator_usage');
        Schema::dropIfExists('vendor_third_party_integrations');
        Schema::dropIfExists('ai_agent_tool_templates');
    }
};
