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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_third_party_integrations');
    }
};
