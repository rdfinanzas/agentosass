<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorThirdPartyIntegration;
use App\Services\ThirdPartyIntegrationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

/**
 * Third Party Integration Controller
 *
 * Controlador para gestionar integraciones con APIs de terceros.
 *
 * @package App\Http\Controllers\Vendor
 */
class ThirdPartyIntegrationController extends Controller
{
    protected ThirdPartyIntegrationService $integrationService;

    public function __construct(ThirdPartyIntegrationService $integrationService)
    {
        $this->integrationService = $integrationService;
    }

    /**
     * Listar integraciones del vendor.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $query = VendorThirdPartyIntegration::where('vendors__id', $vendorId);

        // Filtros
        if ($request->has('provider')) {
            $query->byProvider($request->query('provider'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $integrations = $query->orderBy('created_at', 'desc')
            ->paginate($request->query('per_page', 20));

        // Agregar estadísticas
        $integrations->getCollection()->transform(function ($integration) {
            return array_merge($integration->toArray(), [
                'stats' => $this->integrationService->getIntegrationStats($integration->id),
                'provider_config' => $integration->getProviderCatalogConfig(),
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => $integrations->items(),
            'pagination' => [
                'total' => $integrations->total(),
                'per_page' => $integrations->perPage(),
                'current_page' => $integrations->currentPage(),
                'last_page' => $integrations->lastPage(),
            ],
        ]);
    }

    /**
     * Conectar con un proveedor de terceros.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function connect(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $validator = Validator::make($request->all(), [
            'provider' => 'required|in:shopify,woocommerce,mercadolibre,tiendanube,google_analytics,facebook,instagram,whatsapp_business,stripe,mercado_pago,custom',
            'api_key' => 'nullable|string',
            'api_secret' => 'nullable|string',
            'access_token' => 'nullable|string',
            'refresh_token' => 'nullable|string',
            'shop_url' => 'nullable|url',
            'store_id' => 'nullable|string',
            'credentials' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $credentials = array_merge($request->only([
                'api_key',
                'api_secret',
                'access_token',
                'refresh_token',
                'shop_url',
                'store_id',
            ]), [
                'additional' => $request->input('credentials', []),
            ]);

            $integration = $this->integrationService->connectProvider(
                $vendorId,
                $request->input('provider'),
                $credentials
            );

            return response()->json([
                'success' => true,
                'data' => $integration->load('vendor'),
                'message' => 'Integración creada exitosamente',
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to connect third party integration', [
                'vendor_id' => $vendorId,
                'provider' => $request->input('provider'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener una integración específica.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $integration = VendorThirdPartyIntegration::where('id', $id)
            ->where('vendors__id', $vendorId)
            ->with('tools')
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => array_merge($integration->toArray(), [
                'stats' => $this->integrationService->getIntegrationStats($id),
                'provider_config' => $integration->getProviderCatalogConfig(),
            ]),
        ]);
    }

    /**
     * Verificar una conexión.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function verify(Request $request, int $id): JsonResponse
    {
        validateVendorAccess('administrative');

        try {
            $success = $this->integrationService->verifyConnection($id);

            return response()->json([
                'success' => true,
                'verified' => $success,
                'message' => $success
                    ? 'Conexión verificada exitosamente'
                    : 'La verificación falló. Verifica tus credenciales.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'verified' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Probar conexión antes de guardar.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function testConnection(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $result = $this->integrationService->testConnection(
            $vendorId,
            $request->input('provider'),
            $request->all()
        );

        return response()->json($result);
    }

    /**
     * Desconectar una integración.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function disconnect(int $id): JsonResponse
    {
        validateVendorAccess('administrative');

        try {
            $this->integrationService->disconnect($id);

            return response()->json([
                'success' => true,
                'message' => 'Integración desconectada exitosamente',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Obtener lista de proveedores disponibles.
     *
     * @return JsonResponse
     */
    public function getProviders(): JsonResponse
    {
        validateVendorAccess('administrative');

        $providers = $this->integrationService->getAvailableProviders();

        // Transformar para UI
        $providersList = [];
        foreach ($providers as $key => $config) {
            $providersList[$key] = [
                'key' => $key,
                'name' => $config['name'],
                'icon' => $config['icon'],
                'category' => $config['category'],
                'description' => $config['description'],
                'auth_type' => $config['auth_type'],
                'auth_fields' => array_keys($config['auth_config'] ?? []),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => array_values($providersList),
            'categories' => config('integrations_catalog.categories', []),
        ]);
    }

    /**
     * Obtener configuración de un proveedor.
     *
     * @param string $provider
     * @return JsonResponse
     */
    public function getProviderConfig(string $provider): JsonResponse
    {
        validateVendorAccess('administrative');

        $config = $this->integrationService->getProviderConfig($provider);

        if (!$config) {
            return response()->json([
                'success' => false,
                'message' => 'Proveedor no encontrado',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }

    /**
     * Actualizar una integración.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $integration = VendorThirdPartyIntegration::where('id', $id)
            ->where('vendors__id', $vendorId)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'api_key' => 'nullable|string',
            'api_secret' => 'nullable|string',
            'access_token' => 'nullable|string',
            'refresh_token' => 'nullable|string',
            'shop_url' => 'nullable|url',
            'store_id' => 'nullable|string',
            'provider_config' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Actualizar campos permitidos
            $updatable = [
                'api_key', 'api_secret', 'access_token', 'refresh_token',
                'shop_url', 'store_id', 'provider_config', 'is_active'
            ];

            foreach ($updatable as $field) {
                if ($request->has($field)) {
                    $integration->$field = $request->input($field);
                }
            }

            // Si se actualizaron credenciales, marcar como no verificado
            $credentialsUpdated = $request->hasAny(['api_key', 'api_secret', 'access_token', 'shop_url']);
            if ($credentialsUpdated) {
                $integration->is_verified = false;
                $integration->last_verified_at = null;
            }

            $integration->save();

            return response()->json([
                'success' => true,
                'data' => $integration->fresh(),
                'message' => 'Integración actualizada exitosamente',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update integration', [
                'integration_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de una integración.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function getStats(int $id): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $integration = VendorThirdPartyIntegration::where('id', $id)
            ->where('vendors__id', $vendorId)
            ->firstOrFail();

        $stats = $this->integrationService->getIntegrationStats($id);

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Ejecutar un request a la integración.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function executeRequest(Request $request, int $id): JsonResponse
    {
        validateVendorAccess('administrative');

        $validator = Validator::make($request->all(), [
            'endpoint' => 'required|string',
            'method' => 'in:GET,POST,PUT,DELETE,PATCH',
            'params' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = $this->integrationService->executeRequest(
                $id,
                $request->input('endpoint'),
                $request->input('params', []),
                $request->input('method', 'GET')
            );

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
