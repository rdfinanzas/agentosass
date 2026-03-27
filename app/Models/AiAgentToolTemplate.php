<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

/**
 * AiAgentToolTemplate Model
 *
 * Plantilla de herramienta para AI Agents.
 * Las plantillas pueden ser del sistema (vendors__id = null) o personalizadas por un vendor.
 *
 * @package App\Models
 */
class AiAgentToolTemplate extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ai_agent_tool_templates';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vendors__id',
        'uid',
        'slug',
        'name',
        'display_name',
        'icon',
        'template_type',
        'category',
        'tags',
        'description',
        'user_description_template',
        'suggested_descriptions',
        'data_source_type',
        'supported_data_sources',
        'default_data_source',
        'integration_provider',
        'external_api_url_template',
        'external_api_method',
        'external_api_headers_template',
        'external_api_body_template',
        'external_api_mapping',
        'parameters_schema',
        'parameters_ui_config',
        'operation_type',
        'cache_ttl',
        'cache_key_prefix',
        'is_active',
        'is_public',
        'usage_count',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'vendors__id' => 'integer',
        'tags' => 'array',
        'suggested_descriptions' => 'array',
        'supported_data_sources' => 'array',
        'external_api_headers_template' => 'array',
        'external_api_mapping' => 'array',
        'parameters_schema' => 'array',
        'parameters_ui_config' => 'array',
        'cache_ttl' => 'integer',
        'is_active' => 'boolean',
        'is_public' => 'boolean',
        'usage_count' => 'integer',
        'metadata' => 'array',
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
        'category_label',
        'data_source_type_label',
        'operation_type_label',
        'template_type_label',
    ];

    /**
     * Get the vendor that owns the template (if it's a custom template).
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    /**
     * Get the tools that use this template.
     */
    public function tools(): HasMany
    {
        return $this->hasMany(AiAgentTool::class, 'tool_template_id');
    }

    /**
     * Get label for category.
     */
    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'ecommerce' => 'E-commerce',
            'pharmacy' => 'Farmacia',
            'clinic' => 'Clínica/Sanatorio',
            'restaurant' => 'Restaurante',
            'logistics' => 'Logística',
            'services' => 'Servicios',
            'crm' => 'CRM',
            'payment' => 'Pagos',
            'custom' => 'Personalizado',
            default => 'Desconocido',
        };
    }

    /**
     * Get label for data source type.
     */
    public function getDataSourceTypeLabelAttribute(): string
    {
        return match ($this->data_source_type) {
            'external_api' => 'API Externa',
            'google_sheets' => 'Google Sheets',
            'excel_local' => 'Excel Local',
            'third_party_integration' => 'Integración con Terceros',
            default => 'Desconocido',
        };
    }

    /**
     * Get label for operation type.
     */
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
     * Get label for template type.
     */
    public function getTemplateTypeLabelAttribute(): string
    {
        return match ($this->template_type) {
            'system' => 'Sistema',
            'user_custom' => 'Personalizada',
            default => 'Desconocido',
        };
    }

    /**
     * Check if this is a system template.
     */
    public function isSystemTemplate(): bool
    {
        return $this->template_type === 'system' || $this->vendors__id === null;
    }

    /**
     * Check if this is a user custom template.
     */
    public function isCustomTemplate(): bool
    {
        return $this->template_type === 'user_custom' && $this->vendors__id !== null;
    }

    /**
     * Check if this template can read data.
     */
    public function canRead(): bool
    {
        return in_array($this->operation_type, ['read', 'both']);
    }

    /**
     * Check if this template can write data.
     */
    public function canWrite(): bool
    {
        return in_array($this->operation_type, ['write', 'both']);
    }

    /**
     * Check if the given data source is compatible with this template's operation type.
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

    /**
     * Scope to only include active templates.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to only include system templates.
     */
    public function scopeSystem(Builder $query): Builder
    {
        return $query->where('template_type', 'system')
            ->orWhereNull('vendors__id');
    }

    /**
     * Scope to only include user custom templates.
     */
    public function scopeCustom(Builder $query): Builder
    {
        return $query->where('template_type', 'user_custom')
            ->whereNotNull('vendors__id');
    }

    /**
     * Scope to only include public templates.
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    /**
     * Scope to filter by category.
     */
    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Scope to filter by data source type.
     */
    public function scopeByDataSourceType(Builder $query, string $dataSourceType): Builder
    {
        return $query->where('data_source_type', $dataSourceType);
    }

    /**
     * Scope to filter by integration provider.
     */
    public function scopeByProvider(Builder $query, string $provider): Builder
    {
        return $query->where('integration_provider', $provider);
    }

    /**
     * Scope to search templates by name or description.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('display_name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        });
    }

    /**
     * Increment the usage count.
     */
    public function incrementUsage(): bool
    {
        return $this->increment('usage_count');
    }

    /**
     * Get the compiled parameters schema.
     */
    public function getCompiledParametersSchema(): array
    {
        return $this->parameters_schema ?? [
            'type' => 'object',
            'properties' => (object) [],
            'required' => [],
        ];
    }

    /**
     * Get the provider configuration from catalog.
     */
    public function getProviderConfig(): ?array
    {
        if (!$this->integration_provider) {
            return null;
        }

        $catalog = config('integrations_catalog.providers', []);
        return $catalog[$this->integration_provider] ?? null;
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

            // Auto-generate slug from name if not provided
            if (empty($model->slug) && !empty($model->name)) {
                $model->slug = \Illuminate\Support\Str::slug($model->name);
            }
        });

        // Generate unique slug
        static::saving(function ($model) {
            if (!empty($model->slug)) {
                $slug = $model->slug;
                $count = 1;

                while (static::withTrashed()->where('slug', $slug)->where('id', '!=', $model->id)->exists()) {
                    $slug = $model->slug . '-' . $count++;
                }

                $model->slug = $slug;
            }
        });
    }
}
