<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AgentEngineService;
use App\Services\AiAgentService;
use App\Models\AiAgent;
use App\Models\VendorSettings;

class TestAgentEngineCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agent:test-engine
                            {--vendor-id=1 : Vendor ID to test with}
                            {--message=Hola : Test message to send}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the AgentEngineService with Function Calling';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('====================================');
        $this->info('  AGENT ENGINE SERVICE TEST');
        $this->info('====================================');
        $this->newLine();

        $vendorId = (int) $this->option('vendor-id');
        $message = $this->option('message');

        // 1. Verificar configuración del vendor
        $this->info('1️⃣  Verificando configuración del vendor...');
        $vendorSettings = VendorSettings::where('vendors__id', $vendorId)
            ->where('name', 'enable_ai_agents')
            ->first();

        if (!$vendorSettings || $vendorSettings->value !== '1') {
            $this->warn('   ⚠️  AI Agents no están habilitados para este vendor');
            $this->info('   Habilitando AI Agents para prueba...');
            VendorSettings::updateOrCreate(
                ['vendors__id' => $vendorId, 'name' => 'enable_ai_agents'],
                ['value' => '1', 'data_type' => 2]
            );
            $this->info('   ✅ AI Agents habilitados');
        } else {
            $this->info('   ✅ AI Agents habilitados');
        }

        $this->newLine();

        // 2. Verificar si existe un agente activo
        $this->info('2️⃣  Verificando Agente activo...');
        $agent = AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', true)
            ->where('status', 1)
            ->first();

        if (!$agent) {
            $this->warn('   ⚠️  No hay un Agente activo');
            $this->info('   Creando Agente de prueba desde template...');

            $aiAgentService = app(AiAgentService::class);
            $result = $aiAgentService->createAgentFromTemplate(
                $vendorId,
                'farmacia-smart',
                ['name' => 'Agente de Prueba']
            );

            if ($result['success']) {
                $agent = $result['agent'];
                $this->info('   ✅ Agente creado: ' . $agent->name);
                $this->info('   🏥 Industry: ' . $agent->industry_type_label);
            } else {
                $this->error('   ❌ Error al crear agente: ' . ($result['error'] ?? 'Unknown'));
                return 1;
            }
        } else {
            $this->info('   ✅ Agente activo: ' . $agent->name);
            $this->info('   🏥 Industry: ' . $agent->industry_type_label);
        }

        $this->newLine();

        // 3. Configurar API externa de prueba (opcional)
        $this->info('3️⃣  Configuración API externa...');
        $hasApi = !empty($agent->external_api_url);

        if ($hasApi) {
            $this->info('   ✅ API configurada: ' . $agent->external_api_url);

            // Probar conexión
            $agentEngineService = app(AgentEngineService::class);
            $testResult = $agentEngineService->testBusinessApiConnection($vendorId);

            if ($testResult['success']) {
                $this->info('   ✅ Conexión exitosa (HTTP ' . $testResult['status_code'] . ')');
                $this->info('   ⏱️  Response time: ' . $testResult['response_time_ms'] . 'ms');
            } else {
                $this->warn('   ⚠️  Error de conexión: ' . ($testResult['error'] ?? 'Unknown'));
            }
        } else {
            $this->warn('   ⚠️  No hay API externa configurada');
            $this->info('   💡 El AgentEngine funcionará sin Function Calling');
        }

        $this->newLine();

        // 4. Procesar mensaje de prueba
        $this->info('4️⃣  Procesando mensaje de prueba...');
        $this->info('   💬 Mensaje: "' . $message . '"');
        $this->newLine();

        $agentEngineService = app(AgentEngineService::class);
        $result = $agentEngineService->processMessage(
            vendorId: $vendorId,
            userMessage: $message,
            contactId: null,
            sessionId: null
        );

        $this->newLine();
        $this->info('====================================');
        $this->info('  RESULTADO');
        $this->info('====================================');

        if ($result['success']) {
            $this->info('✅ Éxito');
            $this->newLine();
            $this->info('📝 Respuesta del Agente:');
            $this->newLine();
            $this->line('  ' . $result['response']);
            $this->newLine();
            $this->info('📊 Métricas:');
            $this->info('   Modelo: ' . ($result['model_used'] ?? 'N/A'));
            $this->info('   Tokens: ' . ($result['tokens_used'] ?? 'N/A'));
            $this->info('   Tiempo: ' . ($result['completion_time_ms'] ?? 'N/A') . 'ms');
            $this->info('   Session ID: ' . $result['session_id'] ?? 'N/A');
        } else {
            $this->error('❌ Error: ' . ($result['error'] ?? 'Unknown'));

            if ($result['use_legacy_bot'] ?? false) {
                $this->warn('💡 Se recomienda usar el bot legacy como fallback');
            }
        }

        $this->newLine();
        $this->info('====================================');

        return 0;
    }
}
