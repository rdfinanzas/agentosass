<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SystemAiConfiguration;

class UpdateIndustries extends Command
{
    protected $signature = 'industries:update';
    protected $description = 'Actualizar la lista de industrias disponibles';

    public function handle(): int
    {
        $this->info('Actualizando industrias...');

        $industries = [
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
        ];

        $config = SystemAiConfiguration::byKey('available_industries')->first();

        if ($config) {
            $config->update([
                'value' => json_encode($industries),
            ]);
            $this->info('Industrias actualizadas correctamente.');
        } else {
            SystemAiConfiguration::create([
                'key' => 'available_industries',
                'type' => 'json',
                'value' => json_encode($industries),
                'data_type' => 3,
                'group' => 'industries',
                'display_name' => 'Industrias Disponibles',
                'description' => 'Define qué industrias están disponibles para los vendors',
                'is_active' => true,
            ]);
            $this->info('Industrias creadas correctamente.');
        }

        // Limpiar cache
        \Cache::forget('system_ai_available_industries');
        $this->info('Cache limpiada.');

        return 0;
    }
}
