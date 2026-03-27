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
        Schema::create('ai_agent_tool_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id')->nullable()->comment('ID del vendor');
            $table->string('tool_name', 255)->comment('Nombre de la herramienta ejecutada');
            $table->string('data_source', 50)->nullable()->comment('Fuente de datos: google_sheets, excel_local, external_api');

            // Parámetros y respuesta
            $table->json('parameters')->nullable()->comment('Parámetros enviados a la herramienta');
            $table->text('response_body')->nullable()->comment('Respuesta obtenida');

            // Metadata
            $table->unsignedInteger('http_status_code')->nullable();
            $table->unsignedInteger('execution_time_ms')->nullable()->comment('Tiempo de ejecución en milisegundos');
            $table->boolean('success')->default(true)->comment('Si la ejecución fue exitosa');
            $table->text('error_message')->nullable()->comment('Mensaje de error si falló');
            $table->boolean('was_cached')->default(false)->comment('Si la respuesta vino de caché');

            // Timestamps
            $table->timestamp('executed_at')->useCurrent()->comment('Cuándo se ejecutó');
            $table->timestamps();
            $table->softDeletes();

            // Índices
            $table->index(['vendors__id', 'tool_name']);
            $table->index('executed_at');
            $table->index('success');
            $table->index('data_source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_agent_tool_logs');
    }
};
