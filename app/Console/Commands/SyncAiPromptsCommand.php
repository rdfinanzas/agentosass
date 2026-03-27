<?php

namespace App\Console\Commands;

use App\Models\AiAgentPrompt;
use App\Services\ToolContextService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Comando para sincronizar los prompts de la base de datos con los valores hardcodeados
 *
 * Uso:
 *   php artisan ai-prompts:sync              # Actualiza todos los prompts
 *   php artisan ai-prompts:sync --force      # Fuerza actualización (incrementa versión)
 *   php artisan ai-prompts:sync --type=global # Actualiza solo un tipo específico
 *   php artisan ai-prompts:sync --dry-run    # Muestra qué se actualizaría sin hacer cambios
 */
class SyncAiPromptsCommand extends Command
{
    protected $signature = 'ai-prompts:sync
        {--type= : Tipo de prompt a sincronizar (global, industry, react, format)}
        {--force : Fuerza la actualización aunque el contenido sea igual}
        {--dry-run : Muestra qué se haría sin ejecutar cambios}';

    protected $description = 'Sincroniza los prompts de la BD con los valores hardcodeados actuales';

    public function handle(): int
    {
        $this->info('🔄 Sincronizando prompts de IA...');
        $this->newLine();

        $dryRun = $this->option('dry-run');
        $force = $this->option('force');
        $typeFilter = $this->option('type');

        if ($dryRun) {
            $this->warn('📋 MODO DRY-RUN: No se harán cambios reales');
            $this->newLine();
        }

        $updated = 0;
        $skipped = 0;
        $errors = 0;

        // Crear instancia del servicio para acceder a los métodos getDefault*
        $service = new ToolContextService();
        $serviceReflection = new \ReflectionClass($service);

        // 1. Sincronizar prompt GLOBAL
        if (!$typeFilter || $typeFilter === 'global') {
            $result = $this->syncPrompt(
                'global',
                null,
                $serviceReflection,
                'getDefaultGlobalPrompt',
                ['agentName' => 'Asistente Virtual'],
                $dryRun,
                $force
            );
            $updated += $result['updated'];
            $skipped += $result['skipped'];
            $errors += $result['errors'];
        }

        // 2. Sincronizar prompts por INDUSTRIA
        if (!$typeFilter || $typeFilter === 'industry') {
            $industries = ['retail', 'pharmacy', 'restaurant', 'clinic', 'services', 'logistics', 'custom'];
            foreach ($industries as $industry) {
                $result = $this->syncIndustryPrompt(
                    $industry,
                    $serviceReflection,
                    'getDefaultIndustryPrompt',
                    $dryRun,
                    $force
                );
                $updated += $result['updated'];
                $skipped += $result['skipped'];
                $errors += $result['errors'];
            }
        }

        // 3. Sincronizar prompt REACT
        if (!$typeFilter || $typeFilter === 'react') {
            $result = $this->syncPrompt(
                'react',
                null,
                $serviceReflection,
                'getDefaultReActPrompt',
                [],
                $dryRun,
                $force
            );
            $updated += $result['updated'];
            $skipped += $result['skipped'];
            $errors += $result['errors'];
        }

        // 4. Sincronizar prompt FORMAT
        if (!$typeFilter || $typeFilter === 'format') {
            $result = $this->syncPrompt(
                'format',
                null,
                $serviceReflection,
                'getDefaultResponseFormatInstructions',
                [],
                $dryRun,
                $force
            );
            $updated += $result['updated'];
            $skipped += $result['skipped'];
            $errors += $result['errors'];
        }

        // Resumen
        $this->newLine();
        $this->info('═══════════════════════════════════════');
        $this->info('📊 RESUMEN:');
        $this->info("   ✅ Actualizados: {$updated}");
        $this->info("   ⏭️  Omitidos: {$skipped}");
        $this->info("   ❌ Errores: {$errors}");
        $this->info('═══════════════════════════════════════');

        if (!$dryRun && $updated > 0) {
            $this->newLine();
            $this->warn('🗑️  Limpiando cache de prompts...');
            Cache::flush();
            $this->info('✅ Cache limpiado. Los cambios son inmediatos.');
        }

        return self::SUCCESS;
    }

    /**
     * Sincroniza un prompt específico
     */
    protected function syncPrompt(
        string $type,
        ?string $industryType,
        \ReflectionClass $service,
        string $method,
        array $methodArgs,
        bool $dryRun,
        bool $force
    ): array {
        $result = ['updated' => 0, 'skipped' => 0, 'errors' => 0];

        try {
            // Obtener el valor hardcodeado actual
            $method = $service->getMethod($method);
            $hardcodedContent = $method->invokeArgs($service->newInstance(), $methodArgs);

            if (empty($hardcodedContent)) {
                $this->warn("⚠️  El contenido hardcodeado para {$type}" . ($industryType ? ":{$industryType}" : "") . " está vacío");
                $result['skipped']++;
                return $result;
            }

            // Buscar el prompt en BD
            $prompt = AiAgentPrompt::where('type', $type)
                ->where('industry_type', $industryType)
                ->whereNull('vendors__id')
                ->first();

            if (!$prompt) {
                $this->warn("⚠️  No se encontró prompt {$type}" . ($industryType ? ":{$industryType}" : "") . " en BD. Ejecuta el seeder primero.");
                $result['skipped']++;
                return $result;
            }

            // Verificar si hay cambios
            if (!$force && $prompt->content === $hardcodedContent) {
                $this->line("   ✓ {$type}" . ($industryType ? ":{$industryType}" : "") . " - ya actualizado (v{$prompt->version})");
                $result['skipped']++;
                return $result;
            }

            // Mostrar diferencia
            $newLength = strlen($hardcodedContent);
            $oldLength = strlen($prompt->content);
            $diff = $newLength - $oldLength;

            $this->line("   🔄 {$type}" . ($industryType ? ":{$industryType}" : "") . " - {$oldLength} → {$newLength} chars (diff: {$diff})");

            if (!$dryRun) {
                // Actualizar
                $prompt->update([
                    'content' => $hardcodedContent,
                    'version' => $prompt->version + 1,
                ]);

                $this->line("   ✅ Actualizado a v{$prompt->version}");

                // Limpiar cache específico
                AiAgentPrompt::clearCache($type, $industryType, null);
            } else {
                $this->line("   📋 [DRY-RUN] Se actualizaría a v" . ($prompt->version + 1));
            }

            $result['updated']++;
        } catch (\Exception $e) {
            $this->error("   ❌ Error en {$type}" . ($industryType ? ":{$industryType}" : "") . ": {$e->getMessage()}");
            $result['errors']++;
        }

        return $result;
    }

    /**
     * Sincroniza un prompt de industria
     */
    protected function syncIndustryPrompt(
        string $industry,
        \ReflectionClass $service,
        string $method,
        bool $dryRun,
        bool $force
    ): array {
        return $this->syncPrompt(
            'industry',
            $industry,
            $service,
            $method,
            [$industry],
            $dryRun,
            $force
        );
    }
}
