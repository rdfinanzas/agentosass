<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiAgentTool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AgentImportService
{
    protected AgentJsonStorageService $storageService;

    public function __construct(AgentJsonStorageService $storageService)
    {
        $this->storageService = $storageService;
    }

    public function validateAgentJson(string $json): array
    {
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'valid' => false,
                'error' => 'JSON inválido: ' . json_last_error_msg(),
            ];
        }

        $validation = $this->storageService->validateAgentJson($data);

        if (!$validation['valid']) {
            return [
                'valid' => false,
                'error' => implode(', ', $validation['errors']),
            ];
        }

        $preview = $this->generatePreview($data);

        return [
            'valid' => true,
            'warnings' => $validation['warnings'],
            'preview' => $preview,
        ];
    }

    public function validateDataSource(array $source): array
    {
        $validTypes = ['external_api', 'google_sheets', 'internal_db'];

        if (!in_array($source['type'], $validTypes)) {
            return [
                'valid' => false,
                'error' => "Tipo de fuente de datos inválido: {$source['type']}",
            ];
        }

        return [
            'valid' => true,
        ];
    }

    public function generatePreview(array $data): array
    {
        $preview = [
            'name' => $data['meta']['name'] ?? 'Sin nombre',
            'description' => $data['meta']['description'] ?? '',
            'category' => $data['meta']['category'] ?? 'custom',
            'version' => $data['meta']['version'] ?? '1.0.0',
            'schema_version' => $data['meta']['schema_version'] ?? '2.0',
            'tools' => [],
            'channels' => [],
        ];

        if (isset($data['tools'])) {
            foreach ($data['tools'] as $tool) {
                $preview['tools'][] = [
                    'id' => $tool['id'] ?? '',
                    'name' => $tool['name'] ?? '',
                    'description' => $tool['description'] ?? '',
                    'icon' => $tool['icon'] ?? '🔧',
                    'category' => $tool['category'] ?? 'general',
                    'optional' => $tool['optional'] ?? true,
                    'data_sources_count' => isset($tool['data_sources']) ? count($tool['data_sources']) : 0,
                ];
            }
        }

        if (isset($data['supported_channels'])) {
            foreach ($data['supported_channels'] as $channel) {
                if ($channel['enabled'] ?? true) {
                    $preview['channels'][] = $channel['channel_type'];
                }
            }
        }

        return $preview;
    }

    public function collectWarnings(array $data): array
    {
        $warnings = [];

        if (!isset($data['supported_channels']) || empty($data['supported_channels'])) {
            $warnings[] = 'No hay canales configurados';
        }

        if (isset($data['tools'])) {
            foreach ($data['tools'] as $tool) {
                if (!isset($tool['data_sources']) || empty($tool['data_sources'])) {
                    $warnings[] = "La herramienta '{$tool['name']}' no tiene fuentes de datos configuradas";
                } else {
                    foreach ($tool['data_sources'] as $source) {
                        $config = $source['config'] ?? [];
                        if (isset($config['credentials']) && $config['credentials'] === '{{USER_PROVIDED}}') {
                            $warnings[] = "La herramienta '{$tool['name']}' requiere credenciales de usuario";
                        }
                    }
                }
            }
        }

        return $warnings;
    }

    public function importAgent(array $data, int $vendorId, array $dataSourceConfigs = []): array
    {
        DB::beginTransaction();

        try {
            $meta = $data['meta'] ?? [];
            $agentConfig = $data['agent_config'] ?? [];
            $tools = $data['tools'] ?? [];

            $agent = AiAgent::create([
                'vendors__id' => $vendorId,
                'uid' => $meta['agent_uid'] ?? \YesSecurity::generateUid(),
                'name' => $meta['name'] ?? 'Agente Importado',
                'industry_type' => $meta['category'] ?? 'custom',
                'system_prompt' => $agentConfig['personality']['default_system_prompt'] ?? $agentConfig['personality']['system_prompt'] ?? '',
                'external_api_url' => null,
                'external_api_token' => null,
                'model' => $agentConfig['ai_model']['model'] ?? 'deepseek-chat',
                'provider' => $agentConfig['ai_model']['provider'] ?? 'deepseek',
                'temperature' => (int) (($agentConfig['ai_model']['temperature'] ?? 0.7) * 10),
                'max_tokens_per_request' => $agentConfig['ai_model']['max_tokens'] ?? 4000,
                'requests_per_minute' => 60,
                'is_active' => false,
                'status' => 1,
                'is_template' => false,
                'enabled_tools' => [],
                'model_config' => $agentConfig['ai_model'] ?? [],
            ]);

            foreach ($tools as $toolData) {
                $this->importTool($agent, $toolData, $dataSourceConfigs);
            }

            $this->storageService->saveAgentJson(
                (string) $vendorId,
                $agent->uid,
                $data
            );

            $agent->json_schema_version = $meta['schema_version'] ?? '2.0';
            $agent->origin_type = 'imported';
            $agent->origin_metadata = [
                'imported_at' => now()->toISOString(),
                'original_agent_uid' => $meta['agent_uid'] ?? null,
            ];
            $agent->save();

            DB::commit();

            Log::info('AI Agent imported successfully', [
                'agent_id' => $agent->id,
                'vendor_id' => $vendorId,
                'name' => $agent->name,
                'tools_count' => count($tools),
            ]);

            return [
                'success' => true,
                'agent_id' => $agent->id,
                'agent_uid' => $agent->uid,
                'name' => $agent->name,
            ];

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error importing AI agent', [
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    protected function importTool(AiAgent $agent, array $toolData, array $dataSourceConfigs = []): AiAgentTool
    {
        $tool = AiAgentTool::create([
            'ai_agents__id' => $agent->id,
            'uid' => $toolData['id'] ?? \YesSecurity::generateUid(),
            'name' => $toolData['id'] ?? '',
            'display_name' => $toolData['name'] ?? '',
            'description' => $toolData['description'] ?? '',
            'tool_type' => 'external_api',
            'external_api_url' => null,
            'external_api_method' => 'GET',
            'external_api_headers' => [],
            'external_api_body_template' => null,
            'external_api_mapping' => [],
            'parameters_schema' => $toolData['parameters_schema'] ?? [],
            'cache_ttl' => 300,
            'cache_key_prefix' => $toolData['id'] ?? '',
            'is_active' => true,
            'status' => 1,
        ]);

        if (isset($toolData['data_sources'])) {
            foreach ($toolData['data_sources'] as $source) {
                $sourceId = $source['id'] ?? $toolData['id'] ?? '';

                if (isset($dataSourceConfigs[$sourceId])) {
                    $config = $dataSourceConfigs[$sourceId];

                    if ($source['type'] === 'external_api') {
                        $tool->update([
                            'external_api_url' => $config['api_url'] ?? null,
                            'external_api_method' => $source['config']['method'] ?? 'GET',
                            'external_api_headers' => [
                                'Authorization' => 'Bearer ' . ($config['api_token'] ?? ''),
                            ],
                        ]);
                    }
                }
            }
        }

        return $tool;
    }
}
