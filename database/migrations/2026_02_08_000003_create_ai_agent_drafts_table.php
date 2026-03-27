<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla para guardar drafts (borradores) de agentes en creación
     * Reemplaza el uso de vendor_settings para drafts
     */
    public function up(): void
    {
        Schema::create('ai_agent_drafts', function (Blueprint $table) {
            $table->id();

            // Relación con el vendor (convención Laravel estándar)
            $table->unsignedBigInteger('vendor_id');

            // Datos básicos del agente
            $table->string('name')->nullable();
            $table->string('industry_type', 100)->nullable();
            $table->string('role_type', 100)->nullable();

            // Configuración del negocio (Paso 1bis)
            $table->text('business_description')->nullable();
            $table->string('business_hours', 255)->nullable();
            $table->string('business_location', 500)->nullable();
            $table->string('payment_methods', 500)->nullable();

            // Herramientas nativas (JSON porque es variable)
            $table->json('tools_config')->nullable();

            // Herramientas personalizadas (JSON array)
            $table->json('custom_tools')->nullable();

            // Flujo generado (opcional, si el usuario ya lo generó)
            $table->text('generated_flow')->nullable();

            // Control del proceso
            $table->integer('current_step')->default(1);
            $table->timestamp('completed_at')->nullable();

            // Timestamps
            $table->timestamps();
            $table->softDeletes();

            // Índices
            $table->index('vendor_id');
            $table->index('industry_type');
            $table->index('completed_at'); // Para encontrar drafts incompletos
            $table->index('created_at');   // Para eliminar drafts viejos
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_agent_drafts');
    }
};
