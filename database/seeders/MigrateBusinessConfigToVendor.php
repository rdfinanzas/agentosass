<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MigrateBusinessConfigToVendor extends Seeder
{
    /**
     * Migrar la configuración del negocio desde ai_agents a vendors
     * Tomamos la configuración del primer agente de cada vendor
     */
    public function run(): void
    {
        Log::info('Iniciando migración de configuración del negocio a vendors...');

        $vendors = DB::table('vendors')->get();

        foreach ($vendors as $vendor) {
            // Buscar el primer agente de este vendor que tenga configuración del negocio
            $agent = DB::table('ai_agents')
                ->where('vendors__id', $vendor->_id)
                ->whereNotNull('business_description')
                ->orderBy('created_at', 'asc')
                ->first();

            if ($agent) {
                Log::info('Migrando configuración del vendor ' . $vendor->_id . ' desde agente ' . $agent->id);

                DB::table('vendors')
                    ->where('_id', $vendor->_id)
                    ->update([
                        'business_description' => $agent->business_description,
                        'business_hours' => $agent->business_hours,
                        'business_location' => $agent->business_location,
                        'payment_methods' => $agent->payment_methods,
                        'updated_at' => now(),
                    ]);
            } else {
                Log::info('Vendor ' . $vendor->_id . ' no tiene agentes con configuración del negocio');
            }
        }

        Log::info('Migración completada.');
    }
}
