<?php

namespace App\Console\Commands;

use App\Services\AiAgentService;
use Illuminate\Console\Command;

class TestPrismConnection extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'prism:test
                            {--streaming : Usar streaming en la prueba}
                            {--with-history : Probar con historial de mensajes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Probar la conexión con DeepSeek a través de Prism';

    /**
     * Execute the console command.
     */
    public function handle(AiAgentService $aiService): int
    {
        $this->info('====================================');
        $this->info('  PRISM + DEEPSEEK CONNECTION TEST  ');
        $this->info('====================================');
        $this->newLine();

        // 1. Verificar configuración del provider
        $this->info('1️⃣  Verificando configuración del provider...');

        $providerInfo = $aiService->getProviderInfo();
        $this->table(
            ['Configuración', 'Valor'],
            [
                ['Provider', $providerInfo['provider']],
                ['Modelo', $providerInfo['model']],
                ['URL', $providerInfo['config']['url'] ?? 'N/A'],
                ['API Key Configurada', $providerInfo['config']['has_api_key'] ? '✅ Sí' : '❌ No'],
            ]
        );

        if (!$aiService->isProviderConfigured()) {
            $this->error('❌ El provider no está configurado correctamente.');
            $this->warn('Por favor, configura DEEPSEEK_API_KEY en tu archivo .env');
            return self::FAILURE;
        }

        $this->info('✅ Configuración válida');
        $this->newLine();

        // 2. Test de conexión simple
        $this->info('2️⃣  Probando conexión simple (sin streaming)...');

        $result = $aiService->testConnection();

        if ($result['success']) {
            $this->info('✅ Conexión exitosa');
            $this->line('   Respuesta: ' . $result['response']);
        } else {
            $this->error('❌ Error de conexión: ' . $result['message']);
            return self::FAILURE;
        }
        $this->newLine();

        // 3. Test con system prompt
        $this->info('3️⃣  Probando con system prompt...');

        $result = $aiService->generateResponse(
            '¿Cuál es la capital de Francia? Responde en una sola palabra.',
            'Eres un asistente útil y conciso.',
            [],
            'test-vendor-1'
        );

        if ($result['success']) {
            $this->info('✅ Respuesta generada');
            $this->line('   Respuesta: ' . $result['response']);
        } else {
            $this->error('❌ Error: ' . $result['error']);
        }
        $this->newLine();

        // 4. Test con streaming (opcional)
        if ($this->option('streaming')) {
            $this->info('4️⃣  Probando con STREAMING...');

            $chunks = [];
            $result = $aiService->generateResponseWithStreaming(
                'Cuenta del 1 al 10',
                null,
                [],
                function ($chunk, $full) use (&$chunks) {
                    $chunks[] = $chunk;
                    $this->line("   Chunk: " . $chunk);
                },
                'test-vendor-1'
            );

            if ($result['success']) {
                $this->info('✅ Streaming completado');
                $this->line('   Chunks recibidos: ' . count($chunks));
                $this->line('   Respuesta completa: ' . $result['response']);
            } else {
                $this->error('❌ Error: ' . $result['error']);
            }
            $this->newLine();
        }

        // 5. Test con historial (opcional)
        if ($this->option('with-history')) {
            $this->info('5️⃣  Probando con historial de mensajes...');

            $messages = [
                ['role' => 'system', 'content' => 'Eres un asistente matemático.'],
                ['role' => 'user', 'content' => '¿Cuánto es 2 + 2?'],
                ['role' => 'assistant', 'content' => '2 + 2 es igual a 4.'],
                ['role' => 'user', 'content' => '¿Y 3 + 3?'],
            ];

            $result = $aiService->generateResponseWithHistory(
                $messages,
                [],
                $this->option('streaming'),
                null,
                'test-vendor-1'
            );

            if ($result['success']) {
                $this->info('✅ Respuesta con historial generada');
                $this->line('   Respuesta: ' . $result['response']);
            } else {
                $this->error('❌ Error: ' . $result['error']);
            }
            $this->newLine();
        }

        // 6. Demo de Function Calling
        $this->info('6️⃣  Demo de FUNCTION CALLING...');

        // Crear una herramienta de ejemplo
        $weatherTool = $aiService->createTool(
            'get_weather',
            'Obtiene el clima actual de una ciudad',
            function ($args) {
                // Simulación de respuesta
                $city = $args['city'] ?? 'Desconocida';
                return [
                    'city' => $city,
                    'temperature' => rand(15, 30),
                    'condition' => 'Parcialmente nublado',
                    'humidity' => rand(40, 80) . '%',
                ];
            },
            [
                'type' => 'object',
                'properties' => [
                    'city' => [
                        'type' => 'string',
                        'description' => 'Nombre de la ciudad',
                    ],
                ],
                'required' => ['city'],
            ]
        );

        $this->info('   Herramienta "get_weather" creada');
        $this->info('   ℹ️  Nota: El Function Calling requiere que la IA decida usar la herramienta');
        $this->newLine();

        // Resumen final
        $this->info('====================================');
        $this->info('✅ TODAS LAS PRUEBAS COMPLETADAS');
        $this->info('====================================');
        $this->newLine();
        $this->info('Comandos útiles:');
        $this->line('  php artisan prism:test                    # Prueba básica');
        $this->line('  php artisan prism:test --streaming        # Con streaming');
        $this->line('  php artisan prism:test --with-history     # Con historial');
        $this->newLine();

        return self::SUCCESS;
    }
}
