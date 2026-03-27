<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiAgentTemplate extends Model
{
    use SoftDeletes;

    protected $table = 'ai_agent_templates';

    protected $fillable = [
        'uid',
        'name',
        'slug',
        'industry_type',
        'category',
        'system_prompt',
        'description',
        'default_tools',
        'model_config',
        'icon',
        'color',
        'features',
        'example_conversations',
        'sort_order',
        'is_featured',
        'is_active',
    ];

    protected $casts = [
        'default_tools' => 'array',
        'model_config' => 'array',
        'features' => 'array',
        'example_conversations' => 'array',
        'sort_order' => 'integer',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $appends = [
        'industry_type_label',
    ];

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

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeOfIndustry($query, $industryType)
    {
        return $query->where('industry_type', $industryType);
    }

    public function scopeWithCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uid)) {
                $model->uid = \YesSecurity::generateUid();
            }
            if (empty($model->slug)) {
                $model->slug = \Illuminate\Support\Str::slug($model->name);
            }
        });

        static::updating(function ($model) {
            if (empty($model->slug) && !empty($model->name)) {
                $model->slug = \Illuminate\Support\Str::slug($model->name);
            }
        });
    }

    /**
     * Crear un AiAgent a partir de este template.
     */
    public function createAgentForVendor(int $vendorId, array $overrides = []): AiAgent
    {
        return AiAgent::create(array_merge([
            'vendors__id' => $vendorId,
            'name' => $this->name,
            'industry_type' => $this->industry_type,
            'system_prompt' => $this->system_prompt,
            'model' => $this->model_config['model'] ?? 'deepseek-chat',
            'provider' => $this->model_config['provider'] ?? 'deepseek',
            'model_config' => $this->model_config,
            'enabled_tools' => $this->default_tools,
            'is_template' => false,
            'is_active' => true,
        ], $overrides));
    }
}
