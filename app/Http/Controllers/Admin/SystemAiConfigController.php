<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemAiConfigService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * SystemAiConfigController
 *
 * Controller para el Super Admin que gestiona las configuraciones
 * globales del sistema AI (roles, industrias, features disponibles para vendors).
 *
 * @package App\Http\Controllers\Admin
 */
class SystemAiConfigController extends Controller
{
    /**
     * Sistema de configuración AI
     *
     * @var SystemAiConfigService
     */
    protected SystemAiConfigService $configService;

    /**
     * Constructor
     */
    public function __construct(SystemAiConfigService $configService)
    {
        $this->configService = $configService;

        // Middleware: Solo super admin puede acceder
        $this->middleware(['auth', 'verified']);
        // TODO: Agregar middleware para verificar si es super admin
    }

    /**
     * Display Industries management page
     * Panel separado para gestión de industrias
     */
    public function industriesIndex(): View
    {
        return view('central.admin.industries.index');
    }

    /**
     * List all industries (API)
     */
    public function listIndustries(): JsonResponse
    {
        try {
            // Forzar recarga sin caché para obtener datos actualizados
            $industries = $this->configService->getAllIndustries(false);
            
            return response()->json([
                'success' => true,
                'data' => $industries,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar industrias: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mostrar página de configuración de AI del sistema
     */
    public function index(): View
    {
        $config = $this->configService->getAdminConfiguration();

        return view('central.admin.ai-config.index', [
            'roles' => $config['roles'],
            'industries' => $config['industries'],
            'features' => $config['features'],
            'plans' => $config['plans'],
        ]);
    }

    /**
     * Obtener configuración actual (API)
     */
    public function getConfig(): JsonResponse
    {
        // Forzar recarga sin caché para obtener datos actualizados
        $config = $this->configService->getAdminConfiguration(false);

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }

    /**
     * Actualizar roles disponibles
     */
    public function updateRoles(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'roles' => 'required|array',
            'roles.*.name' => 'required|string',
            'roles.*.description' => 'required|string',
            'roles.*.icon' => 'required|string',
            'roles.*.color' => 'required|string',
            'roles.*.is_active' => 'required|boolean',
            'roles.*.sort_order' => 'required|integer',
        ]);

        $result = $this->configService->updateAvailableRoles($validated['roles']);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Roles actualizados correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar los roles.',
        ], 500);
    }

    /**
     * Actualizar industrias disponibles
     */
    public function updateIndustries(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'industries' => 'required|array',
            'industries.*.name' => 'required|string',
            'industries.*.description' => 'required|string',
            'industries.*.icon' => 'required|string',
            'industries.*.is_active' => 'required|boolean',
            'industries.*.sort_order' => 'required|integer',
        ]);

        $result = $this->configService->updateAvailableIndustries($validated['industries']);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Industrias actualizadas correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar las industrias.',
        ], 500);
    }

    /**
     * Actualizar features disponibles
     */
    public function updateFeatures(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'features' => 'required|array',
            'features.*.name' => 'required|string',
            'features.*.description' => 'required|string',
            'features.*.is_active' => 'required|boolean',
        ]);

        $result = $this->configService->updateAvailableFeatures($validated['features']);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Features actualizadas correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar las features.',
        ], 500);
    }

    /**
     * Actualizar configuración de planes
     */
    public function updatePlans(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plans' => 'required|array',
            'plans.basic.max_agents' => 'required|integer',
            'plans.pro.max_agents' => 'required|integer',
            'plans.enterprise.max_agents' => 'required|integer',
        ]);

        $result = $this->configService->updateFeaturesByPlan($validated['plans']);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Configuración de planes actualizada correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar la configuración de planes.',
        ], 500);
    }

    /**
     * Activar/desactivar un rol específico
     */
    public function toggleRole(Request $request, string $role): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $result = $this->configService->toggleRole($role, $validated['is_active']);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => $validated['is_active']
                    ? 'Rol activado correctamente.'
                    : 'Rol desactivado correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar el rol.',
        ], 500);
    }

    /**
     * Activar/desactivar una industria específica
     */
    public function toggleIndustry(Request $request, string $industry): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $result = $this->configService->toggleIndustry($industry, $validated['is_active']);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => $validated['is_active']
                    ? 'Industria activada correctamente.'
                    : 'Industria desactivada correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar la industria.',
        ], 500);
    }

    /**
     * Activar/desactivar un feature específico
     */
    public function toggleFeature(Request $request, string $feature): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $result = $this->configService->toggleFeature($feature, $validated['is_active']);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => $validated['is_active']
                    ? 'Feature activada correctamente.'
                    : 'Feature desactivada correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar la feature.',
        ], 500);
    }

    /**
     * Limpiar cache de configuraciones
     */
    public function clearCache(): JsonResponse
    {
        $this->configService->clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Cache limpiada correctamente.',
        ]);
    }

    /**
     * Crear un nuevo rol
     */
    public function createRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => 'required|string|lowercase|regex:/^[a-z0-9_]+$/',
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:500',
            'detailed_description' => 'nullable|string|max:5000',
            'prompt' => 'nullable|string|max:10000',
            'icon' => 'required|string|max:10',
            'color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $result = $this->configService->createRole(
            $validated['key'],
            [
                'name' => $validated['name'],
                'description' => $validated['description'],
                'detailed_description' => $validated['detailed_description'] ?? $validated['description'],
                'prompt' => $validated['prompt'] ?? '',
                'icon' => $validated['icon'],
                'color' => $validated['color'],
                'is_active' => $validated['is_active'] ?? true,
                'sort_order' => $validated['sort_order'] ?? 99,
            ]
        );

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Rol creado correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al crear el rol. Ya existe un rol con esa key.',
        ], 400);
    }

    /**
     * Actualizar un rol existente
     */
    public function updateRole(Request $request, string $key): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:500',
            'detailed_description' => 'nullable|string|max:5000',
            'prompt' => 'nullable|string|max:10000',
            'icon' => 'required|string|max:10',
            'color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $result = $this->configService->updateRole($key, [
            'name' => $validated['name'],
            'description' => $validated['description'],
            'detailed_description' => $validated['detailed_description'] ?? $validated['description'],
            'prompt' => $validated['prompt'] ?? '',
            'icon' => $validated['icon'],
            'color' => $validated['color'],
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 99,
        ]);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Rol actualizado correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar el rol. No se encontró el rol.',
        ], 404);
    }

    /**
     * Eliminar un rol
     */
    public function deleteRole(string $key): JsonResponse
    {
        $result = $this->configService->deleteRole($key);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Rol eliminado correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al eliminar el rol. No se encontró el rol.',
        ], 404);
    }

    /**
     * Crear una nueva industria
     */
    public function createIndustry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => 'required|string|lowercase|regex:/^[a-z0-9_]+$/',
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:500',
            'icon' => 'required|string|max:10',
            'prompt' => 'nullable|string|max:10000',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $result = $this->configService->createIndustry(
            $validated['key'],
            [
                'name' => $validated['name'],
                'description' => $validated['description'],
                'icon' => $validated['icon'],
                'prompt' => $validated['prompt'] ?? '',
                'is_active' => $validated['is_active'] ?? true,
                'sort_order' => $validated['sort_order'] ?? 99,
            ]
        );

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Industria creada correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al crear la industria. Ya existe una industria con esa key.',
        ], 400);
    }

    /**
     * Actualizar una industria existente
     */
    public function updateIndustry(Request $request, string $key): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:500',
            'icon' => 'required|string|max:10',
            'prompt' => 'nullable|string|max:10000',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $result = $this->configService->updateIndustry($key, [
            'name' => $validated['name'],
            'description' => $validated['description'],
            'icon' => $validated['icon'],
            'prompt' => $validated['prompt'] ?? '',
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 99,
        ]);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Industria actualizada correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar la industria. No se encontró la industria.',
        ], 404);
    }

    /**
     * Eliminar una industria
     */
    public function deleteIndustry(string $key): JsonResponse
    {
        $result = $this->configService->deleteIndustry($key);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Industria eliminada correctamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al eliminar la industria. No se encontró la industria.',
        ], 404);
    }
}
