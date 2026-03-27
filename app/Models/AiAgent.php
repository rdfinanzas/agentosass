<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiAgent extends Model
{
    use SoftDeletes;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ai_agents';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vendors__id',
        'uid',
        'name',
        'industry_type',
        'role_type',
        'system_prompt',
        'custom_instructions_raw',
        'custom_instructions_optimized',
        // Configuración del negocio
        'business_description',
        'business_hours',
        'business_location',
        'payment_methods',
        'fallback_config',
        'prompt_layers_config',
        'optimized_system_prompt',
        'prompt_optimization_metadata',
        'optimization_version',
        'optimization_metadata',
        'external_api_url',
        'external_api_token',
        'model',
        'provider',
        'model_config',
        'is_active',
        'is_template',
        'status',
        'enabled_tools',
        'max_tokens_per_request',
        'temperature',
        'requests_per_minute',
        'tool_apis',
        'tool_descriptions',
        // 🔮 FASE 2: Campos de base de conocimiento con IA
        'knowledge_base_raw',
        'knowledge_base_structured',
        'knowledge_base_summary',
        'knowledge_quality_score',
        'knowledge_chunks_count',
        'knowledge_categories',
        'knowledge_warnings',
        'knowledge_suggestions',
        'knowledge_version',
        'knowledge_processed_at',
        'knowledge_enabled',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'vendors__id' => 'integer',
        'is_active' => 'boolean',
        'is_template' => 'boolean',
        'status' => 'integer',
        'model_config' => 'array',
        'enabled_tools' => 'array',
        'tool_apis' => 'array',
        'tool_descriptions' => 'array',
        'max_tokens_per_request' => 'integer',
        'temperature' => 'integer',
        'requests_per_minute' => 'integer',
        // 🎯 Campos de agentes especializados (role type)
        'role_type' => 'string',
        'fallback_config' => 'array',
        'prompt_layers_config' => 'array',
        'optimization_version' => 'integer',
        'optimization_metadata' => 'array',
        'prompt_optimization_metadata' => 'array',
        // 🔮 FASE 2: Casts para base de conocimiento con IA
        'knowledge_base_structured' => 'array',
        'knowledge_categories' => 'array',
        'knowledge_warnings' => 'array',
        'knowledge_suggestions' => 'array',
        'knowledge_quality_score' => 'decimal:2',
        'knowledge_chunks_count' => 'integer',
        'knowledge_version' => 'integer',
        'knowledge_enabled' => 'boolean',
        'knowledge_processed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'industry_type_label',
    ];

    /**
     * Get the vendor that owns the agent.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Get the tools for the agent.
     */
    public function tools(): HasMany
    {
        return $this->hasMany(AiAgentTool::class, 'ai_agents__id');
    }

    /**
     * Get the conversations for the agent.
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(AiAgentConversation::class, 'ai_agents__id');
    }

    /**
     * Get tool logs for agent.
     */
    public function toolLogs(): HasMany
    {
        return $this->hasMany(AiAgentToolLog::class, 'ai_agents__id');
    }

    /**
     * Get channels for agent.
     */
    public function channels()
    {
        return $this->hasMany(AiAgentChannel::class, 'ai_agents__id');
    }

    /**
     * Get active channels for agent.
     */
    public function getActiveChannelsAttribute()
    {
        return $this->channels()->where('is_active', true)->get();
    }

    /**
     * Get label for industry type.
     */
    public function getIndustryTypeLabelAttribute(): string
    {
        return match ($this->industry_type) {
            'pharmacy' => 'Farmacia',
            'clinic' => 'Clínica/Sanatorio',
            'retail' => 'Tienda/Retail',
            'kiosco' => 'Kiosco/Almacén',
            'distribuidora' => 'Distribuidora/Mayorista',
            'restaurant' => 'Restaurante/Bar',
            'cafe' => 'Cafetería',
            'hotel' => 'Hotel/Alojamiento',
            'gym' => 'Gimnasio/Fitness',
            'beauty' => 'Belleza/Estética',
            'automotive' => 'Taller Mecánico/Automotriz',
            'services' => 'Servicios Profesionales',
            'logistics' => 'Logística/Transporte',
            'education' => 'Educación/Cursos',
            'realestate' => 'Inmobiliaria',
            'technology' => 'Tecnología/Software',
            'custom' => 'Otro/Personalizado',
            default => 'General',
        };
    }

    /**
     * Scope to only include active agents.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('status', 1);
    }

    /**
     * Scope to only include templates.
     */
    public function scopeTemplates($query)
    {
        return $query->where('is_template', true);
    }

    /**
     * Scope to only include agents for a specific vendor.
     */
    public function scopeForVendor($query, $vendorId)
    {
        return $query->where('vendors__id', $vendorId);
    }

    /**
     * Scope to filter by industry type.
     */
    public function scopeOfIndustry($query, $industryType)
    {
        return $query->where('industry_type', $industryType);
    }

    /**
     * Get the active agent for a vendor.
     */
    public static function getActiveForVendor(int $vendorId): ?self
    {
        return static::forVendor($vendorId)->active()->first();
    }

    /**
     * Check if the agent has a specific tool enabled.
     */
    public function hasTool(string $toolName): bool
    {
        return in_array($toolName, $this->enabled_tools ?? []);
    }

    /**
     * Get the model configuration with defaults.
     */
    public function getModelConfigAttribute(): array
    {
        $config = $this->attributes['model_config'] ?? [];

        // If it's a string, try to decode it as JSON
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            $config = is_array($decoded) ? $decoded : [];
        }

        // Ensure config is always an array
        if (!is_array($config)) {
            $config = [];
        }

        return array_merge([
            'temperature' => $this->temperature / 10, // Convert 0-10 to 0.0-1.0
            'max_tokens' => $this->max_tokens_per_request,
        ], $config);
    }

    /**
     * Get system prompt with variables replaced.
     */
    public function getCompiledSystemPrompt(array $variables = []): string
    {
        $prompt = $this->system_prompt ?? '';

        foreach ($variables as $key => $value) {
            $prompt = str_replace('{' . $key . '}', $value, $prompt);
        }

        return $prompt;
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Generate UID automatically
        static::creating(function ($model) {
            if (empty($model->uid)) {
                $model->uid = \YesSecurity::generateUid();
            }
        });
    }

    // ============================================================
    // 🎯 AGENTES ESPECIALIZADOS - MÉTODOS NUEVOS
    // ============================================================

    /**
     * Check if the agent requires optimization.
     * Returns true if there are raw instructions but no optimized version.
     */
    public function requiresOptimization(): bool
    {
        return !empty($this->custom_instructions_raw)
            && empty($this->custom_instructions_optimized);
    }

    /**
     * Get active prompt layers from config.
     * Returns an array of layer indices (0-5) that should be used.
     */
    public function getActivePromptLayers(): array
    {
        $config = $this->prompt_layers_config ?? [];
        return $config['layers'] ?? [0, 1, 2, 3, 4, 5];
    }

    /**
     * Get fallback tools from config.
     * Returns an array of enabled fallback tool names.
     */
    public function getFallbackTools(): array
    {
        $config = $this->fallback_config ?? [];
        $enabled = [];

        if ($config['appointments'] ?? false) {
            $enabled[] = 'appointments';
        }
        if ($config['products'] ?? false) {
            $enabled[] = 'products';
        }
        if ($config['orders'] ?? false) {
            $enabled[] = 'orders';
        }
        if ($config['customers'] ?? false) {
            $enabled[] = 'customers';
        }

        return $enabled;
    }

    /**
     * Check if agent has a specific fallback tool enabled.
     */
    public function hasFallbackTool(string $toolName): bool
    {
        return in_array($toolName, $this->getFallbackTools());
    }

    /**
     * Get relationship to appointments (for fallback schedule tool).
     */
    public function appointments()
    {
        return $this->hasMany(\App\Models\Appointment::class, 'ai_agents__id');
    }

    /**
     * Get a description of the agent's role personality from database.
     */
    public function getRolePersonalityDescription(): string
    {
        $roles = \App\Models\SystemAiConfiguration::getAvailableRoles();

        if (isset($roles[$this->role_type])) {
            return $roles[$this->role_type]['description']
                ?? 'Versátil y profesional. Comportamiento equilibrado adaptándose a la necesidad.';
        }

        // Fallback a valores por defecto si no hay datos en BD
        return match ($this->role_type) {
            'sales' => 'Persuasivo, amable y orientado al cierre. Maximiza conversiones y ticket promedio.',
            'accountant' => 'Metódico, preciso y formal. Verifica cada dato dos veces, no asume nada.',
            'support' => 'Empático, resolutivo y paciente. Prioriza la satisfacción del cliente.',
            'purchasing' => 'Analítico, negociador y estratégico. Optimiza costos y busca mejores proveedores.',
            'logistics' => 'Organizado y detallista. Coordinación eficiente de entregas y seguimiento.',
            'general' => 'Versátil y profesional. Comportamiento equilibrado adaptándose a la necesidad.',
            default => 'Profesional y servicial.',
        };
    }

    /**
     * Get detailed description (with HTML) for the agent's role from database.
     * Used in UI to show rich descriptions.
     */
    public function getRoleDetailedDescription(): string
    {
        $roles = \App\Models\SystemAiConfiguration::getAvailableRoles();

        if (isset($roles[$this->role_type])) {
            $role = $roles[$this->role_type];
            $icon = $role['icon'] ?? '🤖';
            $name = $role['name'] ?? 'General';
            $desc = $role['detailed_description'] ?? $role['description'] ?? '';

            if ($desc) {
                return "<strong>{$icon} {$name}</strong><br>{$desc}";
            }
        }

        // Fallback a valores por defecto
        return match ($this->role_type) {
            'sales' => '<strong>💰 Persuasivo y orientado al cierre</strong><br>Tu agente de ventas está diseñado para maximizar conversiones y aumentar el ticket promedio. Es amable pero persistente, sabe cuándo hacer upselling y cross-selling de forma natural.',
            'support' => '<strong>🎧 Empático y resolutivo</strong><br>Tu agente de soporte prioriza la satisfacción del cliente. Es paciente, escucha activamente los problemas y busca soluciones rápidas y efectivas.',
            'accountant' => '<strong>📊 Metódico y preciso</strong><br>Tu agente de contabilidad es extremadamente cuidadoso con los datos. Verifica cada información dos veces, es formal y no asume nada que no esté explícito.',
            'purchasing' => '<strong>🛒 Analítico y negociador</strong><br>Tu agente de compras optimiza costos y busca los mejores proveedores. Es estratégico, compara opciones y negocia condiciones favorables.',
            'logistics' => '<strong>📦 Organizado y tracking-focused</strong><br>Tu agente de logística coordina entregas eficientemente. Es detallista con direcciones, horarios y estados de envío.',
            'general' => '<strong>🤖 Versátil y profesional</strong><br>Un asistente equilibrado que puede manejar múltiples tipos de consultas. Es profesional, amable y se adapta según la necesidad del momento.',
            default => '<strong>🤖 Versátil y profesional</strong><br>Un asistente equilibrado que puede manejar múltiples tipos de consultas.',
        };
    }

    /**
     * Get all available roles from database.
     * Returns array of roles with their configuration.
     */
    public static function getAvailableRoles(): array
    {
        return \App\Models\SystemAiConfiguration::getAvailableRoles();
    }

    /**
     * Get role label from database.
     */
    public function getRoleTypeLabelAttribute(): string
    {
        $roles = self::getAvailableRoles();

        if (isset($roles[$this->role_type])) {
            return $roles[$this->role_type]['name'] ?? 'Desconocido';
        }

        return match ($this->role_type) {
            'sales' => 'Ventas',
            'accountant' => 'Contabilidad',
            'support' => 'Soporte',
            'purchasing' => 'Compras',
            'logistics' => 'Logística',
            'general' => 'General',
            default => 'Desconocido',
        };
    }

    /**
     * Get the effective system prompt for this agent.
     * If custom_instructions_optimized exists, use it. Otherwise fall back to system_prompt.
     */
    public function getEffectiveSystemPrompt(): string
    {
        return $this->custom_instructions_optimized
            ?? $this->system_prompt
            ?? '';
    }

    /**
     * Check if this agent is a specialized agent (not general).
     */
    public function isSpecialized(): bool
    {
        return !empty($this->role_type) && $this->role_type !== 'general';
    }

    /**
     * Increment the optimization version.
     */
    public function incrementOptimizationVersion(): void
    {
        $this->increment('optimization_version');
    }
}
