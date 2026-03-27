<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiAgentTool extends Model
{
    use SoftDeletes;

    protected $table = 'ai_agent_tools';

    protected $fillable = [
        'ai_agents__id',
        'uid',
        'name',
        'display_name',
        'description',
        'user_description',
        'tool_type',
        'operation_type',
        'external_api_url',
        'external_api_method',
        'external_api_headers',
        'external_api_body_template',
        'external_api_mapping',
        'external_api_config',
        'parameters_schema',
        'cache_ttl',
        'cache_key_prefix',
        'custom_fields',
        'is_active',
        'status',
        // Nuevos campos para plantillas
        'tool_template_id',
        'is_custom',
        'third_party_credentials',
        'third_party_integration_id',
        // 🔮 Campos de enriquecimiento con IA
        'llm_description',
        'llm_name',
        'llm_when_to_use',
        'llm_usage_example',
        'llm_parameters_context',
        'enrichment_confidence',
        'enrichment_suggestions',
        'enrichment_version',
        'enriched_at',
        'enrichment_enabled',
    ];

    protected $casts = [
        'ai_agents__id' => 'integer',
        'is_active' => 'boolean',
        'status' => 'integer',
        'external_api_headers' => 'array',
        'external_api_mapping' => 'array',
        'external_api_config' => 'array',
        'parameters_schema' => 'array',
        'custom_fields' => 'array',
        'cache_ttl' => 'integer',
        // Nuevos casts
        'tool_template_id' => 'integer',
        'is_custom' => 'boolean',
        'third_party_credentials' => 'array',
        'third_party_integration_id' => 'integer',
        // 🔮 Casts para campos de enriquecimiento con IA
        'llm_parameters_context' => 'array',
        'enrichment_suggestions' => 'array',
        'enrichment_confidence' => 'decimal:2',
        'enrichment_version' => 'integer',
        'enrichment_enabled' => 'boolean',
        'enriched_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $appends = [
        'tool_type_label',
        'operation_type_label',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AiAgentToolLog::class, 'ai_agent_tools__id');
    }

    /**
     * Get the template used by this tool.
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(AiAgentToolTemplate::class, 'tool_template_id');
    }

    /**
     * Get the third party integration used by this tool.
     */
    public function thirdPartyIntegration(): BelongsTo
    {
        return $this->belongsTo(VendorThirdPartyIntegration::class, 'third_party_integration_id');
    }

    public function getToolTypeLabelAttribute(): string
    {
        return match ($this->tool_type) {
            'external_api' => 'API Externa',
            'google_sheets' => 'Google Sheets',
            'excel_local' => 'Excel Local',
            'database_query' => 'Consulta BD',
            'internal_function' => 'Función Interna',
            'composite' => 'Compuesta',
            default => 'Desconocido',
        };
    }

    public function getOperationTypeLabelAttribute(): string
    {
        return match ($this->operation_type) {
            'read' => 'Solo Lectura',
            'write' => 'Solo Escritura',
            'both' => 'Lectura y Escritura',
            default => 'Desconocido',
        };
    }

    /**
     * Check if this tool can read data
     */
    public function canRead(): bool
    {
        return in_array($this->operation_type, ['read', 'both']);
    }

    /**
     * Check if this tool can write data
     */
    public function canWrite(): bool
    {
        return in_array($this->operation_type, ['write', 'both']);
    }

    /**
     * Check if the given data source is compatible with this tool's operation type
     */
    public function isDataSourceCompatible(string $dataSource): bool
    {
        // Excel Local is only compatible with read operations
        if ($dataSource === 'excel_local' && !$this->canRead()) {
            return false;
        }

        // Excel Local is NOT compatible with write operations
        if ($dataSource === 'excel_local' && $this->canWrite()) {
            return false;
        }

        return true;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('status', 1);
    }

    public function scopeForAgent($query, $agentId)
    {
        return $query->where('ai_agents__id', $agentId);
    }

    public function scopeOfType($query, $toolType)
    {
        return $query->where('tool_type', $toolType);
    }

    public function scopeCustom($query)
    {
        return $query->where('tool_type', 'composite');
    }

    public function scopeSystem($query)
    {
        return $query->whereIn('tool_type', ['external_api', 'google_sheets', 'excel_local', 'database_query', 'internal_function']);
    }

    /**
     * Check if this is a custom tool (created by user)
     */
    public function isCustom(): bool
    {
        return $this->tool_type === 'composite';
    }

    /**
     * Get custom field value by key
     */
    public function getCustomField(string $key, $default = null)
    {
        return $this->custom_fields[$key] ?? $default;
    }

    /**
     * Set custom field value
     */
    public function setCustomField(string $key, $value): void
    {
        $customFields = $this->custom_fields ?? [];
        $customFields[$key] = $value;
        $this->custom_fields = $customFields;
    }

    public function getCompiledParametersSchema(): array
    {
        return $this->parameters_schema ?? [
            'type' => 'object',
            'properties' => (object) [],
            'required' => [],
        ];
    }

    /**
     * Check if this tool has a template.
     */
    public function hasTemplate(): bool
    {
        return !empty($this->tool_template_id);
    }

    /**
     * Check if this tool uses a third party integration.
     */
    public function hasThirdPartyIntegration(): bool
    {
        return !empty($this->third_party_integration_id);
    }

    /**
     * Get the template or null if not set.
     */
    public function getTemplate(): ?AiAgentToolTemplate
    {
        return $this->template;
    }

    /**
     * Get the third party integration or null if not set.
     */
    public function getThirdPartyIntegration(): ?VendorThirdPartyIntegration
    {
        return $this->thirdPartyIntegration;
    }

    /**
     * Scope to filter by template.
     */
    public function scopeWithTemplate($query)
    {
        return $query->whereNotNull('tool_template_id');
    }

    /**
     * Scope to filter without template.
     */
    public function scopeWithoutTemplate($query)
    {
        return $query->whereNull('tool_template_id');
    }

    /**
     * Scope to filter by custom tools.
     */
    public function scopeIsCustom($query)
    {
        return $query->where('is_custom', true);
    }

    /**
     * Scope to filter by system tools.
     */
    public function scopeIsSystem($query)
    {
        return $query->where('is_custom', false);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uid)) {
                $model->uid = \YesSecurity::generateUid();
            }
        });
    }
}
