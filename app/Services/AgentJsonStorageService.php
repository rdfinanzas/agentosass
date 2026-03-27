<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class AgentJsonStorageService
{
    protected string $storagePath = 'app/agents';

    public function __construct()
    {
        Storage::disk('local')->makeDirectory($this->storagePath);
    }

    public function saveAgentJson(string $vendorId, string $agentUid, array $data): string
    {
        $vendorPath = $this->storagePath . '/' . $vendorId;
        Storage::disk('local')->makeDirectory($vendorPath);

        $filePath = $vendorPath . '/' . $agentUid . '.json';
        $jsonContent = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        Storage::disk('local')->put($filePath, $jsonContent);

        return $filePath;
    }

    public function readAgentJson(string $vendorId, string $agentUid): ?array
    {
        $filePath = $this->storagePath . '/' . $vendorId . '/' . $agentUid . '.json';

        if (!Storage::disk('local')->exists($filePath)) {
            return null;
        }

        $content = Storage::disk('local')->get($filePath);
        return json_decode($content, true);
    }

    public function updateAgentJson(string $vendorId, string $agentUid, array $data): bool
    {
        return $this->saveAgentJson($vendorId, $agentUid, $data) !== '';
    }

    public function createVersion(string $vendorId, string $agentUid, array $data, string $version): string
    {
        $versionsPath = $this->storagePath . '/' . $vendorId . '/versions';
        Storage::disk('local')->makeDirectory($versionsPath);

        $filePath = $versionsPath . '/' . $agentUid . '_v' . $version . '.json';
        $jsonContent = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        Storage::disk('local')->put($filePath, $jsonContent);

        return $filePath;
    }

    public function getVersion(string $vendorId, string $agentUid, string $version): ?array
    {
        $filePath = $this->storagePath . '/' . $vendorId . '/versions/' . $agentUid . '_v' . $version . '.json';

        if (!Storage::disk('local')->exists($filePath)) {
            return null;
        }

        $content = Storage::disk('local')->get($filePath);
        return json_decode($content, true);
    }

    public function listVersions(string $vendorId, string $agentUid): array
    {
        $versionsPath = $this->storagePath . '/' . $vendorId . '/versions';

        if (!Storage::disk('local')->exists($versionsPath)) {
            return [];
        }

        $files = Storage::disk('local')->files($versionsPath);
        $versions = [];

        foreach ($files as $file) {
            if (str_starts_with(basename($file), $agentUid . '_v')) {
                preg_match('/_v(.+)\.json$/', basename($file), $matches);
                if (isset($matches[1])) {
                    $versions[] = [
                        'version' => $matches[1],
                        'file' => $file,
                        'created_at' => Storage::disk('local')->lastModified($file),
                    ];
                }
            }
        }

        return $versions;
    }

    public function exportForDownload(array $data): string
    {
        $cleanData = $this->prepareExportData($data);
        return json_encode($cleanData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function prepareExportData(array $data): array
    {
        $cleanData = $data;

        unset($cleanData['database_id'], $cleanData['internal_metadata']);

        if (isset($cleanData['tools'])) {
            foreach ($cleanData['tools'] as &$tool) {
                if (isset($tool['data_sources'])) {
                    foreach ($tool['data_sources'] as &$source) {
                        if (isset($source['config']['credentials'])) {
                            $source['config']['credentials'] = '{{USER_PROVIDED}}';
                        }
                        if (isset($source['config']['api_token'])) {
                            $source['config']['api_token'] = '{{USER_PROVIDED}}';
                        }
                        if (isset($source['config']['private_key'])) {
                            $source['config']['private_key'] = '{{USER_PROVIDED}}';
                        }
                    }
                }
            }
        }

        return $cleanData;
    }

    public function validateAgentJson(array $data): array
    {
        $errors = [];
        $warnings = [];

        if (!isset($data['meta'])) {
            $errors[] = 'Missing required field: meta';
        } else {
            if (!isset($data['meta']['schema_version'])) {
                $errors[] = 'Missing schema_version in meta';
            } elseif (version_compare($data['meta']['schema_version'], '2.0', '<')) {
                $errors[] = 'Schema version must be >= 2.0';
            }

            if (!isset($data['meta']['name'])) {
                $errors[] = 'Missing name in meta';
            }
        }

        if (!isset($data['agent_config'])) {
            $errors[] = 'Missing required field: agent_config';
        }

        if (!isset($data['tools'])) {
            $warnings[] = 'No tools defined';
        } else {
            foreach ($data['tools'] as $index => $tool) {
                if (!isset($tool['id'])) {
                    $errors[] = "Tool at index {$index} missing 'id'";
                }
                if (!isset($tool['name'])) {
                    $errors[] = "Tool at index {$index} missing 'name'";
                }
                if (!isset($tool['data_sources']) || empty($tool['data_sources'])) {
                    $warnings[] = "Tool '{$tool['name']}' has no data sources";
                }
            }
        }

        if (!empty($errors)) {
            return [
                'valid' => false,
                'errors' => $errors,
                'warnings' => $warnings,
            ];
        }

        return [
            'valid' => true,
            'warnings' => $warnings,
        ];
    }

    public function deleteAgentJson(string $vendorId, string $agentUid): bool
    {
        $filePath = $this->storagePath . '/' . $vendorId . '/' . $agentUid . '.json';

        if (Storage::disk('local')->exists($filePath)) {
            return Storage::disk('local')->delete($filePath);
        }

        return true;
    }
}
