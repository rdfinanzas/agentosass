<?php

namespace Database\Seeders;

use App\Models\Configuration;
use Illuminate\Database\Seeder;

class PricingConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $configurations = [
            // Credit Pricing
            [
                'name' => 'profit_margin_percent',
                'value' => '20',
                'data_type' => 3, // number
            ],
            [
                'name' => 'token_prices',
                'value' => json_encode([
                    'deepseek-chat' => ['prompt' => 0.0001, 'completion' => 0.0002],
                    'deepseek-coder' => ['prompt' => 0.0001, 'completion' => 0.0002],
                ]),
                'data_type' => 4, // json
            ],
            [
                'name' => 'low_balance_threshold',
                'value' => '1.00',
                'data_type' => 3, // number
            ],
            [
                'name' => 'credit_amounts',
                'value' => '5,10,20,50,100',
                'data_type' => 1, // string
            ],
            
            // Storage Plans
            [
                'name' => 'free_storage_gb',
                'value' => '1',
                'data_type' => 3, // number
            ],
            [
                'name' => 'storage_price_per_gb',
                'value' => '1',
                'data_type' => 3, // number
            ],
            [
                'name' => 'high_storage_threshold',
                'value' => '80',
                'data_type' => 3, // number
            ],
            [
                'name' => 'storage_plans',
                'value' => json_encode([
                    ['id' => 'basic', 'name' => 'Básico', 'gb' => 1, 'price' => 0, 'description' => '1 GB incluido gratis'],
                    ['id' => 'extra_5', 'name' => 'Extra 5GB', 'gb' => 5, 'price' => 5, 'description' => '5 GB adicionales'],
                    ['id' => 'extra_10', 'name' => 'Extra 10GB', 'gb' => 10, 'price' => 8, 'description' => '10 GB adicionales'],
                    ['id' => 'extra_25', 'name' => 'Extra 25GB', 'gb' => 25, 'price' => 15, 'description' => '25 GB adicionales'],
                ]),
                'data_type' => 4, // json
            ],
            [
                'name' => 'db_storage_multipliers',
                'value' => json_encode([
                    'messages' => 500,
                    'contacts' => 200,
                    'conversations' => 100,
                    'logs' => 300,
                    'files_metadata' => 150,
                ]),
                'data_type' => 4, // json
            ],
        ];

        foreach ($configurations as $config) {
            Configuration::firstOrCreate(
                ['name' => $config['name']],
                [
                    'value' => $config['value'],
                    'data_type' => $config['data_type'],
                ]
            );
        }

        $this->command->info('Pricing configurations seeded successfully!');
    }
}
