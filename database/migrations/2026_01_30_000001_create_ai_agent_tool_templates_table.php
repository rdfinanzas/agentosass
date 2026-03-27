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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_agent_tool_templates');
    }
};
