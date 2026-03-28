<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemAiConfiguration
 *
 * Modelo para configuraciones globales del sistema AI.
 * Controla qué opciones (roles, industrias, features) están disponibles
 * para que los vendors las usen.
 *
 * @package App\Models
 */
class SystemAiConfiguration extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'system_ai_configurations';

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
        'key',
        'type',
        'value',
        'data_type',
        'group',
        'display_name',
        'description',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'data_type' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Scope para filtrar solo configuraciones activas
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para filtrar por grupo
     */
    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    /**
     * Scope para buscar por key
     */
    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }

    /**
     * Obtener el valor parseado (JSON decodificado si es necesario)
     */
    public function getParsedValueAttribute()
    {
        if ($this->type === 'json' && !empty($this->value)) {
            return json_decode($this->value, true);
        }

        return $this->value;
    }

    /**
     * Helper: Obtener roles de IA disponibles (activos)
     *
     * @return array
     */
    public static function getAvailableRoles(): array
    {
        $config = self::active()
            ->byKey('available_ai_roles')
            ->first();

        if (!$config) {
            return [];
        }

        $roles = $config->parsed_value ?? [];

        // Filtrar solo los activos y ordenar
        $activeRoles = array_filter($roles, function($role) {
            return ($role['is_active'] ?? false) === true;
        });

        // Ordenar por sort_order
        uasort($activeRoles, function($a, $b) {
            return ($a['sort_order'] ?? 99) <=> ($b['sort_order'] ?? 99);
        });

        return $activeRoles;
    }

    /**
     * Helper: Obtener tools de un rol específico
     *
     * @param string $role
     * @return array
     */
    public static function getToolsForRole(string $role): array
    {
        $roles = self::getAvailableRoles();
        return $roles[$role]['tools'] ?? [];
    }

    /**
     * Helper: Obtener todas las tools de todos los roles
     *
     * @return array
     */
    public static function getAllRoleTools(): array
    {
        $roles = self::getAvailableRoles();
        $allTools = [];
        
        foreach ($roles as $roleKey => $roleData) {
            if (isset($roleData['tools'])) {
                foreach ($roleData['tools'] as $toolGroupKey => $toolGroup) {
                    $allTools[$toolGroupKey] = $toolGroup;
                }
            }
        }
        
        return $allTools;
    }

    /**
     * Helper: Obtener industrias disponibles (activas)
     *
     * @return array
     */
    public static function getAvailableIndustries(): array
    {
        $config = self::active()
            ->byKey('available_industries')
            ->first();

        if (!$config) {
            return [];
        }

        $industries = $config->parsed_value ?? [];

        // Filtrar solo las activas y ordenar
        $activeIndustries = array_filter($industries, function($industry) {
            return ($industry['is_active'] ?? false) === true;
        });

        // Ordenar por sort_order
        uasort($activeIndustries, function($a, $b) {
            return ($a['sort_order'] ?? 99) <=> ($b['sort_order'] ?? 99);
        });

        return $activeIndustries;
    }

    /**
     * Helper: Obtener features disponibles (activas)
     *
     * @return array
     */
    public static function getAvailableFeatures(): array
    {
        $config = self::active()
            ->byKey('available_agent_features')
            ->first();

        if (!$config) {
            return [];
        }

        $features = $config->parsed_value ?? [];

        // Filtrar solo las activas
        return array_filter($features, function($feature) {
            return ($feature['is_active'] ?? false) === true;
        });
    }

    /**
     * Helper: Obtener features por plan
     *
     * @param string $plan
     * @return array
     */
    public static function getFeaturesByPlan(string $plan = 'basic'): array
    {
        $config = self::active()
            ->byKey('ai_features_by_plan')
            ->first();

        if (!$config) {
            return [];
        }

        $plans = $config->parsed_value ?? [];

        return $plans[$plan] ?? $plans['basic'] ?? [];
    }

    /**
     * Helper: Verificar si un rol específico está disponible
     *
     * @param string $role
     * @return bool
     */
    public static function isRoleAvailable(string $role): bool
    {
        $roles = self::getAvailableRoles();
        return isset($roles[$role]);
    }

    /**
     * Helper: Verificar si una industria específica está disponible
     *
     * @param string $industry
     * @return bool
     */
    public static function isIndustryAvailable(string $industry): bool
    {
        $industries = self::getAvailableIndustries();
        return isset($industries[$industry]);
    }

    /**
     * Helper: Verificar si un feature específico está disponible
     *
     * @param string $feature
     * @param string|null $plan
     * @return bool
     */
    public static function isFeatureAvailable(string $feature, ?string $plan = null): bool
    {
        if ($plan) {
            $planFeatures = self::getFeaturesByPlan($plan);
            return $planFeatures[$feature] ?? false;
        }

        $features = self::getAvailableFeatures();
        return isset($features[$feature]);
    }

    /**
     * Helper: Obtener máximo de agentes permitidos por plan
     *
     * @param string $plan
     * @return int -1 para ilimitado
     */
    public static function getMaxAgentsByPlan(string $plan = 'basic'): int
    {
        $features = self::getFeaturesByPlan($plan);
        return $features['max_agents'] ?? 1;
    }

    /**
     * Actualizar valor de configuración
     *
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    public static function updateValue(string $key, $value): bool
    {
        $config = self::where('key', $key)->first();

        if (!$config) {
            return false;
        }

        if (is_array($value)) {
            $value = json_encode($value);
        }

        $config->value = $value;
        $config->save();

        return true;
    }

    /**
     * Activar/desactivar un rol específico
     *
     * @param string $role
     * @param bool $isActive
     * @return bool
     */
    public static function toggleRole(string $role, bool $isActive): bool
    {
        $config = self::active()->byKey('available_ai_roles')->first();

        if (!$config) {
            return false;
        }

        $roles = $config->parsed_value ?? [];

        if (isset($roles[$role])) {
            $roles[$role]['is_active'] = $isActive;
            return self::updateValue('available_ai_roles', $roles);
        }

        return false;
    }

    /**
     * Activar/desactivar una industria específica
     *
     * @param string $industry
     * @param bool $isActive
     * @return bool
     */
    public static function toggleIndustry(string $industry, bool $isActive): bool
    {
        $config = self::active()->byKey('available_industries')->first();

        if (!$config) {
            return false;
        }

        $industries = $config->parsed_value ?? [];

        if (isset($industries[$industry])) {
            $industries[$industry]['is_active'] = $isActive;
            return self::updateValue('available_industries', $industries);
        }

        return false;
    }

    /**
     * Activar/desactivar un feature específico
     *
     * @param string $feature
     * @param bool $isActive
     * @return bool
     */
    public static function toggleFeature(string $feature, bool $isActive): bool
    {
        $config = self::active()->byKey('available_agent_features')->first();

        if (!$config) {
            return false;
        }

        $features = $config->parsed_value ?? [];

        if (isset($features[$feature])) {
            $features[$feature]['is_active'] = $isActive;
            return self::updateValue('available_agent_features', $features);
        }

        return false;
    }

    /**
     * Crear un nuevo rol
     *
     * @param string $key
     * @param array $data
     * @return bool
     */
    public static function createRole(string $key, array $data): bool
    {
        $config = self::active()->byKey('available_ai_roles')->first();

        if (!$config) {
            return false;
        }

        $roles = $config->parsed_value ?? [];

        // Verificar si ya existe
        if (isset($roles[$key])) {
            return false;
        }

        $roles[$key] = [
            'name' => $data['name'],
            'description' => $data['description'],
            'detailed_description' => $data['detailed_description'] ?? $data['description'] ?? '',
            'prompt' => $data['prompt'] ?? '',
            'icon' => $data['icon'] ?? '🤖',
            'color' => $data['color'] ?? '#6b7280',
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => $data['sort_order'] ?? 99,
        ];

        return self::updateValue('available_ai_roles', $roles);
    }

    /**
     * Actualizar un rol existente
     *
     * @param string $key
     * @param array $data
     * @return bool
     */
    public static function updateRole(string $key, array $data): bool
    {
        $config = self::active()->byKey('available_ai_roles')->first();

        if (!$config) {
            return false;
        }

        $roles = $config->parsed_value ?? [];

        // Verificar si existe
        if (!isset($roles[$key])) {
            return false;
        }

        $roles[$key] = array_merge($roles[$key], [
            'name' => $data['name'],
            'description' => $data['description'],
            'detailed_description' => $data['detailed_description'] ?? ($roles[$key]['detailed_description'] ?? $data['description'] ?? ''),
            'icon' => $data['icon'] ?? $roles[$key]['icon'],
            'color' => $data['color'] ?? $roles[$key]['color'],
            'prompt' => $data['prompt'] ?? ($roles[$key]['prompt'] ?? ''),
            'is_active' => $data['is_active'] ?? $roles[$key]['is_active'],
            'sort_order' => $data['sort_order'] ?? $roles[$key]['sort_order'],
        ]);

        return self::updateValue('available_ai_roles', $roles);
    }

    /**
     * Eliminar un rol
     *
     * @param string $key
     * @return bool
     */
    public static function deleteRole(string $key): bool
    {
        $config = self::active()->byKey('available_ai_roles')->first();

        if (!$config) {
            return false;
        }

        $roles = $config->parsed_value ?? [];

        // Verificar si existe
        if (!isset($roles[$key])) {
            return false;
        }

        unset($roles[$key]);

        return self::updateValue('available_ai_roles', $roles);
    }

    /**
     * Crear una nueva industria
     *
     * @param string $key
     * @param array $data
     * @return bool
     */
    public static function createIndustry(string $key, array $data): bool
    {
        $config = self::active()->byKey('available_industries')->first();

        if (!$config) {
            return false;
        }

        $industries = $config->parsed_value ?? [];

        // Verificar si ya existe
        if (isset($industries[$key])) {
            return false;
        }

        $industries[$key] = [
            'name' => $data['name'],
            'description' => $data['description'],
            'icon' => $data['icon'] ?? '🔧',
            'prompt' => $data['prompt'] ?? '',
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => $data['sort_order'] ?? 99,
        ];

        return self::updateValue('available_industries', $industries);
    }

    /**
     * Actualizar una industria existente
     *
     * @param string $key
     * @param array $data
     * @return bool
     */
    public static function updateIndustry(string $key, array $data): bool
    {
        $config = self::active()->byKey('available_industries')->first();

        if (!$config) {
            return false;
        }

        $industries = $config->parsed_value ?? [];

        // Verificar si existe
        if (!isset($industries[$key])) {
            return false;
        }

        $industries[$key] = array_merge($industries[$key], [
            'name' => $data['name'],
            'description' => $data['description'],
            'icon' => $data['icon'] ?? $industries[$key]['icon'],
            'prompt' => $data['prompt'] ?? ($industries[$key]['prompt'] ?? ''),
            'is_active' => $data['is_active'] ?? $industries[$key]['is_active'],
            'sort_order' => $data['sort_order'] ?? $industries[$key]['sort_order'],
        ]);

        return self::updateValue('available_industries', $industries);
    }

    /**
     * Eliminar una industria
     *
     * @param string $key
     * @return bool
     */
    public static function deleteIndustry(string $key): bool
    {
        $config = self::active()->byKey('available_industries')->first();

        if (!$config) {
            return false;
        }

        $industries = $config->parsed_value ?? [];

        // Verificar si existe
        if (!isset($industries[$key])) {
            return false;
        }

        unset($industries[$key]);

        return self::updateValue('available_industries', $industries);
    }
}
