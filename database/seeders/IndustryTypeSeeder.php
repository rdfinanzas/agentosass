<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IndustryTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (DB::table('industry_types')->count() > 0) {
            echo "Industry types already exist, skipping seeder.\n";
            return;
        }

        $industries = [
            [
                'name_key' => 'pharmacy',
                'display_name' => 'Farmacia',
                'icon' => 'pharmacy',
                'sort_order' => 1,
            ],
            [
                'name_key' => 'clinic',
                'display_name' => 'Clínica/Sanatorio',
                'icon' => 'clinic',
                'sort_order' => 2,
            ],
            [
                'name_key' => 'retail',
                'display_name' => 'Tienda/Retail',
                'icon' => 'retail',
                'sort_order' => 3,
            ],
            [
                'name_key' => 'kiosco',
                'display_name' => 'Kiosco/Almacén',
                'icon' => 'kiosco',
                'sort_order' => 4,
            ],
            [
                'name_key' => 'distribuidora',
                'display_name' => 'Distribuidora/Mayorista',
                'icon' => 'distribuidora',
                'sort_order' => 5,
            ],
            [
                'name_key' => 'restaurant',
                'display_name' => 'Restaurante/Bar',
                'icon' => 'restaurant',
                'sort_order' => 6,
            ],
            [
                'name_key' => 'cafe',
                'display_name' => 'Cafetería',
                'icon' => 'cafe',
                'sort_order' => 7,
            ],
            [
                'name_key' => 'hotel',
                'display_name' => 'Hotel/Alojamiento',
                'icon' => 'hotel',
                'sort_order' => 8,
            ],
            [
                'name_key' => 'gym',
                'display_name' => 'Gimnasio/Fitness',
                'icon' => 'gym',
                'sort_order' => 9,
            ],
            [
                'name_key' => 'beauty',
                'display_name' => 'Belleza/Estética',
                'icon' => 'beauty',
                'sort_order' => 10,
            ],
            [
                'name_key' => 'automotive',
                'display_name' => 'Taller Mecánico/Automotriz',
                'icon' => 'automotive',
                'sort_order' => 11,
            ],
            [
                'name_key' => 'services',
                'display_name' => 'Servicios Profesionales',
                'icon' => 'services',
                'sort_order' => 12,
            ],
            [
                'name_key' => 'logistics',
                'display_name' => 'Logística/Transporte',
                'icon' => 'logistics',
                'sort_order' => 13,
            ],
            [
                'name_key' => 'education',
                'display_name' => 'Educación/Cursos',
                'icon' => 'education',
                'sort_order' => 14,
            ],
            [
                'name_key' => 'realestate',
                'display_name' => 'Inmobiliaria',
                'icon' => 'realestate',
                'sort_order' => 15,
            ],
            [
                'name_key' => 'technology',
                'display_name' => 'Tecnología/Software',
                'icon' => 'technology',
                'sort_order' => 16,
            ],
            [
                'name_key' => 'custom',
                'display_name' => 'Otro/Personalizado',
                'icon' => 'custom',
                'sort_order' => 99,
            ],
        ];

        foreach ($industries as $industry) {
            DB::table('industry_types')->insert([
                'uid' => uniqid('ind_'),
                'name_key' => $industry['name_key'],
                'display_name' => $industry['display_name'],
                'icon' => $industry['icon'],
                'sort_order' => $industry['sort_order'],
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        echo "Industry types seeded successfully.\n";
    }
}
