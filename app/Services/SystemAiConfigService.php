<?php

namespace App\Services;

use App\Models\SystemAiConfiguration;
use Illuminate\Support\Facades\Cache;

/**
 * SystemAiConfigService
 *
 * Servicio para gestionar las configuraciones globales del sistema AI.
 * Controla qué opciones (roles, industrias, features) están disponibles
 * para que los vendors las usen.
 *
 * @package App\Services
 */
class SystemAiConfigService
{
    /**
     * Cache TTL en segundos
     */
    const CACHE_TTL = 3600; // 1 hora

    /**
     * Obtener roles de IA disponibles para vendors
     *
     * @param bool $useCache
     * @return array
     */
    public function getAvailableRoles(bool $useCache = true): array
    {
        $cacheKey = 'system_ai_available_roles';

        if ($useCache && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $roles = SystemAiConfiguration::getAvailableRoles();

        Cache::put($cacheKey, $roles, self::CACHE_TTL);

        return $roles;
    }

    /**
     * Obtener industrias disponibles para vendors
     *
     * @param bool $useCache
     * @return array
     */
    public function getAvailableIndustries(bool $useCache = true): array
    {
        $cacheKey = 'system_ai_available_industries';

        if ($useCache && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $industries = SystemAiConfiguration::getAvailableIndustries();

        Cache::put($cacheKey, $industries, self::CACHE_TTL);

        return $industries;
    }

    /**
     * Obtener features disponibles para vendors
     *
     * @param bool $useCache
     * @return array
     */
    public function getAvailableFeatures(bool $useCache = true): array
    {
        $cacheKey = 'system_ai_available_features';

        if ($useCache && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $features = SystemAiConfiguration::getAvailableFeatures();

        Cache::put($cacheKey, $features, self::CACHE_TTL);

        return $features;
    }

    /**
     * Obtener configuración completa para la vista de admin
     * Incluye TODOS los registros (activos e inactivos)
     *
     * @param bool $useCache Usar caché (por defecto true)
     * @return array
     */
    public function getAdminConfiguration(bool $useCache = true): array
    {
        return [
            'roles' => $this->getAllRoles($useCache),
            'industries' => $this->getAllIndustries($useCache),
            'features' => $this->getAllFeatures($useCache),
            'plans' => $this->getFeaturesByPlan($useCache),
        ];
    }

    /**
     * Obtener TODOS los roles (activos e inactivos) para admin
     *
     * @param bool $useCache
     * @return array
     */
    public function getAllRoles(bool $useCache = true): array
    {
        $cacheKey = 'system_ai_all_roles_admin';

        if ($useCache && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $config = SystemAiConfiguration::byKey('available_ai_roles')->first();

        if (!$config) {
            return [];
        }

        $roles = $config->parsed_value ?? [];

        // Ordenar por sort_order
        uasort($roles, function($a, $b) {
            return ($a['sort_order'] ?? 99) <=> ($b['sort_order'] ?? 99);
        });

        if ($useCache) {
            Cache::put($cacheKey, $roles, self::CACHE_TTL);
        }

        return $roles;
    }

    /**
     * Obtener TODAS las industrias (activas e inactivas) para admin
     *
     * @param bool $useCache
     * @return array
     */
    public function getAllIndustries(bool $useCache = true): array
    {
        $cacheKey = 'system_ai_all_industries_admin';

        if ($useCache && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $config = SystemAiConfiguration::byKey('available_industries')->first();

        if (!$config) {
            return [];
        }

        $industries = $config->parsed_value ?? [];

        // Ordenar por sort_order
        uasort($industries, function($a, $b) {
            return ($a['sort_order'] ?? 99) <=> ($b['sort_order'] ?? 99);
        });

        if ($useCache) {
            Cache::put($cacheKey, $industries, self::CACHE_TTL);
        }

        return $industries;
    }

    /**
     * Obtener TODAS las features (activas e inactivas) para admin
     *
     * @return array
     */
    public function getAllFeatures(): array
    {
        $config = SystemAiConfiguration::byKey('available_agent_features')->first();

        if (!$config) {
            return [];
        }

        return $config->parsed_value ?? [];
    }

    /**
     * Obtener features por plan
     *
     * @return array
     */
    public function getFeaturesByPlan(): array
    {
        $config = SystemAiConfiguration::active()
            ->byKey('ai_features_by_plan')
            ->first();

        return $config ? $config->parsed_value : [];
    }

    /**
     * Actualizar roles disponibles
     *
     * @param array $roles
     * @return bool
     */
    public function updateAvailableRoles(array $roles): bool
    {
        $result = SystemAiConfiguration::updateValue('available_ai_roles', $roles);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Actualizar industrias disponibles
     *
     * @param array $industries
     * @return bool
     */
    public function updateAvailableIndustries(array $industries): bool
    {
        $result = SystemAiConfiguration::updateValue('available_industries', $industries);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Actualizar features disponibles
     *
     * @param array $features
     * @return bool
     */
    public function updateAvailableFeatures(array $features): bool
    {
        $result = SystemAiConfiguration::updateValue('available_agent_features', $features);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Actualizar features por plan
     *
     * @param array $plans
     * @return bool
     */
    public function updateFeaturesByPlan(array $plans): bool
    {
        $result = SystemAiConfiguration::updateValue('ai_features_by_plan', $plans);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Activar/desactivar un rol específico
     *
     * @param string $role
     * @param bool $isActive
     * @return bool
     */
    public function toggleRole(string $role, bool $isActive): bool
    {
        $result = SystemAiConfiguration::toggleRole($role, $isActive);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Activar/desactivar una industria específica
     *
     * @param string $industry
     * @param bool $isActive
     * @return bool
     */
    public function toggleIndustry(string $industry, bool $isActive): bool
    {
        $result = SystemAiConfiguration::toggleIndustry($industry, $isActive);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Activar/desactivar un feature específico
     *
     * @param string $feature
     * @param bool $isActive
     * @return bool
     */
    public function toggleFeature(string $feature, bool $isActive): bool
    {
        $result = SystemAiConfiguration::toggleFeature($feature, $isActive);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Verificar si un rol está disponible
     *
     * @param string $role
     * @return bool
     */
    public function isRoleAvailable(string $role): bool
    {
        return SystemAiConfiguration::isRoleAvailable($role);
    }

    /**
     * Verificar si una industria está disponible
     *
     * @param string $industry
     * @return bool
     */
    public function isIndustryAvailable(string $industry): bool
    {
        return SystemAiConfiguration::isIndustryAvailable($industry);
    }

    /**
     * Verificar si un feature está disponible
     *
     * @param string $feature
     * @param string|null $plan
     * @return bool
     */
    public function isFeatureAvailable(string $feature, ?string $plan = null): bool
    {
        return SystemAiConfiguration::isFeatureAvailable($feature, $plan);
    }

    /**
     * Limpiar cache de configuraciones
     *
     * @return void
     */
    public function clearCache(): void
    {
        Cache::forget('system_ai_available_roles');
        Cache::forget('system_ai_available_industries');
        Cache::forget('system_ai_available_features');
        Cache::forget('system_ai_all_roles_admin');
        Cache::forget('system_ai_all_industries_admin');
        Cache::forget('system_ai_all_features_admin');
    }

    /**
     * Crear un nuevo rol
     *
     * @param string $key
     * @param array $data
     * @return bool
     */
    public function createRole(string $key, array $data): bool
    {
        $result = SystemAiConfiguration::createRole($key, $data);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Actualizar un rol existente
     *
     * @param string $key
     * @param array $data
     * @return bool
     */
    public function updateRole(string $key, array $data): bool
    {
        $result = SystemAiConfiguration::updateRole($key, $data);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Eliminar un rol
     *
     * @param string $key
     * @return bool
     */
    public function deleteRole(string $key): bool
    {
        $result = SystemAiConfiguration::deleteRole($key);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Crear una nueva industria
     *
     * @param string $key
     * @param array $data
     * @return bool
     */
    public function createIndustry(string $key, array $data): bool
    {
        $result = SystemAiConfiguration::createIndustry($key, $data);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Actualizar una industria existente
     *
     * @param string $key
     * @param array $data
     * @return bool
     */
    public function updateIndustry(string $key, array $data): bool
    {
        $result = SystemAiConfiguration::updateIndustry($key, $data);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Eliminar una industria
     *
     * @param string $key
     * @return bool
     */
    public function deleteIndustry(string $key): bool
    {
        $result = SystemAiConfiguration::deleteIndustry($key);

        if ($result) {
            $this->clearCache();
        }

        return $result;
    }

    /**
     * Obtener configuración formateada para la vista del vendor
     * (filtra solo las opciones activas y disponibles)
     *
     * @return array
     */
    public function getVendorConfiguration(): array
    {
        return [
            'roles' => array_map(function($role) {
                return [
                    'key' => array_key_first(array_keys([$role => ''])),
                    'name' => $role['name'],
                    'description' => $role['description'],
                    'icon' => $role['icon'],
                    'color' => $role['color'],
                ];
            }, $this->getAvailableRoles()),
            'industries' => array_map(function($industry) {
                return [
                    'key' => array_key_first(array_keys([$industry => ''])),
                    'name' => $industry['name'],
                    'description' => $industry['description'],
                    'icon' => $industry['icon'],
                ];
            }, $this->getAvailableIndustries()),
            'features' => array_keys($this->getAvailableFeatures()),
        ];
    }
}
