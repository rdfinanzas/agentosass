<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AiAgentToolTemplate;
use App\Models\AiAgent;
use App\Services\ToolTemplateService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Tool Template Controller
 *
 * Controlador para gestionar plantillas de herramientas de IA.
 *
 * @package App\Http\Controllers\Vendor
 */
class ToolTemplateController extends Controller
{
    protected ToolTemplateService $templateService;

    public function __construct(ToolTemplateService $templateService)
    {
        $this->templateService = $templateService;
    }

    /**
     * Listar plantillas disponibles.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $query = $request->query();

        // Buscar plantillas del sistema + del vendor
        $templates = AiAgentToolTemplate::active()
            ->where(function ($q) use ($vendorId) {
                $q->whereNull('vendors__id') // Sistema
                    ->orWhere('vendors__id', $vendorId) // Del vendor
                    ->orWhere('is_public', true); // Públicas
            });

        // Filtros
        if (!empty($query['category'])) {
            $templates->byCategory($query['category']);
        }

        if (!empty($query['data_source_type'])) {
            $templates->byDataSourceType($query['data_source_type']);
        }

        if (!empty($query['integration_provider'])) {
            $templates->byProvider($query['integration_provider']);
        }

        if (!empty($query['search'])) {
            $templates->search($query['search']);
        }

        $result = $templates->orderBy('template_type')
            ->orderBy('category')
            ->orderBy('name')
            ->paginate($query['per_page'] ?? 20);

        return response()->json([
            'success' => true,
            'data' => $result->items(),
            'pagination' => [
                'total' => $result->total(),
                'per_page' => $result->perPage(),
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
            ],
        ]);
    }

    /**
     * Crear una nueva plantilla.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'display_name' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|in:ecommerce,pharmacy,clinic,restaurant,logistics,services,crm,payment,custom',
            'data_source_type' => 'required|in:external_api,google_sheets,excel_local,third_party_integration',
            'integration_provider' => 'required_if:data_source_type,third_party_integration',
            'external_api_url_template' => 'nullable|url|max:500',
            'external_api_method' => 'in:GET,POST,PUT,DELETE,PATCH',
            'operation_type' => 'in:read,write,both',
            'parameters_schema' => 'nullable|array',
            'external_api_mapping' => 'nullable|array',
            'tags' => 'nullable|array',
            'cache_ttl' => 'integer|min:0',
            'is_public' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $template = $this->templateService->createTemplate(
                $request->all(),
                $vendorId
            );

            return response()->json([
                'success' => true,
                'data' => $template,
                'message' => 'Plantilla creada exitosamente',
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to create tool template', [
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener una plantilla específica.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $template = AiAgentToolTemplate::where('id', $id)
            ->where(function ($q) use ($vendorId) {
                $q->whereNull('vendors__id')
                    ->orWhere('vendors__id', $vendorId)
                    ->orWhere('is_public', true);
            })
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $template,
        ]);
    }

    /**
     * Actualizar una plantilla.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        validateVendorAccess('administrative');

        $validator = Validator::make($request->all(), [
            'display_name' => 'string|max:255',
            'description' => 'string',
            'category' => 'in:ecommerce,pharmacy,clinic,restaurant,logistics,services,crm,payment,custom',
            'data_source_type' => 'in:external_api,google_sheets,excel_local,third_party_integration',
            'integration_provider' => 'required_if:data_source_type,third_party_integration',
            'external_api_url_template' => 'nullable|url|max:500',
            'external_api_method' => 'in:GET,POST,PUT,DELETE,PATCH',
            'operation_type' => 'in:read,write,both',
            'parameters_schema' => 'nullable|array',
            'external_api_mapping' => 'nullable|array',
            'tags' => 'nullable|array',
            'cache_ttl' => 'integer|min:0',
            'is_public' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $template = $this->templateService->updateTemplate($id, $request->all());

            return response()->json([
                'success' => true,
                'data' => $template,
                'message' => 'Plantilla actualizada exitosamente',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode() === 0 ? 500 : 400);
        }
    }

    /**
     * Eliminar una plantilla.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        validateVendorAccess('administrative');

        try {
            $this->templateService->deleteTemplate($id);

            return response()->json([
                'success' => true,
                'message' => 'Plantilla eliminada exitosamente',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Clonar una plantilla del sistema.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function clone(Request $request, int $id): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        try {
            $cloned = $this->templateService->cloneSystemTemplate($id, $vendorId);

            return response()->json([
                'success' => true,
                'data' => $cloned,
                'message' => 'Plantilla clonada exitosamente',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Obtener catálogo de proveedores.
     *
     * @return JsonResponse
     */
    public function getProvidersCatalog(): JsonResponse
    {
        validateVendorAccess('administrative');

        $catalog = $this->templateService->getProvidersCatalog();

        return response()->json([
            'success' => true,
            'data' => $catalog,
        ]);
    }

    /**
     * Obtener plantillas por proveedor.
     *
     * @param string $provider
     * @return JsonResponse
     */
    public function getByProvider(string $provider): JsonResponse
    {
        validateVendorAccess('administrative');

        $templates = $this->templateService->getTemplatesByProvider($provider);

        return response()->json([
            'success' => true,
            'data' => $templates,
        ]);
    }

    /**
     * Crear herramienta desde plantilla para un agente.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function createToolFromTemplate(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');
        $vendorId = getVendorId();

        $validator = Validator::make($request->all(), [
            'agent_id' => 'required|integer',
            'template_id' => 'required|integer',
            'external_api_url' => 'nullable|string',
            'external_api_headers' => 'nullable|array',
            'third_party_integration_id' => 'nullable|integer',
            'third_party_credentials' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Verificar que el agente pertenezca al vendor
            $agent = AiAgent::where('id', $request->agent_id)
                ->where('vendors__id', $vendorId)
                ->firstOrFail();

            $tool = $this->templateService->createToolFromTemplate(
                $request->agent_id,
                $request->template_id,
                $request->only([
                    'external_api_url',
                    'external_api_headers',
                    'third_party_integration_id',
                    'third_party_credentials',
                ])
            );

            return response()->json([
                'success' => true,
                'data' => $tool,
                'message' => 'Herramienta creada exitosamente',
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to create tool from template', [
                'vendor_id' => $vendorId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validar un JSON Schema.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function validateSchema(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');

        $schema = $request->input('schema');

        try {
            $this->templateService->validateJsonSchema($schema);

            return response()->json([
                'success' => true,
                'message' => 'JSON Schema válido',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Buscar plantillas.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');

        $query = $request->input('q', '');
        $filters = $request->only(['category', 'data_source_type', 'integration_provider', 'template_type']);

        $templates = $this->templateService->searchTemplates($query, $filters);

        return response()->json([
            'success' => true,
            'data' => $templates,
        ]);
    }
}
