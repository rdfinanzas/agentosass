<?php

namespace App\Console\Commands;

use App\Models\AiPromptFailure;
use Illuminate\Console\Command;

/**
 * Comando para listar las fallas registradas en el sistema de prompts
 *
 * Uso:
 *   php artisan ai-prompts:failures              # Lista todas las fallas no resueltas
 *   php artisan ai-prompts:failures --all       # Lista todas las fallas (incluyendo resueltas)
 *   php artisan ai-prompts:failures --resolve   # Marcar todas como resueltas
 */
class ListPromptFailuresCommand extends Command
{
    protected $signature = 'ai-prompts:failures
        {--all : Incluir fallas ya resueltas}
        {--resolve : Marcar todas las fallas como resueltas}
        {--limit=50 : Máximo de registros a mostrar}';

    protected $description = 'Lista las fallas registradas en el sistema de prompts';

    public function handle(): int
    {
        $query = AiPromptFailure::query();

        if (!$this->option('all')) {
            $query->unresolved();
        }

        $failures = $query->orderBy('created_at', 'desc')
            ->limit($this->option('limit'))
            ->get();

        if ($failures->isEmpty()) {
            $this->info('✅ No hay fallas registradas');
            return self::SUCCESS;
        }

        // Si se solicitó marcar como resueltas
        if ($this->option('resolve')) {
            $count = $failures->where('resolved', false)->count();
            $failures->each->markAsResolved();
            $this->info("✅ {$count} fallas marcadas como resueltas");
            return self::SUCCESS;
        }

        // Mostrar tabla de fallas
        $this->newLine();
        $this->warn('⚠️  FALLAS REGISTRADAS EN EL SISTEMA DE PROMPTS');
        $this->newLine();

        $rows = [];
        foreach ($failures as $failure) {
            $rows[] = [
                $failure->id,
                $failure->prompt_type,
                $failure->industry_type ?? '-',
                $failure->failure_type_description,
                substr($failure->error_message ?? '-', 0, 40),
                $failure->created_at->diffForHumans(),
                $failure->resolved ? '✅' : '❌',
            ];
        }

        $this->table(
            ['ID', 'Tipo', 'Industria', 'Falla', 'Mensaje', 'Fecha', 'Resuelto'],
            $rows
        );

        $this->newLine();

        // Resumen
        $total = $failures->count();
        $unresolved = $failures->where('resolved', false)->count();
        $recent = $failures->where('created_at', '>=', now()->subHours(24))->count();

        $this->info("📊 Total: {$total} | No resueltas: {$unresolved} | Últimas 24h: {$recent}");

        // Comando para resolver
        if ($unresolved > 0) {
            $this->newLine();
            $this->warn('Para marcar todas como resueltas:');
            $this->line('   php artisan ai-prompts:failures --resolve');
        }

        return self::SUCCESS;
    }
}
