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
        Schema::create('vendor_excel_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('vendors__id');
            $table->string('uid', 50)->unique();

            // Información del archivo
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size');

            // Metadatos del Excel
            $table->string('sheet_name');
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('column_count')->default(0);

            // Estructura de datos
            $table->json('headers')->nullable()->comment('Headers del Excel (primera fila)');
            $table->json('data_mapping')->nullable()->comment('Mapeo de columnas para búsquedas');

            // Estado
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();

            // Timestamps
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('vendors__id')->references('_id')->on('vendors')->onDelete('cascade');
            $table->index(['vendors__id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_excel_files');
    }
};
