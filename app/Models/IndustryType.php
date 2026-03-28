<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\hasMany;

class IndustryType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uid',
        'name_key',
        'display_name',
        'icon',
        'sort_order',
        'is_active',
    ];

    /**
     * Obtener el nombre traducido
     */
    public function getLocalizedNameAttribute(): string
    {
        return __tr($this->display_name ?: $this->name_key);
    }

    /**
     * Scope para obtener solo tipos activos
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para ordenar por sort_order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Obtener todos los tipos como array [name_key => display_name]
     * UNIFIED: Usa SystemAiConfigService como fuente principal
     */
    public static function getAsOptions(): array
    {
        try {
            $service = app(\App\Services\SystemAiConfigService::class);
            $industries = $service->getAvailableIndustries();

            // Convertir formato [key => ['name' => ..., ...]] a [key => label]
            $options = [];
            foreach ($industries as $key => $industry) {
                $options[$key] = $industry['name'] ?? $industry['display_name'] ?? $key;
            }

            return $options;
        } catch (\Exception $e) {
            // Fallback a tabla legacy por si falla el servicio
            \Log::warning('SystemAiConfigService failed, using fallback for industry types', [
                'error' => $e->getMessage()
            ]);

            return self::active()
                ->ordered()
                ->get()
                ->pluck('localizedName', 'name_key')
                ->toArray();
        }
    }

    /**
     * Obtener todos los tipos con información completa
     */
    public static function getAllWithDetails(): array
    {
        return self::active()
            ->ordered()
            ->get()
            ->map(function ($item) {
                return [
                    'name_key' => $item->name_key,
                    'display_name' => $item->localizedName,
                    'icon' => $item->icon,
                ];
            })
            ->keyBy('name_key')
            ->toArray();
    }
}
