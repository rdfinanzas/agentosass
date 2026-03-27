<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('industry_types', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('name_key')->unique();
            $table->string('display_name')->nullable();
            $table->string('icon')->nullable()->default('🏢');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Insertar tipos de industria por defecto
        DB::table('industry_types')->insert([
            [
                'uid' => uniqid('ind_'),
                'name_key' => 'pharmacy',
                'display_name' => 'Farmacia',
                'icon' => '💊',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uid' => uniqid('ind_'),
                'name_key' => 'clinic',
                'display_name' => 'Clínica/Médico',
                'icon' => '🏥',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uid' => uniqid('ind_'),
                'name_key' => 'retail',
                'display_name' => 'Retail/Tienda',
                'icon' => '🏪',
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uid' => uniqid('ind_'),
                'name_key' => 'restaurant',
                'display_name' => 'Restaurante',
                'icon' => '🍽️',
                'sort_order' => 4,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uid' => uniqid('ind_'),
                'name_key' => 'logistics',
                'display_name' => 'Logística',
                'icon' => '🚚',
                'sort_order' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uid' => uniqid('ind_'),
                'name_key' => 'services',
                'display_name' => 'Servicios',
                'icon' => '🔧',
                'sort_order' => 6,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uid' => uniqid('ind_'),
                'name_key' => 'custom',
                'display_name' => 'Personalizado',
                'icon' => '⚙️',
                'sort_order' => 99,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('industry_types');
    }
};
