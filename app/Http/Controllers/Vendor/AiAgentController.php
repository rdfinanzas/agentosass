<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\AiAgentChannel;
use App\Models\AiAgentDraft;
use App\Models\AiAgentTool;
use App\Models\IndustryType;
use App\Models\VendorExcelFile;
use App\Models\VendorSettings;
use App\Services\AgentJsonStorageService;
use App\Services\AgentImportService;
use App\Services\ExcelProcessorService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AiAgentController extends Controller
{
    /**
     * 📝 CREAR NUEVO AGENTE - Con sistema de drafts
     * GET /vendor-console/ai-agent/create?industry=xxx
     *
     * Flujo:
     * 1. Usuario selecciona industria
     * 2. Completa pasos 1-4 con autosave a drafts
     * 3. Al generar: draft → BD (ai_agents + ai_agent_tools)
     * 4. Draft se elimina
     */
    public function create()
    {
        validateVendorAccess('administrative');

        $industryType = request()->query('industry', null);
        $vendorId = getVendorId();
        $vendor = \App\Models\Vendor::where('_id', $vendorId)->first();

        // Si el vendor ya tiene industria configurada, usar esa
        if ($vendor && !$industryType && $vendor->industry_type) {
            $industryType = $vendor->industry_type;
        }

        // Si aún no hay industria, usar la del query o default a retail
        $industryType = $industryType ?? 'retail';

        $industryTypes = IndustryType::getAsOptions();
        $availableRoles = \App\Models\SystemAiConfiguration::getAvailableRoles();

        // 🔄 PRE-CARGAR INFORMACIÓN DEL NEGOCIO DESDE EL VENDOR
        // Datos pre-cargados del vendor (configuración global del negocio)
        $businessDefaults = [
            'business_description' => $vendor->business_description ?? '',
            'business_hours' => $vendor->business_hours ?? '',
            'business_location' => $vendor->business_location ?? '',
            'payment_methods' => $vendor->payment_methods ?? '',
        ];

        // Verificar si el vendor tiene configuración completa del negocio
        $businessConfigComplete = $vendor ? $vendor->hasCompleteBusinessConfig() : false;
        $businessCompletion = $vendor ? $vendor->getBusinessConfigCompletion() : [];

        return view('vendor.settings.ai-agent-config', [
            'agent' => null,                      // SIEMPRE null
            'industryType' => $industryType,
            'businessDefaults' => $businessDefaults, // 🔄 NUEVO: defaults pre-cargados desde vendor
            'industryTypes' => $industryTypes,
            'availableRoles' => $availableRoles,
            'businessConfigComplete' => $businessConfigComplete,
            'businessCompletion' => $businessCompletion,
        ]);
    }

    /**
     * ✏️ EDITAR AGENTE EXISTENTE - Sin drafts
     * GET /vendor-console/ai-agent/{id}/edit
     * 
     * Vista de acordeón con todas las secciones:
     * - Datos básicos
     * - Configuración del negocio  
     * - Herramientas
     * - Flujo de conversación
     * - Configuración avanzada
     */
    public function edit($id)
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();
        
        $agent = AiAgent::where('vendors__id', $vendorId)
            ->where('id', $id)
            ->firstOrFail();

        $industryTypes = IndustryType::getAsOptions();
        $availableRoles = \App\Models\SystemAiConfiguration::getAvailableRoles();
        $roleTools = \App\Models\SystemAiConfiguration::getToolsForRole($agent->role_type ?? 'general');

        // Vista de EDICIÓN - diseño acordeón, sin drafts
        return view('vendor.settings.ai-agent-edit', [
            'agent' => $agent,
            'industryType' => $agent->industry_type,
            'industryTypes' => $industryTypes,
            'availableRoles' => $availableRoles,
            'roleTools' => $roleTools,
        ]);
    }

    /**
     * Display AI Agent analytics page
     */
    public function analytics($id)
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();
        $agent = AiAgent::where('vendors__id', $vendorId)
            ->where('id', $id)
            ->firstOrFail();

        return view('vendor.settings.ai-agent-analytics', [
            'agent' => $agent,
        ]);
    }

    /**
     * Display AI Agent channels configuration page
     */
    public function channels($id)
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();
        $agent = AiAgent::where('vendors__id', $vendorId)
            ->where('id', $id)
            ->firstOrFail();

        $industryIcons = [
            'pharmacy' => '💊',
            'clinic' => '🏥',
            'retail' => '🏪',
            'restaurant' => '🍽️',
            'logistics' => '🚚',
            'services' => '🛎️',
            'custom' => '🤖',
        ];
        $industryLabels = [
            'pharmacy' => 'Farmacia',
            'clinic' => 'Clínica',
            'retail' => 'Retail',
            'restaurant' => 'Restaurante',
            'logistics' => 'Logística',
            'services' => 'Servicios',
            'custom' => 'Personalizado',
        ];

        return view('vendor.settings.ai-agent-channels-page', [
            'agent' => $agent,
            'activeAgent' => $agent,
            'industryIcon' => $industryIcons[$agent->industry_type] ?? '🤖',
            'industryLabel' => $industryLabels[$agent->industry_type] ?? 'Personalizado',
        ]);
    }

    /**
     * Display AI Agent setup page
     * Vista principal de configuración de AI Agents
     */
    public function index()
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();

        // Verificar si AI Agents están habilitados (toggle del módulo)
        $aiAgentsEnabled = VendorSettings::where('vendors__id', $vendorId)
            ->where('name', 'enable_ai_agents')
            ->first();

        $isEnabled = $aiAgentsEnabled && $aiAgentsEnabled->value === '1';

        // Obtener todos los agentes del vendor con sus relaciones
        $agents = AiAgent::with(['channels', 'tools'])->where('vendors__id', $vendorId)
            ->orderBy('is_active', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Si hay agentes, mostrar el más reciente (esté activo o no)
        // El estado se muestra en la vista con $activeAgent->is_active
        $activeAgent = $agents->first();

        // ============================================
        // VERIFICAR SI HAY DRAFTS PENDIENTES (NUEVA ESTRUCTURA)
        // ============================================
        $pendingDrafts = [];

        // Eliminar drafts viejos primero (más de 15 días)
        AiAgentDraft::deleteOldDrafts($vendorId);

        // Buscar TODOS los drafts activos del vendor
        $drafts = AiAgentDraft::getActiveDrafts($vendorId);

        foreach ($drafts as $draft) {
            // Calcular tiempo transcurrido
            $hoursOld = $draft->created_at->diffInHours(now());

            if ($hoursOld < 1) {
                $timeAgo = 'hace unos minutos';
            } elseif ($hoursOld < 24) {
                $timeAgo = 'hace ' . $hoursOld . ' ' . ($hoursOld === 1 ? 'hora' : 'horas');
            } else {
                $daysOld = floor($hoursOld / 24);
                $timeAgo = 'hace ' . $daysOld . ' ' . ($daysOld === 1 ? 'día' : 'días');
            }

            $pendingDrafts[] = [
                'id' => $draft->id,
                'industry' => $draft->industry_type ?? 'retail',
                'step' => $draft->current_step ?? 1,
                'agent_name' => $draft->name ?? '',
                'time_ago' => $timeAgo,
            ];
        }

        // Obtener industrias disponibles desde la configuración del sistema
        $systemAiConfigService = app(\App\Services\SystemAiConfigService::class);
        $availableIndustries = $systemAiConfigService->getAvailableIndustries();

        return view('vendor.settings.ai-agent-setup', [
            'vendorId' => $vendorId,
            'activeAgent' => $activeAgent,
            'isEnabled' => $isEnabled,
            'aiAgentsEnabled' => $aiAgentsEnabled,
            'agents' => $agents,
            'availableIndustries' => $availableIndustries,
            'pendingDrafts' => $pendingDrafts,  // ← Array de drafts
        ], [
            'compress_page' => false
        ]);
    }

    /**
     * Get all industry types (API)
     * Filtra solo las industrias activadas por el Super Admin
     */
    public function getIndustryTypes(): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            // Obtener industrias disponibles desde la configuración del sistema
            $systemAiConfigService = app(\App\Services\SystemAiConfigService::class);
            $availableIndustries = $systemAiConfigService->getAvailableIndustries();

            // Obtener industrias de la tabla IndustryType que estén activas
            $industryTypes = IndustryType::active()
                ->ordered()
                ->get()
                ->filter(function ($item) use ($availableIndustries) {
                    // Solo incluir si está en las industrias disponibles del sistema
                    return isset($availableIndustries[$item->name_key]);
                })
                ->map(function ($item) use ($availableIndustries) {
                    $config = $availableIndustries[$item->name_key] ?? [];
                    return [
                        'name_key' => $item->name_key,
                        'display_name' => $item->localizedName,
                        'icon' => $config['icon'] ?? $item->icon,
                        'is_active' => $config['is_active'] ?? true,
                        'sort_order' => $config['sort_order'] ?? 99,
                    ];
                })
                ->sortBy('sort_order')
                ->values();

            return response()->json([
                'success' => true,
                'data' => $industryTypes,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting industry types', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all role types available (API)
     * Filtra solo los roles activados por el Super Admin
     */
    public function getRoleTypes(): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            // Obtener roles disponibles desde la configuración del sistema
            $systemAiConfigService = app(\App\Services\SystemAiConfigService::class);
            $availableRoles = $systemAiConfigService->getAvailableRoles();

            // Formatear roles para la respuesta
            $roleTypes = collect($availableRoles)->map(function ($role, $key) {
                return [
                    'key' => $key,
                    'name' => $role['name'],
                    'description' => $role['description'],
                    'icon' => $role['icon'],
                    'color' => $role['color'],
                    'is_active' => $role['is_active'] ?? true,
                    'sort_order' => $role['sort_order'] ?? 99,
                ];
            })->sortBy('sort_order')->values();

            return response()->json([
                'success' => true,
                'data' => $roleTypes,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting role types', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all agents for the vendor (API)
     */
    public function getAgents(): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();
            $agents = AiAgent::where('vendors__id', $vendorId)
                ->orderBy('is_active', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $agents->map(function ($agent) {
                    return [
                        'id' => $agent->id,
                        'uid' => $agent->uid,
                        'name' => $agent->name,
                        'industry_type' => $agent->industry_type,
                        'industry_type_label' => $agent->industry_type_label,
                        'model' => $agent->model,
                        'provider' => $agent->provider,
                        'is_active' => $agent->is_active,
                        'status' => $agent->status,
                        'temperature' => $agent->temperature,
                        'max_tokens_per_request' => $agent->max_tokens_per_request,
                        'external_api_url' => $agent->external_api_url,
                        'has_external_api' => !empty($agent->external_api_url),
                        'enabled_tools' => $agent->enabled_tools,
                        'created_at' => $agent->created_at?->format('Y-m-d H:i:s'),
                    ];
                }),
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting AI agents', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a single agent by ID
     */
    public function getAgent($id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('id', $id)
                ->firstOrFail();

            // Get agent-specific tools (created in step 2)
            $agentTools = $agent->tools()->get();

            // Get agent-specific configurations
            $toolApis = $agent->tool_apis ?? [];
            $toolDescriptions = $agent->tool_descriptions ?? [];

            $toolsData = [];

            foreach ($agentTools as $tool) {
                $toolName = $tool->name;

                $toolsData[$toolName] = [
                    'id' => $tool->id,
                    'uid' => $tool->uid,
                    'name' => $toolName,
                    'display_name' => $tool->display_name,
                    'description' => $tool->description,
                    'user_description' => $tool->user_description ?? $toolDescriptions[$toolName] ?? null,
                    'tool_type' => $tool->tool_type,
                    'operation_type' => $tool->operation_type ?? 'read',
                    'is_active' => $tool->is_active ?? true,
                    'external_api_config' => $tool->external_api_config ?? [],
                    'external_api_url' => $tool->external_api_url ?? null,
                    'external_api_method' => $tool->external_api_method ?? 'GET',
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $agent->id,
                    'uid' => $agent->uid,
                    'name' => $agent->name,
                    'industry_type' => $agent->industry_type,
                    'industry_type_label' => $agent->industry_type_label,
                    'system_prompt' => $agent->system_prompt,
                    'tool_apis' => $toolApis,
                    'tool_descriptions' => $toolDescriptions,
                    'tools' => $toolsData,
                    'model' => $agent->model,
                    'provider' => $agent->provider,
                    'is_active' => $agent->is_active,
                    'status' => $agent->status,
                    'temperature' => $agent->temperature,
                    'max_tokens_per_request' => $agent->max_tokens_per_request,
                    'requests_per_minute' => $agent->requests_per_minute,
                    'external_api_url' => $agent->external_api_url,
                    'external_api_token' => $agent->external_api_token,
                    'enabled_tools' => $agent->enabled_tools,
                    'model_config' => $agent->model_config,
                    'created_at' => $agent->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $agent->updated_at?->format('Y-m-d H:i:s'),
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error getting AI agent', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a new AI Agent
     */
    public function store(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            Log::error('AI Agent Store - DEBUG', [
                'auth_user_id' => auth()->id(),
                'auth_username' => auth()->user()->username ?? null,
                'auth_vendor_id_column' => auth()->user()->vendors__id ?? null,
                'getVendorId_result' => $vendorId,
                'request_name' => $request->name,
            ]);

            // Demo mode check
            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            // Obtener opciones disponibles desde la configuración del sistema
            $systemAiConfigService = app(\App\Services\SystemAiConfigService::class);
            $availableIndustries = array_keys($systemAiConfigService->getAvailableIndustries());
            $availableRoles = array_keys($systemAiConfigService->getAvailableRoles());

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'industry_type' => 'required|in:' . implode(',', $availableIndustries),
                'system_prompt' => 'nullable|string|max:10000',
                'external_api_url' => 'nullable|url|max:500',
                'external_api_token' => 'nullable|string|max:500',
                'tool_apis' => 'nullable|array', // APIs de herramientas por industria
                'tool_descriptions' => 'nullable|array', // Descripciones personalizadas de herramientas
                'custom_tools' => 'nullable|array', // Herramientas personalizadas del draft
                'temperature' => 'nullable|integer|min:0|max:10',
                'max_tokens_per_request' => 'nullable|integer|min:100|max:32000',
                'model' => 'nullable|string|max:100',
                'provider' => 'nullable|in:deepseek,openai,anthropic,groq,custom',
                // New fields for specialized agents
                'role_type' => 'nullable|in:' . implode(',', $availableRoles),
                'custom_instructions_raw' => 'nullable|string|max:10000',
                'custom_instructions_optimized' => 'nullable|string|max:15000',
                'fallback_config' => 'nullable|array',
                'enabled_tools' => 'nullable|array', // Funciones nativas seleccionadas
                'prompt_layers_config' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                Log::warning('AI Agent validation failed', [
                    'errors' => $validator->errors()->toArray(),
                    'input' => $request->all(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            // Validar límites de suscripción
            $subscriptionService = app(\App\Services\AgentSubscriptionService::class);
            if (!$subscriptionService->canCreateAgent($vendorId)) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Your current plan allows only :max agent(s). Upgrade to Premium for unlimited agents.', ['max' => $subscriptionService->getMaxAgents($subscriptionService->getVendorPlan($vendorId))]),
                    'error_type' => 'subscription_limit',
                ], 403);
            }

            // Agents are created inactive, they activate when connected to a channel
            $roleType = $request->role_type ?? 'general';
            $industryType = $request->industry_type;

            // Build enabled_tools - use from request if provided, otherwise from fallback_config
            if ($request->has('enabled_tools') && is_array($request->enabled_tools)) {
                // Frontend envía las funciones seleccionadas directamente
                $enabledTools = $request->enabled_tools;

                // Build fallback_config from enabled_tools
                $fallbackConfig = $this->buildFallbackConfigFromEnabledTools($enabledTools, $roleType);
            } else {
                // Fallback: build from fallback_config (legacy)
                $fallbackConfig = $request->fallback_config ?? [
                    'quick_schedule' => false,
                    'quick_order' => false,
                    'internal_knowledge' => false,
                ];
                $enabledTools = $this->getEnabledToolsFromFallback($fallbackConfig, $industryType, $roleType);
            }

            $agent = AiAgent::create([
                'vendors__id' => $vendorId,
                'uid' => \YesSecurity::generateUid(),
                'name' => $request->name,
                'industry_type' => $industryType,
                'system_prompt' => $request->system_prompt,
                'external_api_url' => $request->external_api_url,
                'external_api_token' => $request->external_api_token,
                'tool_apis' => $request->tool_apis ?? [], // Guardar APIs de herramientas
                'model' => $request->model ?? 'deepseek-chat',
                'provider' => $request->provider ?? 'deepseek',
                'temperature' => $request->temperature ?? 7,
                'max_tokens_per_request' => $request->max_tokens_per_request ?? 4000,
                'requests_per_minute' => $request->requests_per_minute ?? 60,
                'is_active' => false, // Always inactive until connected to a channel
                'status' => 1,
                'is_template' => false,
                'enabled_tools' => $enabledTools,
                'model_config' => [
                    'temperature' => ($request->temperature ?? 7) / 10,
                    'max_tokens' => $request->max_tokens_per_request ?? 4000,
                ],
                // New fields for specialized agents
                'role_type' => $roleType,
                'custom_instructions_raw' => $request->custom_instructions_raw,
                'custom_instructions_optimized' => $request->custom_instructions_optimized,
                'fallback_config' => $fallbackConfig,
                'prompt_layers_config' => $request->prompt_layers_config,
                'optimization_version' => 0,
                // NOTA: Configuración del negocio ya NO se guarda aquí, se guarda en VENDOR
            ]);

            // 🔄 GUARDAR CONFIGURACIÓN DEL NEGOCIO EN VENDOR (no en agente)
            if ($request->has('business_description') || $request->has('business_hours') ||
                $request->has('business_location') || $request->has('payment_methods')) {

                \App\Models\Vendor::where('_id', $vendorId)->update([
                    'business_description' => $request->business_description ?? null,
                    'business_hours' => $request->business_hours ?? null,
                    'business_location' => $request->business_location ?? null,
                    'payment_methods' => $request->payment_methods ?? null,
                ]);

                Log::info('Business config updated for vendor', [
                    'vendor_id' => $vendorId,
                ]);
            }

            Log::info('AI Agent created', [
                'agent_id' => $agent->id,
                'vendor_id' => $vendorId,
                'name' => $agent->name,
            ]);

            // Save tool descriptions if provided
            if (!empty($request->tool_descriptions) && is_array($request->tool_descriptions)) {
                $this->syncToolDescriptions($agent, $request->tool_descriptions);
            }

            // 🔧 CREAR HERRAMIENTAS PERSONALIZADAS DEL DRAFT
            Log::info('[AGENT STORE] Verificando custom_tools...', [
                'has_custom_tools' => !empty($request->custom_tools),
                'custom_tools_count' => is_array($request->custom_tools) ? count($request->custom_tools) : 0,
                'custom_tools' => $request->custom_tools,
            ]);
            
            if (!empty($request->custom_tools) && is_array($request->custom_tools)) {
                Log::info('[AGENT STORE] Creando herramientas personalizadas...', [
                    'count' => count($request->custom_tools)
                ]);
                $this->createCustomToolsFromDraft($agent, $request->custom_tools);
            } else {
                Log::warning('[AGENT STORE] No hay custom_tools para crear');
            }

            Log::info('[AGENT STORE] Agente creado exitosamente', [
                'agent_id' => $agent->id,
                'name' => $agent->name,
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('AI Agent created successfully.'),
                'data' => [
                    'id' => $agent->id,
                    'uid' => $agent->uid,
                    'name' => $agent->name,
                ],
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating AI agent', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update an existing AI Agent
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            // Demo mode check
            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('id', $id)
                ->firstOrFail();

            // Obtener opciones disponibles desde la configuración del sistema
            $systemAiConfigService = app(\App\Services\SystemAiConfigService::class);
            $availableIndustries = array_keys($systemAiConfigService->getAvailableIndustries());
            $availableRoles = array_keys($systemAiConfigService->getAvailableRoles());

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255',
                'industry_type' => 'sometimes|required|in:' . implode(',', $availableIndustries),
                'system_prompt' => 'nullable|string|max:10000',
                'external_api_url' => 'nullable|url|max:500',
                'external_api_token' => 'nullable|string|max:500',
                'tool_apis' => 'nullable|array', // APIs de herramientas por industria
                'tool_descriptions' => 'nullable|array', // Descripciones personalizadas de herramientas
                'custom_tools' => 'nullable|array', // Herramientas personalizadas del draft
                'temperature' => 'nullable|integer|min:0|max:10',
                'max_tokens_per_request' => 'nullable|integer|min:100|max:32000',
                'model' => 'nullable|string|max:100',
                'provider' => 'nullable|in:deepseek,openai,anthropic,groq,custom',
                // New fields for specialized agents
                'role_type' => 'nullable|in:' . implode(',', $availableRoles),
                'custom_instructions_raw' => 'nullable|string|max:10000',
                'custom_instructions_optimized' => 'nullable|string|max:15000',
                'fallback_config' => 'nullable|array',
                'enabled_tools' => 'nullable|array', // Funciones nativas seleccionadas
                'prompt_layers_config' => 'nullable|array',
                // Configuración del negocio
                'business_description' => 'nullable|string|max:2000',
                'business_hours' => 'nullable|string|max:500',
                'business_location' => 'nullable|string|max:500',
                'payment_methods' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            // Note: is_active is now managed automatically when connecting/disconnecting channels
            // Manual activation/deactivation via update() is no longer allowed

            $updateData = [];
            $recalculateEnabledTools = false;
            $newIndustryType = $agent->industry_type;
            $newRoleType = $agent->role_type ?? 'general';
            $newFallbackConfig = $agent->fallback_config ?? [];

            if ($request->has('name')) {
                $updateData['name'] = $request->name;
            }
            if ($request->has('industry_type')) {
                $updateData['industry_type'] = $request->industry_type;
                $newIndustryType = $request->industry_type;
                $recalculateEnabledTools = true;
            }
            // Update enabled_tools if provided directly (from edit view or config view)
            if ($request->has('enabled_tools') && is_array($request->enabled_tools)) {
                $updateData['enabled_tools'] = $request->enabled_tools;
                $recalculateEnabledTools = false; // Don't recalculate if explicitly provided

                // Also update fallback_config to maintain consistency
                $updateData['fallback_config'] = $this->buildFallbackConfigFromEnabledTools(
                    $request->enabled_tools,
                    $newRoleType
                );
                $newFallbackConfig = $updateData['fallback_config'];
            }
            if ($request->has('system_prompt')) {
                $updateData['system_prompt'] = $request->system_prompt;
            }
            if ($request->has('external_api_url')) {
                $updateData['external_api_url'] = $request->external_api_url;
            }
            if ($request->has('external_api_token')) {
                $updateData['external_api_token'] = $request->external_api_token;
            }
            if ($request->has('tool_apis')) {
                $updateData['tool_apis'] = $request->tool_apis;
            }
            if ($request->has('temperature')) {
                $updateData['temperature'] = $request->temperature;
            }
            if ($request->has('max_tokens_per_request')) {
                $updateData['max_tokens_per_request'] = $request->max_tokens_per_request;
            }
            if ($request->has('model')) {
                $updateData['model'] = $request->model;
            }
            if ($request->has('provider')) {
                $updateData['provider'] = $request->provider;
            }

            // New fields for specialized agents
            if ($request->has('role_type')) {
                $updateData['role_type'] = $request->role_type;
                $newRoleType = $request->role_type;
                $recalculateEnabledTools = true;
            }
            if ($request->has('custom_instructions_raw')) {
                $updateData['custom_instructions_raw'] = $request->custom_instructions_raw;
            }
            if ($request->has('custom_instructions_optimized')) {
                $updateData['custom_instructions_optimized'] = $request->custom_instructions_optimized;
            }
            if ($request->has('fallback_config')) {
                $updateData['fallback_config'] = $request->fallback_config;
                $newFallbackConfig = $request->fallback_config;
                $recalculateEnabledTools = true;
            }
            if ($request->has('prompt_layers_config')) {
                $updateData['prompt_layers_config'] = $request->prompt_layers_config;
            }

            // Recalculate enabled_tools if industry_type, role_type, or fallback_config changed
            // AND enabled_tools was not explicitly provided
            if ($recalculateEnabledTools && !isset($updateData['enabled_tools'])) {
                $updateData['enabled_tools'] = $this->getEnabledToolsFromFallback(
                    $newFallbackConfig,
                    $newIndustryType,
                    $newRoleType
                );
            }

            // Update model_config
            $updateData['model_config'] = [
                'temperature' => ($request->temperature ?? $agent->temperature) / 10,
                'max_tokens' => $request->max_tokens_per_request ?? $agent->max_tokens_per_request,
            ];

            $agent->update($updateData);

            // Save tool descriptions if provided
            if ($request->has('tool_descriptions') && is_array($request->tool_descriptions)) {
                $this->syncToolDescriptions($agent, $request->tool_descriptions);
            }

            // 🔧 CREAR HERRAMIENTAS PERSONALIZADAS DEL DRAFT (si vienen en el update)
            if (!empty($request->custom_tools) && is_array($request->custom_tools)) {
                $this->createCustomToolsFromDraft($agent, $request->custom_tools);
            }

            Log::info('AI Agent updated', [
                'agent_id' => $agent->id,
                'vendor_id' => $vendorId,
                'updates' => array_keys($updateData),
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('AI Agent updated successfully.'),
                'data' => [
                    'id' => $agent->id,
                    'uid' => $agent->uid,
                    'name' => $agent->name,
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error updating AI agent', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 🔮 FASE 2: Upload and process knowledge base with AI
     *
     * Sube y procesa la base de conocimiento del agente usando IA.
     * La IA analiza, estructura y mejora la calidad del conocimiento.
     *
     * @param Request $request
     * @param string $uid UID del agente
     * @return JsonResponse
     */
    public function uploadKnowledgeBase(Request $request, string $uid): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();

            // Demo mode check
            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            // Validar request
            $validator = Validator::make($request->all(), [
                'knowledge_base' => 'required|string|max:50000',
                'process_with_ai' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            // Buscar el agente
            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('uid', $uid)
                ->firstOrFail();

            $rawKnowledge = $request->knowledge_base;
            $processWithAI = $request->get('process_with_ai', true);

            Log::info('🔮 FASE 2: Subiendo base de conocimiento', [
                'agent_id' => $agent->id,
                'agent_name' => $agent->name,
                'knowledge_length' => strlen($rawKnowledge),
                'process_with_ai' => $processWithAI,
            ]);

            // Guardar conocimiento crudo
            $agent->update([
                'knowledge_base_raw' => $rawKnowledge,
                'knowledge_version' => ($agent->knowledge_version ?? 0) + 1,
            ]);

            // Procesar con IA si está habilitado
            $aiProcessed = false;
            $structuredKnowledge = null;
            $warnings = [];
            $suggestions = [];

            if ($processWithAI) {
                try {
                    $knowledgeProcessor = app(\App\Services\AI\AIKnowledgeProcessorService::class);

                    // Procesar conocimiento con IA
                    $structuredKnowledge = $knowledgeProcessor->processKnowledge(
                        $rawKnowledge,
                        $agent->industry_type ?? 'retail'
                    );

                    // Generar resumen
                    $summary = $knowledgeProcessor->generateSummary($structuredKnowledge);

                    // Actualizar agente con conocimiento procesado
                    $agent->update([
                        'knowledge_base_structured' => $structuredKnowledge,
                        'knowledge_base_summary' => $summary,
                        'knowledge_quality_score' => $structuredKnowledge['quality_score'] ?? 0,
                        'knowledge_chunks_count' => count($structuredKnowledge['categories'] ?? []),
                        'knowledge_categories' => $structuredKnowledge['categories'] ?? [],
                        'knowledge_warnings' => $structuredKnowledge['warnings'] ?? [],
                        'knowledge_suggestions' => $structuredKnowledge['suggestions'] ?? [],
                        'knowledge_processed_at' => now(),
                        'knowledge_enabled' => true,
                    ]);

                    $warnings = $structuredKnowledge['warnings'] ?? [];
                    $suggestions = $structuredKnowledge['suggestions'] ?? [];
                    $aiProcessed = true;

                    Log::info('✅ Base de conocimiento procesada con IA', [
                        'agent_id' => $agent->id,
                        'quality_score' => $structuredKnowledge['quality_score'] ?? 0,
                        'categories_count' => count($structuredKnowledge['categories'] ?? []),
                        'warnings_count' => count($warnings),
                        'suggestions_count' => count($suggestions),
                    ]);

                } catch (\Exception $e) {
                    Log::error('❌ Error procesando base de conocimiento con IA', [
                        'agent_id' => $agent->id,
                        'error' => $e->getMessage(),
                    ]);

                    $warnings[] = 'No se pudo procesar la base de conocimiento con IA: ' . $e->getMessage();
                }
            }

            return response()->json([
                'success' => true,
                'message' => $aiProcessed
                    ? __tr('Knowledge base uploaded and processed with AI successfully.')
                    : __tr('Knowledge base uploaded successfully.'),
                'data' => [
                    'agent_id' => $agent->id,
                    'agent_uid' => $agent->uid,
                    'version' => $agent->knowledge_version,
                    'processed_with_ai' => $aiProcessed,
                    'quality_score' => $agent->knowledge_quality_score ?? 0,
                    'categories_count' => $agent->knowledge_chunks_count ?? 0,
                    'warnings' => $warnings,
                    'suggestions' => $suggestions,
                    'summary' => $agent->knowledge_base_summary ?? null,
                ],
            ], 201);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error uploading knowledge base', [
                'uid' => $uid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 🔮 FASE 2: Get knowledge base status
     *
     * Obtiene el estado actual de la base de conocimiento de un agente.
     *
     * @param Request $request
     * @param string $uid UID del agente
     * @return JsonResponse
     */
    public function getKnowledgeBaseStatus(Request $request, string $uid): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();

            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('uid', $uid)
                ->firstOrFail();

            $hasKnowledgeBase = !empty($agent->knowledge_base_raw);
            $isProcessedWithAI = !empty($agent->knowledge_base_structured);

            return response()->json([
                'success' => true,
                'data' => [
                    'has_knowledge_base' => $hasKnowledgeBase,
                    'is_processed_with_ai' => $isProcessedWithAI,
                    'version' => $agent->knowledge_version ?? 0,
                    'quality_score' => $agent->knowledge_quality_score ?? 0,
                    'chunks_count' => $agent->knowledge_chunks_count ?? 0,
                    'categories' => $agent->knowledge_categories ?? [],
                    'warnings_count' => count($agent->knowledge_warnings ?? []),
                    'suggestions_count' => count($agent->knowledge_suggestions ?? []),
                    'summary' => $agent->knowledge_base_summary,
                    'processed_at' => $agent->knowledge_processed_at?->toISOString(),
                    'enabled' => $agent->knowledge_enabled ?? true,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error getting knowledge base status', [
                'uid' => $uid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete an AI Agent
     */
    public function destroy($id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            // Demo mode check
            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('id', $id)
                ->firstOrFail();

            $agentName = $agent->name;
            $agent->delete();

            Log::info('AI Agent deleted', [
                'agent_id' => $id,
                'vendor_id' => $vendorId,
                'name' => $agentName,
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('AI Agent deleted successfully.'),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error deleting AI agent', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle agent active status
     */
    public function toggleActive($id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            // Demo mode check
            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('id', $id)
                ->firstOrFail();

            $newStatus = !$agent->is_active;

            // If activating, deactivate all others
            if ($newStatus) {
                AiAgent::where('vendors__id', $vendorId)
                    ->where('id', '!=', $id)
                    ->update(['is_active' => false]);
            }

            $agent->update(['is_active' => $newStatus]);

            Log::info('AI Agent status toggled', [
                'agent_id' => $id,
                'vendor_id' => $vendorId,
                'new_status' => $newStatus,
            ]);

            return response()->json([
                'success' => true,
                'message' => $newStatus
                    ? __tr('AI Agent activated successfully.')
                    : __tr('AI Agent deactivated successfully.'),
                'data' => [
                    'is_active' => $newStatus,
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error toggling AI agent status', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Test API connection for external API
     */
    public function testApiConnection(Request $request): JsonResponse
    {
        return $this->doTestConnection($request);
    }

    /**
     * Test API connection (alias for frontend)
     */
    public function testConnection(Request $request): JsonResponse
    {
        return $this->doTestConnection($request);
    }

    /**
     * Internal method to test API connection
     */
    protected function doTestConnection(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $type = $request->input('type', 'api');

            // Handle Google Sheets connection test
            if ($type === 'google_sheets') {
                return $this->testGoogleSheetsConnection($request);
            }

            // Handle external API connection test
            $validator = Validator::make($request->all(), [
                'url' => 'required|url',
                'token' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $url = $request->input('url');
            $token = $request->input('token');

            $httpClient = \Illuminate\Support\Facades\Http::timeout(10);

            if (!empty($token)) {
                $httpClient->withToken($token);
            }

            // Test with a simple GET request
            $testUrl = str_replace('{endpoint}', 'test', $url);
            $response = $httpClient->get($testUrl);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => __tr('Conexión exitosa! La API respondió correctamente.'),
                    'details' => __tr('Status: :status', ['status' => $response->status()]),
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => __tr('La API respondió con un error.'),
                    'details' => __tr('Status: :status', ['status' => $response->status()]),
                ], 400);
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('No se pudo conectar a la API. Verifica la URL.'),
                'details' => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            Log::error('Error testing API connection', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __tr('Error al probar la conexión.'),
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Test Google Sheets connection
     */
    protected function testGoogleSheetsConnection(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'spreadsheet_id' => 'required|string',
                'credentials' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $spreadsheetId = $request->input('spreadsheet_id');
            $credentials = $request->input('credentials');

            // Decode credentials JSON
            $credentialsArray = json_decode($credentials, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Las credenciales deben ser un JSON válido.'),
                ], 400);
            }

            // Check if GoogleSheetsService exists
            if (!class_exists(\App\Services\GoogleSheetsService::class)) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('El servicio de Google Sheets no está disponible. Instala las dependencias necesarias.'),
                ], 400);
            }

            // Test connection
            $sheetsService = new \App\Services\GoogleSheetsService($credentialsArray);
            $result = $sheetsService->testConnection($spreadsheetId);

            if ($result['success'] ?? false) {
                return response()->json([
                    'success' => true,
                    'message' => __tr('¡Conexión exitosa con Google Sheets!'),
                    'details' => __tr('Hoja: :sheet', ['sheet' => $result['spreadsheet_name'] ?? 'N/A']),
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['error'] ?? __tr('No se pudo conectar a Google Sheets.'),
                ], 400);
            }
        } catch (\Exception $e) {
            Log::error('Error testing Google Sheets connection', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __tr('Error al conectar con Google Sheets.'),
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Detect sheets and columns from a Google Sheets URL
     */
    public function detectSheets(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $validator = Validator::make($request->all(), [
                'url' => 'required|url',
                'credentials' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $url = $request->input('url');
            $credentials = $request->input('credentials');

            // Extract spreadsheet ID from URL
            $spreadsheetId = $this->extractSpreadsheetIdFromUrl($url);

            if (!$spreadsheetId) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('No se pudo extraer el Spreadsheet ID de la URL.'),
                ], 400);
            }

            // Decode credentials
            $credentialsArray = json_decode($credentials, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Las credenciales deben ser un JSON válido.'),
                ], 400);
            }

            // Get sheets info
            $sheetsService = new \App\Services\GoogleSheetsService($credentialsArray);
            $sheets = $sheetsService->getSpreadsheetSheets($spreadsheetId);

            if (empty($sheets)) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('No se pudieron detectar las hojas. Verifica que el Sheet esté compartido con el Service Account.'),
                ], 400);
            }

            // Get headers for each sheet
            $sheetsWithHeaders = [];
            foreach ($sheets as $sheet) {
                $headers = [];
                try {
                    $headers = $sheetsService->getHeaders($spreadsheetId, $sheet['title']);
                } catch (\Exception $e) {
                    // Sheet might be empty
                }

                $columnLetters = $sheetsService->getColumnLetters($sheet['column_count']);

                $sheetsWithHeaders[] = [
                    'title' => $sheet['title'],
                    'index' => $sheet['index'],
                    'row_count' => $sheet['row_count'],
                    'column_count' => $sheet['column_count'],
                    'columns' => $columnLetters,
                    'headers' => $headers,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'spreadsheet_id' => $spreadsheetId,
                    'sheets' => $sheetsWithHeaders,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error detecting sheets', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __tr('Error al detectar hojas:') . ' ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Extract spreadsheet ID from Google Sheets URL
     */
    protected function extractSpreadsheetIdFromUrl(string $url): ?string
    {
        if (preg_match('/\/d\/([a-zA-Z0-9-_]+)/', $url, $matches)) {
            return $matches[1];
        }
        return null;
    }

    /**
     * Test Google Sheets/Drive access with detailed diagnostics
     * This endpoint helps identify configuration issues before attempting sheet detection
     */
    public function testGsAccess(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $validator = Validator::make($request->all(), [
                'credentials' => 'required|string',
                'url' => 'nullable|url',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $credentials = $request->input('credentials');
            $url = $request->input('url');

            // Decode credentials
            $credentialsArray = json_decode($credentials, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Las credenciales deben ser un JSON válido.'),
                ], 400);
            }

            // Extract spreadsheet ID from URL if provided
            $spreadsheetId = null;
            if ($url) {
                $spreadsheetId = $this->extractSpreadsheetIdFromUrl($url);
                if (!$spreadsheetId) {
                    return response()->json([
                        'success' => false,
                        'message' => __tr('No se pudo extraer el Spreadsheet ID de la URL.'),
                    ], 400);
                }
            }

            // Test access using GoogleSheetsService
            $sheetsService = new \App\Services\GoogleSheetsService($credentialsArray);
            $testResults = $sheetsService->testAccess($spreadsheetId);

            return response()->json([
                'success' => $testResults['success'],
                'data' => $testResults,
            ]);

        } catch (\Exception $e) {
            Log::error('Error testing Google Sheets access', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __tr('Error al probar acceso:') . ' ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get available tools for an industry type
     */
    public function getIndustryTools($industryType): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $industryToolService = app(\App\Services\IndustryToolService::class);
            $tools = $industryToolService->getToolsForIndustry($industryType);

            return response()->json([
                'success' => true,
                'data' => $tools,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting industry tools', [
                'industry_type' => $industryType,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get default tools for an industry type
     */
    protected function getDefaultToolsForIndustry(string $industryType): array
    {
        $toolsMap = [
            'pharmacy' => ['consultar_stock', 'consultar_precio', 'buscar_producto'],
            'clinic' => ['agendar_turno', 'consultar_disponibilidad', 'buscar_especialista'],
            'retail' => ['consultar_stock', 'consultar_precio', 'buscar_producto'],
            'distribuidora' => ['consultar_stock', 'consultar_precio', 'buscar_producto'],
            'restaurant' => ['consultar_menu', 'hacer_reserva', 'consultar_disponibilidad'],
            'logistics' => ['rastrear_envio', 'consultar_estados', 'calcular_envio'],
            'services' => ['agendar_cita', 'consultar_disponibilidad', 'consultar_servicios'],
            'custom' => [],
        ];

        return $toolsMap[$industryType] ?? [];
    }

    /**
     * Get enabled tools from fallback_config based on industry and role
     * Maps the generic checkboxes (appointments, products, orders, customers)
     * to specific tool functions based on the agent's industry and role
     *
     * @param array|null $fallbackConfig
     * @param string $industryType
     * @param string $roleType
     * @return array
     */
    protected function getEnabledToolsFromFallback(?array $fallbackConfig, string $industryType, string $roleType): array
    {
        if (empty($fallbackConfig)) {
            return [];
        }

        $enabledTools = [];

        // Get available roles and their tools from system configuration
        $systemAiConfigService = app(\App\Services\SystemAiConfigService::class);
        $availableRoles = $systemAiConfigService->getAvailableRoles();
        $roleTools = $availableRoles[$roleType]['tools'] ?? [];

        // Map fallback_config keys to tool groups
        $fallbackToToolGroup = [
            'appointments' => 'citas',
            'products' => 'productos',
            'orders' => 'pedidos',
            'customers' => 'clientes',
        ];

        // Build enabled_tools from selected checkboxes
        foreach ($fallbackConfig as $fallbackKey => $isEnabled) {
            if (!$isEnabled) {
                continue;
            }

            $toolGroupKey = $fallbackToToolGroup[$fallbackKey] ?? null;
            if (!$toolGroupKey || !isset($roleTools[$toolGroupKey])) {
                continue;
            }

            // Add all functions from this tool group
            $toolGroup = $roleTools[$toolGroupKey];
            foreach ($toolGroup['functions'] ?? [] as $functionKey => $functionData) {
                $enabledTools[] = $functionKey;
            }
        }

        return $enabledTools;
    }

    /**
     * Build fallback_config from enabled_tools
     * Maps individual functions back to their groups
     *
     * @param array $enabledTools
     * @param string $roleType
     * @return array
     */
    protected function buildFallbackConfigFromEnabledTools(array $enabledTools, string $roleType): array
    {
        $fallbackConfig = [
            'appointments' => 0,
            'products' => 0,
            'orders' => 0,
            'customers' => 0,
        ];

        // Get available roles and their tools from system configuration
        $systemAiConfigService = app(\App\Services\SystemAiConfigService::class);
        $availableRoles = $systemAiConfigService->getAvailableRoles();
        $roleTools = $availableRoles[$roleType]['tools'] ?? [];

        // Map tool groups to fallback keys
        $groupToFallback = [
            'citas' => 'appointments',
            'productos' => 'products',
            'pedidos' => 'orders',
            'clientes' => 'customers',
        ];

        // Check which groups have at least one enabled function
        foreach ($roleTools as $groupKey => $groupData) {
            $functions = $groupData['functions'] ?? [];
            $fallbackKey = $groupToFallback[$groupKey] ?? null;

            if (!$fallbackKey) {
                continue;
            }

            // Check if any function from this group is enabled
            foreach ($functions as $functionKey => $functionData) {
                if (in_array($functionKey, $enabledTools)) {
                    $fallbackConfig[$fallbackKey] = 1;
                    break; // At least one function is enabled, mark group as enabled
                }
            }
        }

        return $fallbackConfig;
    }

    /**
     * Sync tool descriptions with agent's tool_descriptions field
     * Since tools are global, we store agent-specific descriptions in the agent itself
     *
     * @param AiAgent $agent
     * @param array $toolDescriptions Array of tool_name => description
     * @return void
     */
    protected function syncToolDescriptions(AiAgent $agent, array $toolDescriptions): void
    {
        // Merge with existing descriptions
        $existingDescriptions = $agent->tool_descriptions ?? [];
        $mergedDescriptions = array_merge($existingDescriptions, $toolDescriptions);

        // Filter out empty descriptions
        $finalDescriptions = array_filter($mergedDescriptions, function ($desc) {
            return !empty($desc) && is_string($desc);
        });

        $agent->update([
            'tool_descriptions' => $finalDescriptions,
        ]);

        Log::info('Tool descriptions synced', [
            'agent_id' => $agent->id,
            'descriptions_count' => count($finalDescriptions),
        ]);
    }

    public function validateImport(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $validator = Validator::make($request->all(), [
                'agent_json' => 'required|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $importService = app(AgentImportService::class);
            $jsonString = json_encode($request->agent_json);
            $result = $importService->validateAgentJson($jsonString);

            return response()->json($result);
        } catch (\Exception $e) {
            Log::error('Error validating agent import', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function import(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'agent_json' => 'required|array',
                'data_sources' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $importService = app(AgentImportService::class);
            $result = $importService->importAgent(
                $request->agent_json,
                $vendorId,
                $request->data_sources ?? []
            );

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => __tr('AI Agent imported successfully.'),
                    'data' => [
                        'id' => $result['agent_id'],
                        'uid' => $result['agent_uid'],
                        'name' => $result['name'],
                    ],
                ], 201);
            }

            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? __tr('Error importing agent.'),
            ], 500);
        } catch (\Exception $e) {
            Log::error('Error importing AI agent', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function export($id)
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('id', $id)
                ->firstOrFail();

            $storageService = app(AgentJsonStorageService::class);
            $jsonFile = $storageService->readAgentJson((string) $vendorId, $agent->uid);

            if (!$jsonFile) {
                $jsonFile = $this->prepareAgentExport($agent);
            }

            $cleanJson = $storageService->prepareExportData($jsonFile);
            $exportData = json_encode($cleanJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            return response($exportData, 200, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="agent_' . $agent->uid . '.json"',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error exporting AI agent', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getVersions($id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('id', $id)
                ->firstOrFail();

            $storageService = app(AgentJsonStorageService::class);
            $versions = $storageService->listVersions((string) $vendorId, $agent->uid);

            return response()->json([
                'success' => true,
                'data' => $versions,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function restoreVersion($id, $version): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('id', $id)
                ->firstOrFail();

            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $storageService = app(AgentJsonStorageService::class);
            $versionData = $storageService->getVersion((string) $vendorId, $agent->uid, $version);

            if (!$versionData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Version not found',
                ], 404);
            }

            $importService = app(AgentImportService::class);
            $result = $importService->importAgent($versionData, $vendorId, []);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => __tr('Agent version restored successfully.'),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? __tr('Error restoring version.'),
            ], 500);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    protected function prepareAgentExport(AiAgent $agent): array
    {
        return [
            'meta' => [
                'schema_version' => '2.0',
                'agent_uid' => $agent->uid,
                'name' => $agent->name,
                'description' => '',
                'category' => $agent->industry_type,
                'tags' => [],
                'language' => 'es',
                'created_by' => 'user',
                'version' => '1.0.0',
            ],
            'agent_config' => [
                'personality' => [
                    'name' => $agent->name,
                    'tone' => 'professional',
                    'greeting_message' => '',
                    'default_system_prompt' => $agent->system_prompt ?? '',
                    'fallback_message' => '',
                    'handoff_to_human' => [
                        'enabled' => true,
                        'trigger_keywords' => ['hablar con humano'],
                        'message' => '',
                    ],
                ],
                'ai_model' => [
                    'provider' => $agent->provider ?? 'deepseek',
                    'model' => $agent->model ?? 'deepseek-chat',
                    'temperature' => $agent->temperature / 10,
                    'max_tokens' => $agent->max_tokens_per_request ?? 4000,
                    'response_format' => 'text',
                ],
            ],
            'supported_channels' => [
                [
                    'channel_type' => 'whatsapp',
                    'enabled' => true,
                    'config' => [
                        'requires_webhook' => true,
                        'message_types' => ['text', 'image', 'audio', 'document'],
                    ],
                ],
            ],
            'tools' => [],
        ];
    }

    /**
     * 🔧 Crear herramientas personalizadas desde el draft
     * Este método se llama cuando se genera el agente y el draft tiene herramientas personalizadas
     */
    protected function createCustomToolsFromDraft(AiAgent $agent, array $customTools): void
    {
        Log::info('[CREATE TOOLS] Iniciando creación de herramientas desde draft', [
            'agent_id' => $agent->id,
            'agent_name' => $agent->name,
            'tools_count' => count($customTools),
            'tools_data' => $customTools,
        ]);

        if (empty($customTools)) {
            Log::warning('[CREATE TOOLS] No hay herramientas para crear');
            return;
        }

        $createdCount = 0;
        $skippedCount = 0;
        $errorCount = 0;

        foreach ($customTools as $index => $toolData) {
            try {
                Log::info("[CREATE TOOLS] Procesando herramienta #{$index}", [
                    'tool_name' => $toolData['name'] ?? 'unnamed',
                    'tool_type' => $toolData['tool_type'] ?? 'unknown',
                ]);

                // Saltar si ya existe una herramienta con este nombre para este agente
                $existingTool = AiAgentTool::where('ai_agents__id', $agent->id)
                    ->where('name', $toolData['name'])
                    ->first();

                if ($existingTool) {
                    Log::info("[CREATE TOOLS] Herramienta ya existe, saltando", [
                        'tool_name' => $toolData['name'],
                        'agent_id' => $agent->id,
                    ]);
                    $skippedCount++;
                    continue;
                }

                // Preparar external_api_config según el tipo de herramienta
                $externalApiConfig = [];
                if ($toolData['tool_type'] === 'google_sheets') {
                    $externalApiConfig = [
                        'gs_enabled' => '1',
                        'spreadsheet_id' => $toolData['spreadsheet_id'] ?? '',
                        'sheet_name' => $toolData['sheet_name'] ?? '',
                        'credentials' => $toolData['credentials'] ?? '',
                        'search_column' => $toolData['search_column'] ?? 'A',
                    ];
                } elseif ($toolData['tool_type'] === 'excel_local') {
                    $externalApiConfig = [
                        'excel_enabled' => '1',
                        'excel_file_uid' => $toolData['excel_file_uid'] ?? '',
                        'excel_file_name' => $toolData['excel_file_name'] ?? '',
                        'search_column' => $toolData['search_column'] ?? 'A',
                    ];
                } elseif ($toolData['tool_type'] === 'external_api') {
                    $externalApiConfig = [
                        'api_enabled' => '1',
                        'url' => $toolData['external_api_url'] ?? '',
                        'method' => $toolData['external_api_method'] ?? 'GET',
                        'headers' => $toolData['external_api_headers'] ?? [],
                    ];
                }

                Log::info("[CREATE TOOLS] Creando herramienta en BD", [
                    'tool_name' => $toolData['name'],
                    'agent_id' => $agent->id,
                ]);

                $tool = AiAgentTool::create([
                    'ai_agents__id' => $agent->id,
                    'uid' => \YesSecurity::generateUid(),
                    'name' => $toolData['name'],
                    'display_name' => $toolData['display_name'] ?? $toolData['name'],
                    'description' => $toolData['description'] ?? '',
                    'user_description' => $toolData['user_description'] ?? null,
                    'tool_type' => $toolData['tool_type'] ?? 'external_api',
                    'operation_type' => $toolData['operation_type'] ?? 'read',
                    'external_api_url' => $toolData['external_api_url'] ?? null,
                    'external_api_method' => $toolData['external_api_method'] ?? 'GET',
                    'external_api_headers' => $toolData['external_api_headers'] ?? [],
                    'external_api_config' => $externalApiConfig,
                    'parameters_schema' => $toolData['parameters_schema'] ?? [],
                    'custom_fields' => $toolData['custom_fields'] ?? [],
                    'is_active' => true,
                    'status' => 1,
                ]);

                $createdCount++;
                Log::info("[CREATE TOOLS] ✅ Herramienta creada exitosamente", [
                    'tool_id' => $tool->id,
                    'tool_name' => $tool->name,
                    'agent_id' => $agent->id,
                ]);

            } catch (\Exception $e) {
                $errorCount++;
                Log::error("[CREATE TOOLS] ❌ Error creando herramienta", [
                    'tool_name' => $toolData['name'] ?? 'unknown',
                    'agent_id' => $agent->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        // Actualizar enabled_tools del agente
        $enabledTools = array_map(function ($tool) {
            return $tool['name'];
        }, $customTools);

        $agent->update([
            'enabled_tools' => $enabledTools,
        ]);

        Log::info('[CREATE TOOLS] 📋 Resumen final', [
            'agent_id' => $agent->id,
            'total_recibidas' => count($customTools),
            'creadas' => $createdCount,
            'saltadas' => $skippedCount,
            'errores' => $errorCount,
        ]);
    }

    public function getChannels(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $agent = AiAgent::where('vendors__id', getVendorId())->findOrFail($id);
            $channels = $agent->channels;

            $availableChannels = [
                [
                    'type' => 'whatsapp',
                    'name' => 'WhatsApp',
                    'icon' => 'fab fa-whatsapp',
                    'color' => '#25D366',
                ],
                [
                    'type' => 'instagram',
                    'name' => 'Instagram',
                    'icon' => 'fab fa-instagram',
                    'color' => '#E1306C',
                ],
                [
                    'type' => 'messenger',
                    'name' => 'Facebook Messenger',
                    'icon' => 'fab fa-facebook-messenger',
                    'color' => '#0084FF',
                ],
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'connected_channels' => $channels->map(function ($channel) {
                        return [
                            'id' => $channel->id,
                            'type' => $channel->channel_type,
                            'type_label' => $channel->channel_type_label,
                            'is_active' => $channel->is_active,
                            'connection_status' => $channel->connection_status,
                            'connection_status_label' => $channel->connection_status_label,
                            'last_message_at' => $channel->last_message_at?->format('Y-m-d H:i:s'),
                            'last_webhook_at' => $channel->last_webhook_at?->format('Y-m-d H:i:s'),
                            'connected_at' => $channel->connected_at?->format('Y-m-d H:i:s'),
                        ];
                    }),
                    'available_channels' => $availableChannels,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting agent channels', [
                'agent_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function connectChannel(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)->findOrFail($id);

            $validator = Validator::make($request->all(), [
                'channel_type' => 'required|in:whatsapp,instagram,messenger',
                'access_token' => 'required|string',
                'platform_config' => 'nullable|array',
                'webhook_url' => 'nullable|string|max:500',
                'webhook_secret' => 'nullable|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            // Validar límites de suscripción
            $subscriptionService = app(\App\Services\AgentSubscriptionService::class);
            if (!$subscriptionService->canAddChannel($vendorId)) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Your current plan allows only :max channel(s). Upgrade to Premium for unlimited channels.', ['max' => $subscriptionService->getMaxChannels($subscriptionService->getVendorPlan($vendorId))]),
                    'error_type' => 'subscription_limit',
                ], 403);
            }

            // Obtener el identificador del canal según el tipo
            $channelIdentifier = null;
            $identifierColumn = match ($request->channel_type) {
                'whatsapp' => 'phone_number_id',
                'instagram' => 'instagram_account_id',
                'messenger' => 'page_id',
                default => null,
            };

            if ($identifierColumn && isset($request->platform_config[$identifierColumn])) {
                $channelIdentifier = $request->platform_config[$identifierColumn];

                // Verificar que el canal no esté en uso por otro agente
                $channelInUse = $subscriptionService->isChannelInUse($vendorId, $request->channel_type, $channelIdentifier, $agent->id);
                if ($channelInUse['in_use']) {
                    return response()->json([
                        'success' => false,
                        'message' => __tr('This channel is already connected to agent ":agent".', ['agent' => $channelInUse['agent_name']]),
                        'error_type' => 'channel_in_use',
                        'agent_id' => $channelInUse['agent_id'],
                    ], 422);
                }
            }

            $channelData = [
                'access_token' => $request->access_token,
                'platform_config' => $request->platform_config ?? [],
                'webhook_url' => $request->webhook_url,
                'webhook_secret' => $request->webhook_secret,
                'is_active' => true,
                'connection_status' => 'connected',
                'connected_at' => now(),
            ];

            // Agregar el identificador del canal
            if ($identifierColumn && $channelIdentifier) {
                $channelData[$identifierColumn] = $channelIdentifier;
            }

            $channel = AiAgentChannel::updateOrCreate(
                [
                    'ai_agents__id' => $agent->id,
                    'channel_type' => $request->channel_type,
                ],
                $channelData
            );

            // Activar el agente al conectar su primer canal
            $agent->update(['is_active' => true]);

            Log::info('Channel connected', [
                'agent_id' => $agent->id,
                'channel_type' => $request->channel_type,
                'channel_identifier' => $channelIdentifier,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Channel connected successfully',
                'data' => [
                    'id' => $channel->id,
                    'type' => $channel->channel_type,
                    'connection_status' => $channel->connection_status,
                    'agent_activated' => true,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error connecting channel', [
                'agent_id' => $id,
                'channel_type' => $request->channel_type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function disconnectChannel(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $agent = AiAgent::where('vendors__id', getVendorId())->findOrFail($id);
            $channelType = $request->channel_type;

            $channel = $agent->channels()->where('channel_type', $channelType)->first();

            if (!$channel) {
                return response()->json([
                    'success' => false,
                    'error' => 'Channel not found',
                ], 404);
            }

            $channel->markAsDisconnected();

            // Desactivar el agente si no tiene más canales activos
            $activeChannelsCount = $agent->channels()->where('is_active', true)->count();
            if ($activeChannelsCount === 0) {
                $agent->update(['is_active' => false]);
            }

            Log::info('Channel disconnected', [
                'agent_id' => $agent->id,
                'channel_type' => $channelType,
                'agent_deactivated' => $activeChannelsCount === 0,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Channel disconnected successfully',
                'data' => [
                    'agent_deactivated' => $activeChannelsCount === 0,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error disconnecting channel', [
                'agent_id' => $id,
                'channel_type' => $request->channel_type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function testChannel(Request $request, $id, $channel): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $agent = AiAgent::where('vendors__id', getVendorId())->findOrFail($id);
            $channelModel = $agent->channels()->where('channel_type', $channel)->first();

            if (!$channelModel) {
                return response()->json([
                    'success' => false,
                    'error' => 'Channel not found',
                ], 404);
            }

            $result = match ($channel) {
                'whatsapp' => $this->testWhatsAppChannel($channelModel),
                'instagram' => $this->testInstagramChannel($channelModel),
                'messenger' => $this->testMessengerChannel($channelModel),
                default => [
                    'success' => false,
                    'error' => 'Unknown channel type',
                ],
            };

            if ($result['success']) {
                $channelModel->update(['connection_status' => 'connected']);
            } else {
                $channelModel->markAsError($result['error'] ?? 'Connection test failed');
            }

            return response()->json($result);
        } catch (\Exception $e) {
            Log::error('Error testing channel', [
                'agent_id' => $id,
                'channel' => $channel,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    protected function testWhatsAppChannel(AiAgentChannel $channel): array
    {
        try {
            $config = $channel->platform_config ?? [];
            $phoneId = $config['phone_number_id'] ?? null;

            if (!$phoneId) {
                return [
                    'success' => false,
                    'error' => 'Phone number ID not configured',
                ];
            }

            $url = "https://graph.facebook.com/v18.0/{$phoneId}";
            $response = \Illuminate\Support\Facades\Http::withToken($channel->access_token)->get($url);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'WhatsApp connection test successful',
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => 'WhatsApp connection test failed',
                'status_code' => $response->status(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function testInstagramChannel(AiAgentChannel $channel): array
    {
        try {
            $config = $channel->platform_config ?? [];
            $businessAccountId = $config['business_account_id'] ?? null;

            if (!$businessAccountId) {
                return [
                    'success' => false,
                    'error' => 'Business account ID not configured',
                ];
            }

            $url = "https://graph.facebook.com/v18.0/{$businessAccountId}";
            $response = \Illuminate\Support\Facades\Http::withToken($channel->access_token)->get($url);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Instagram connection test successful',
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => 'Instagram connection test failed',
                'status_code' => $response->status(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function testMessengerChannel(AiAgentChannel $channel): array
    {
        try {
            $config = $channel->platform_config ?? [];
            $pageId = $config['page_id'] ?? null;

            if (!$pageId) {
                return [
                    'success' => false,
                    'error' => 'Page ID not configured',
                ];
            }

            $url = "https://graph.facebook.com/v18.0/{$pageId}";
            $response = \Illuminate\Support\Facades\Http::withToken($channel->access_token)->get($url);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Messenger connection test successful',
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => 'Messenger connection test failed',
                'status_code' => $response->status(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Upload and process an Excel file
     * Converts Excel to JSON and stores it for fast querying
     */
    public function uploadExcel(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'excel_file' => 'required|file|mimes:xlsx,xls|max:10240', // Max 10MB
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $file = $request->file('excel_file');

            // Process the Excel file
            $excelProcessor = app(ExcelProcessorService::class);
            $data = $excelProcessor->processExcelFile($file, $vendorId);

            // Validate Excel structure
            $validation = $excelProcessor->validateExcelStructure($data);

            if (!$validation['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Invalid Excel structure.'),
                    'errors' => $validation['errors'],
                ], 400);
            }

            // Save Excel data as JSON
            $excelFile = $excelProcessor->saveExcelData(
                $data,
                $vendorId,
                $file->getClientOriginalName()
            );

            Log::info('Excel file uploaded', [
                'vendor_id' => $vendorId,
                'excel_file_id' => $excelFile->id,
                'file_name' => $excelFile->file_name,
                'row_count' => $excelFile->row_count,
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('Excel file uploaded successfully.'),
                'data' => [
                    'id' => $excelFile->id,
                    'uid' => $excelFile->uid,
                    'file_name' => $excelFile->file_name,
                    'sheet_name' => $excelFile->sheet_name,
                    'row_count' => $excelFile->row_count,
                    'column_count' => $excelFile->column_count,
                    'headers' => $excelFile->headers,
                    'warnings' => $validation['warnings'] ?? [],
                ],
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error uploading Excel file', [
                'vendor_id' => getVendorId(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all Excel files for the vendor
     */
    public function getExcelFiles(): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            // Verificar si la tabla existe para evitar errores
            if (!\Schema::hasTable('vendor_excel_files')) {
                Log::warning('vendor_excel_files table does not exist yet');
                return response()->json([
                    'success' => true,
                    'data' => [],
                ]);
            }

            $excelFiles = VendorExcelFile::where('vendors__id', $vendorId)
                ->active()
                ->orderBy('last_used_at', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $excelFiles->map(function ($file) {
                    return [
                        'id' => $file->id,
                        'uid' => $file->uid,
                        'file_name' => $file->file_name,
                        'sheet_name' => $file->sheet_name,
                        'row_count' => $file->row_count,
                        'column_count' => $file->column_count,
                        'file_size' => $file->file_size,
                        'headers' => $file->headers,
                        'created_at' => $file->created_at->format('Y-m-d H:i:s'),
                        'last_used_at' => $file->last_used_at?->format('Y-m-d H:i:s'),
                    ];
                }),
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting Excel files', [
                'vendor_id' => getVendorId(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Devolver success: true con data vacía en lugar de error
            // para no romper la vista
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }
    }

    /**
     * Get a single Excel file by UID
     */
    public function getExcelFile($uid): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();
            $excelFile = VendorExcelFile::where('uid', $uid)
                ->where('vendors__id', $vendorId)
                ->active()
                ->firstOrFail();

            // Get actual data from JSON
            $data = $excelFile->data;

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $excelFile->id,
                    'uid' => $excelFile->uid,
                    'file_name' => $excelFile->file_name,
                    'sheet_name' => $excelFile->sheet_name,
                    'row_count' => $excelFile->row_count,
                    'column_count' => $excelFile->column_count,
                    'file_size' => $excelFile->file_size,
                    'headers' => $excelFile->headers,
                    'data_mapping' => $excelFile->data_mapping,
                    'preview_rows' => array_slice($data['rows'] ?? [], 0, 10), // First 10 rows
                    'created_at' => $excelFile->created_at->format('Y-m-d H:i:s'),
                    'last_used_at' => $excelFile->last_used_at?->format('Y-m-d H:i:s'),
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('Excel file not found.'),
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error getting Excel file', [
                'uid' => $uid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete an Excel file
     */
    public function deleteExcel($uid): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $excelFile = VendorExcelFile::where('uid', $uid)
                ->where('vendors__id', $vendorId)
                ->firstOrFail();

            $fileName = $excelFile->file_name;

            // Delete using ExcelProcessorService
            $excelProcessor = app(ExcelProcessorService::class);
            $excelProcessor->deleteExcelFile($uid, $vendorId);

            Log::info('Excel file deleted', [
                'vendor_id' => $vendorId,
                'uid' => $uid,
                'file_name' => $fileName,
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('Excel file deleted successfully.'),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('Excel file not found.'),
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error deleting Excel file', [
                'uid' => $uid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update an Excel file with a new version
     */
    public function updateExcel(Request $request, $uid): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'excel_file' => 'required|file|mimes:xlsx,xls|max:10240',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $file = $request->file('excel_file');

            // Update using ExcelProcessorService
            $excelProcessor = app(ExcelProcessorService::class);
            $updatedFile = $excelProcessor->updateExcelFile($uid, $file, $vendorId);

            Log::info('Excel file updated', [
                'vendor_id' => $vendorId,
                'uid' => $uid,
                'new_file_name' => $file->getClientOriginalName(),
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('Excel file updated successfully.'),
                'data' => [
                    'id' => $updatedFile->id,
                    'uid' => $updatedFile->uid,
                    'file_name' => $updatedFile->file_name,
                    'row_count' => $updatedFile->row_count,
                    'column_count' => $updatedFile->column_count,
                    'headers' => $updatedFile->headers,
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('Excel file not found.'),
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error updating Excel file', [
                'uid' => $uid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get agent tools with their descriptions
     */
    public function getAgentTools($agentId): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('id', $agentId)
                ->firstOrFail();

            $tools = $agent->tools()->get();

            return response()->json([
                'success' => true,
                'data' => $tools->map(function ($tool) {
                    return [
                        'id' => $tool->id,
                        'uid' => $tool->uid,
                        'name' => $tool->name,
                        'display_name' => $tool->display_name,
                        'description' => $tool->description,
                        'user_description' => $tool->user_description,
                        'tool_type' => $tool->tool_type,
                        'tool_type_label' => $tool->tool_type_label,
                        'operation_type' => $tool->operation_type,
                        'operation_type_label' => $tool->operation_type_label,
                        'is_active' => $tool->is_active,
                        'status' => $tool->status,
                    ];
                }),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('Agent not found.'),
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error getting agent tools', [
                'agent_id' => $agentId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update tool's user description
     */
    public function updateToolDescription(Request $request, $toolId): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $tool = AiAgentTool::whereHas('agent', function ($query) use ($vendorId) {
                $query->where('vendors__id', $vendorId);
            })->where('id', $toolId)->firstOrFail();

            $validator = Validator::make($request->all(), [
                'user_description' => 'nullable|string|max:2000',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $tool->update([
                'user_description' => $request->input('user_description'),
            ]);

            Log::info('Tool description updated', [
                'tool_id' => $toolId,
                'vendor_id' => $vendorId,
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('Tool description updated successfully.'),
                'data' => [
                    'id' => $tool->id,
                    'user_description' => $tool->user_description,
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('Tool not found.'),
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error updating tool description', [
                'tool_id' => $toolId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get suggested descriptions for a given industry type
     */
    public function getSuggestedDescriptions($industryType): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $toolContextService = app(\App\Services\ToolContextService::class);
            $suggestions = $toolContextService->getSuggestedDescriptions($industryType);

            return response()->json([
                'success' => true,
                'data' => $suggestions,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting suggested descriptions', [
                'industry_type' => $industryType,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate data source compatibility with tool's operation type
     */
    public function validateDataSource(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $validator = Validator::make($request->all(), [
                'data_source' => 'required|in:excel_local,google_sheets,external_api,database_query',
                'operation_type' => 'required|in:read,write,both',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $toolContextService = app(\App\Services\ToolContextService::class);
            $toolContextService->validateDataSourceForTool(
                $request->data_source,
                $request->operation_type
            );

            return response()->json([
                'success' => true,
                'message' => __tr('Data source is compatible.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Search in an Excel file
     */
    public function searchExcel(Request $request, $uid): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            $validator = Validator::make($request->all(), [
                'query' => 'required|string|max:255',
                'search_column' => 'required|string|max:50',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $excelProcessor = app(ExcelProcessorService::class);
            $results = $excelProcessor->searchInExcel(
                $uid,
                $request->query,
                $request->search_column,
                $vendorId
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'results' => $results,
                    'count' => count($results),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error searching Excel', [
                'uid' => $uid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create a custom tool for an agent
     */
    public function createCustomTool(Request $request, $agentId): JsonResponse
    {
        // LOG INICIAL: Entrada al método
        Log::info('=== CREATE CUSTOM TOOL START ===', [
            'agentId_param' => $agentId,
            'request_data' => $request->except(['data_source_config.credentials']), // No loggear credenciales
        ]);

        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            Log::info('Vendor ID obtenido', [
                'vendorId' => $vendorId,
                'agentId_param' => $agentId,
            ]);

            if (isDemo() and isDemoVendorAccount()) {
                Log::warning('Demo account - tool creation disabled');
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $agent = AiAgent::where('vendors__id', $vendorId)
                ->where('id', $agentId)
                ->firstOrFail();

            Log::info('Agente encontrado y verificado', [
                'agent_id' => $agent->id,
                'agent_name' => $agent->name,
                'agent_vendor_id' => $agent->vendors__id,
                'vendorId' => $vendorId,
                'agentId_param' => $agentId,
            ]);

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:100|unique:ai_agent_tools,name,NULL,id,ai_agents__id,' . $agentId,
                'display_name' => 'required|string|max:255',
                'description' => 'required|string|max:1000',
                'user_description' => 'nullable|string|max:2000',
                'tool_type' => 'required|in:external_api,google_sheets,excel_local',
                'operation_type' => 'required|in:read,write,both',
                'data_source_config' => 'required|array',
                'parameters_schema' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            // Validate data source compatibility with operation type
            $toolContextService = app(\App\Services\ToolContextService::class);
            try {
                $toolContextService->validateDataSourceForTool(
                    $request->tool_type,
                    $request->operation_type
                );
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 400);
            }

            // 🔮 FASE 1A: Validación con IA antes de crear la herramienta
            $aiValidationWarnings = [];
            $aiValidationSuggestions = [];
            try {
                $toolValidator = app(\App\Services\AI\AIToolValidatorService::class);

                $toolConfigForValidation = [
                    'name' => $request->name,
                    'display_name' => $request->display_name,
                    'description' => $request->description,
                    'tool_type' => $request->tool_type,
                    'operation_type' => $request->operation_type,
                    'url' => $dataSourceConfig['url'] ?? null,
                    'method' => $dataSourceConfig['method'] ?? 'GET',
                    'parameters_schema' => $request->parameters_schema ?? [],
                ];

                $validationResult = $toolValidator->validateAndEnrich($toolConfigForValidation);

                // Guardar advertencias y sugerencias para mostrar al usuario
                if (!empty($validationResult['warnings'])) {
                    $aiValidationWarnings = $validationResult['warnings'];
                }
                if (!empty($validationResult['suggestions'])) {
                    $aiValidationSuggestions = $validationResult['suggestions'];
                }

                // Si hay errores críticos de validación, retornar error
                if (!$validationResult['is_valid'] && !empty($validationResult['errors'])) {
                    Log::warning('AI Tool Validation failed', [
                        'errors' => $validationResult['errors'],
                        'tool_name' => $request->name,
                    ]);
                    return response()->json([
                        'success' => false,
                        'message' => 'Tool validation by AI failed',
                        'validation_errors' => $validationResult['errors'],
                        'warnings' => $aiValidationWarnings,
                    ], 422);
                }

                // Si la IA sugirió un schema de parámetros mejorado, usarlo
                if (!empty($validationResult['parameter_schema']) && empty($request->parameters_schema)) {
                    $request->merge(['parameters_schema' => $validationResult['parameter_schema']]);
                    Log::info('AI suggested parameter schema', [
                        'tool_name' => $request->name,
                        'schema' => $validationResult['parameter_schema'],
                    ]);
                }

                // Validar URL de API si aplica
                if ($request->tool_type === 'external_api' && !empty($dataSourceConfig['url'])) {
                    $urlValidation = $toolValidator->validateApiUrl(
                        $dataSourceConfig['url'],
                        $dataSourceConfig['method'] ?? 'GET'
                    );

                    if (!$urlValidation['is_valid']) {
                        $aiValidationWarnings[] = 'URL validation warning: ' . ($urlValidation['issues'][0] ?? 'Invalid URL');
                    }
                }

                Log::info('✅ AI Tool Validation completed', [
                    'tool_name' => $request->name,
                    'warnings_count' => count($aiValidationWarnings),
                    'suggestions_count' => count($aiValidationSuggestions),
                ]);
            } catch (\Exception $e) {
                // No fallar la creación si la validación con IA falla
                Log::error('❌ AI Tool Validation error (continuing without AI validation)', [
                    'error' => $e->getMessage(),
                    'tool_name' => $request->name,
                ]);
            }

            // Prepare external_api_config based on data source
            $dataSourceConfig = $request->data_source_config;
            $externalApiConfig = [];

            if ($request->tool_type === 'google_sheets') {
                $externalApiConfig = [
                    'gs_enabled' => '1',
                    'spreadsheet_id' => $dataSourceConfig['spreadsheet_id'] ?? '',
                    'sheet_name' => $dataSourceConfig['sheet_name'] ?? '',
                    'credentials' => $dataSourceConfig['credentials'] ?? '',
                    'search_column' => $dataSourceConfig['search_column'] ?? 'A',
                ];
            } elseif ($request->tool_type === 'excel_local') {
                $externalApiConfig = [
                    'excel_enabled' => '1',
                    'excel_file_uid' => $dataSourceConfig['excel_file_uid'] ?? '',
                    'excel_file_name' => $dataSourceConfig['excel_file_name'] ?? '',
                    'search_column' => $dataSourceConfig['search_column'] ?? 'A',
                ];
            } elseif ($request->tool_type === 'external_api') {
                $externalApiConfig = [
                    'api_enabled' => '1',
                    'url' => $dataSourceConfig['url'] ?? '',
                    'method' => $dataSourceConfig['method'] ?? 'GET',
                    'headers' => $dataSourceConfig['headers'] ?? [],
                ];
            }

            // LOG ANTES DE CREAR: Mostrar exactamente qué agentId se usará
            Log::info('ANTES de crear herramienta - Datos que se guardarán', [
                'agentId_a_usar' => $agentId,
                'tool_name' => $request->name,
                'tool_display_name' => $request->display_name,
                'tool_type' => $request->tool_type,
                'external_api_url' => $dataSourceConfig['url'] ?? null,
            ]);

            $tool = AiAgentTool::create([
                'ai_agents__id' => null,
                'uid' => \YesSecurity::generateUid(),
                'name' => $request->name,
                'display_name' => $request->display_name,
                'description' => $request->description,
                'user_description' => $request->user_description,
                'tool_type' => $request->tool_type,
                'operation_type' => $request->operation_type,
                'external_api_url' => $dataSourceConfig['url'] ?? null,
                'external_api_method' => $dataSourceConfig['method'] ?? 'GET',
                'external_api_headers' => $dataSourceConfig['headers'] ?? [],
                'external_api_config' => $externalApiConfig,
                'parameters_schema' => $request->parameters_schema ?? [],
                'custom_fields' => $request->custom_fields ?? [],
                'is_active' => true,
                'status' => 1,
            ]);

            // LOG DESPUÉS DE CREAR: Verificar qué se guardó realmente
            Log::info('DESPUÉS de crear herramienta - Verificación', [
                'agentId_param' => $agentId,
                'tool_id' => $tool->id,
                'tool_ai_agents__id' => $tool->ai_agents__id, // Verificar qué se guardó
                'tool_name' => $tool->name,
                'tool_is_active' => $tool->is_active,
                'vendor_id' => $vendorId,
            ]);

            // 🔮 ENRIQUECIMIENTO CON IA: Mejorar la descripción para que el LLM entienda mejor
            $enrichmentStartTime = microtime(true);
            $enrichmentData = [
                'performed' => false,
                'success' => false,
                'duration_seconds' => 0,
                'confidence' => 0,
                'llm_name' => null,
                'suggestions' => [],
                'error' => null,
            ];

            Log::info('🔮 Iniciando enriquecimiento IA de herramienta', [
                'tool_id' => $tool->id,
                'tool_name' => $tool->name,
                'industry_type' => $agent->industry_type ?? 'retail',
            ]);

            try {
                $enricherService = app(\App\Services\AI\ToolDescriptionEnricherService::class);
                $enrichmentResult = $enricherService->enrichTool($tool, $agent->industry_type ?? 'retail');

                $enrichmentData['duration_seconds'] = round(microtime(true) - $enrichmentStartTime, 2);
                $enrichmentData['performed'] = true;

                if ($enrichmentResult['success']) {
                    $enriched = $enrichmentResult['enriched'];
                    $enrichmentData['success'] = true;
                    $enrichmentData['confidence'] = $enriched['confidence'] ?? 0;
                    $enrichmentData['llm_name'] = $enriched['suggested_name'] ?? null;
                    $enrichmentData['suggestions'] = $enriched['suggestions'] ?? [];
                    $enrichmentData['llm_description'] = $tool->fresh()->llm_description;
                    $enrichmentData['llm_when_to_use'] = $tool->fresh()->llm_when_to_use;
                    $enrichmentData['llm_usage_example'] = $tool->fresh()->llm_usage_example;

                    Log::info('✅ Herramienta enriquecida con IA', [
                        'tool_id' => $tool->id,
                        'confidence' => $enrichmentData['confidence'],
                        'llm_name' => $enrichmentData['llm_name'],
                        'duration_seconds' => $enrichmentData['duration_seconds'],
                        'suggestions_count' => count($enrichmentData['suggestions']),
                    ]);

                    // Actualizar la herramienta con la versión enriquecida
                    $tool = $enrichmentResult['tool'];
                } else {
                    $enrichmentData['error'] = $enrichmentResult['reason'] ?? 'unknown';
                    Log::warning('⚠️ No se pudo enriquecer la herramienta con IA', [
                        'tool_id' => $tool->id,
                        'reason' => $enrichmentData['error'],
                        'duration_seconds' => $enrichmentData['duration_seconds'],
                    ]);
                }
            } catch (\Exception $e) {
                $enrichmentData['duration_seconds'] = round(microtime(true) - $enrichmentStartTime, 2);
                $enrichmentData['error'] = $e->getMessage();

                // No fallar la creación si el enriquecimiento falla
                Log::error('❌ Error en enriquecimiento IA (continuando sin enriquecer)', [
                    'tool_id' => $tool->id,
                    'error' => $e->getMessage(),
                    'duration_seconds' => $enrichmentData['duration_seconds'],
                ]);
            }

            // LOG FINAL: Confirmación
            Log::info('=== CREATE CUSTOM TOOL SUCCESS ===', [
                'agent_id' => $agentId,
                'tool_id' => $tool->id,
                'tool_ai_agents__id' => $tool->ai_agents__id,
                'vendor_id' => $vendorId,
                'enrichment_performed' => $enrichmentData['performed'],
                'enrichment_success' => $enrichmentData['success'],
                'enrichment_duration' => $enrichmentData['duration_seconds'],
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('Custom tool created successfully.'),
                'data' => [
                    'id' => $tool->id,
                    'uid' => $tool->uid,
                    'name' => $tool->name,
                    'display_name' => $tool->display_name,
                    'ai_enrichment' => [
                        'performed' => $enrichmentData['performed'],
                        'success' => $enrichmentData['success'],
                        'duration_seconds' => $enrichmentData['duration_seconds'],
                        'confidence' => $enrichmentData['confidence'],
                        'llm_name' => $enrichmentData['llm_name'],
                        'llm_description' => $enrichmentData['llm_description'] ?? null,
                        'llm_when_to_use' => $enrichmentData['llm_when_to_use'] ?? null,
                        'llm_usage_example' => $enrichmentData['llm_usage_example'] ?? null,
                        'suggestions' => array_merge($aiValidationSuggestions, $enrichmentData['suggestions']),
                        'warnings' => $aiValidationWarnings,
                        'error' => $enrichmentData['error'],
                    ],
                ],
            ], 201);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('Agent not found.'),
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error creating custom tool', [
                'agent_id' => $agentId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update a custom tool
     */
    public function updateCustomTool(Request $request, $toolId): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $tool = AiAgentTool::whereHas('agent', function ($query) use ($vendorId) {
                $query->where('vendors__id', $vendorId);
            })->where('id', $toolId)->firstOrFail();

            $validator = Validator::make($request->all(), [
                'display_name' => 'sometimes|required|string|max:255',
                'description' => 'sometimes|required|string|max:1000',
                'user_description' => 'nullable|string|max:2000',
                'data_source_config' => 'nullable|array',
                'parameters_schema' => 'nullable|array',
                'is_active' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $updateData = [];

            if ($request->has('display_name')) {
                $updateData['display_name'] = $request->display_name;
            }
            if ($request->has('description')) {
                $updateData['description'] = $request->description;
            }
            if ($request->has('user_description')) {
                $updateData['user_description'] = $request->user_description;
            }
            if ($request->has('is_active')) {
                $updateData['is_active'] = $request->is_active;
            }
            if ($request->has('parameters_schema')) {
                $updateData['parameters_schema'] = $request->parameters_schema;
            }

            // Update data source config if provided
            if ($request->has('data_source_config')) {
                $dataSourceConfig = $request->data_source_config;
                $currentConfig = $tool->external_api_config ?? [];
                $mergedConfig = array_merge($currentConfig, $dataSourceConfig);
                $updateData['external_api_config'] = $mergedConfig;
            }

            $tool->update($updateData);

            Log::info('Custom tool updated', [
                'tool_id' => $toolId,
                'vendor_id' => $vendorId,
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('Custom tool updated successfully.'),
                'data' => [
                    'id' => $tool->id,
                    'display_name' => $tool->display_name,
                ],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('Tool not found.'),
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error updating custom tool', [
                'tool_id' => $toolId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a custom tool
     */
    public function deleteCustomTool($toolId): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            if (isDemo() and isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $tool = AiAgentTool::whereHas('agent', function ($query) use ($vendorId) {
                $query->where('vendors__id', $vendorId);
            })->where('id', $toolId)->firstOrFail();

            $toolName = $tool->name;
            $tool->delete();

            Log::info('Custom tool deleted', [
                'tool_id' => $toolId,
                'vendor_id' => $vendorId,
                'tool_name' => $toolName,
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('Custom tool deleted successfully.'),
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => __tr('Tool not found.'),
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error deleting custom tool', [
                'tool_id' => $toolId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Save AI Agent Draft (Autosave) - NUEVA ESTRUCTURA
     */
    public function saveDraft(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();

            // Obtener datos del draft
            $draftData = $request->input('draft');

            // 🐛 DEBUG: Log para ver qué datos se reciben
            Log::info('Draft data received', [
                'draft_data_keys' => array_keys($draftData ?? []),
                'has_generatedFlow' => isset($draftData['generatedFlow']),
                'generatedFlow_type' => gettype($draftData['generatedFlow'] ?? null),
                'generatedFlow_is_array' => is_array($draftData['generatedFlow'] ?? null),
                'has_nodes' => isset($draftData['generatedFlow']['nodes']),
                'nodes_count' => count($draftData['generatedFlow']['nodes'] ?? []),
                'has_edges' => isset($draftData['generatedFlow']['edges']),
                'edges_count' => count($draftData['generatedFlow']['edges'] ?? []),
            ]);

            // Crear o actualizar usando el modelo AiAgentDraft
            $draft = \App\Models\AiAgentDraft::createOrUpdateFromData($vendorId, $draftData);

            // 🐛 DEBUG: Verificar qué se guardó
            Log::info('Draft saved', [
                'draft_id' => $draft->id,
                'saved_generated_flow' => $draft->generated_flow,
                'saved_generated_flow_type' => gettype($draft->generated_flow),
                'saved_nodes_count' => count($draft->generated_flow['nodes'] ?? []),
            ]);

            Log::info('AI Agent draft saved', [
                'vendor_id' => $vendorId,
                'draft_id' => $draft->id,
                'draft_step' => $draftData['step'] ?? null,
                'draft_industry' => $draftData['agentIndustryType'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Draft saved successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error saving AI Agent draft', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get AI Agent Drafts - NUEVA ESTRUCTURA
     * Devuelve TODOS los drafts activos del vendor
     */
    public function getDraft(): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();

            // Eliminar drafts viejos primero (más de 7 días)
            \App\Models\AiAgentDraft::deleteOldDrafts($vendorId);

            // Buscar TODOS los drafts activos
            $drafts = \App\Models\AiAgentDraft::getActiveDrafts($vendorId);

            if ($drafts->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'data' => []
                ]);
            }

            // Convertir al formato esperado por el frontend
            $draftsArray = $drafts->map(function($draft) {
                return $draft->toDraftArray();
            })->toArray();

            Log::info('Drafts loaded', [
                'vendor_id' => $vendorId,
                'drafts_count' => count($draftsArray),
                'draft_names' => array_column($draftsArray, 'agentName'),
            ]);

            return response()->json([
                'success' => true,
                'data' => $draftsArray
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting AI Agent draft', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete AI Agent Draft - NUEVA ESTRUCTURA
     */
    public function deleteDraft(): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();

            // Eliminar el draft activo del vendor
            $deleted = \App\Models\AiAgentDraft::byVendor($vendorId)
                ->incomplete()
                ->delete();

            Log::info('AI Agent draft deleted', [
                'vendor_id' => $vendorId,
                'deleted_count' => $deleted
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Draft deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting AI Agent draft', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete specific draft by ID
     */
    public function deleteDraftById($draftId): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();

            // Verificar que el draft pertenece al vendor
            $draft = \App\Models\AiAgentDraft::where('id', $draftId)
                ->where('vendor_id', $vendorId)
                ->first();

            if (!$draft) {
                return response()->json([
                    'success' => false,
                    'message' => 'Draft not found'
                ], 404);
            }

            $draft->delete();

            Log::info('AI Agent draft deleted by ID', [
                'vendor_id' => $vendorId,
                'draft_id' => $draftId,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Draft deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting AI Agent draft by ID', [
                'draft_id' => $draftId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get available tools for an agent (including templates)
     * Nuevo endpoint para obtener herramientas disponibles incluyendo plantillas
     */
    public function getAvailableTools(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();

            $industryType = $request->query('industry', 'custom');
            $includeTemplates = $request->query('include_templates', 'true') === 'true';

            $industryToolService = app(IndustryToolService::class);

            // Obtener herramientas legacy
            $legacyTools = $industryToolService->getToolsForIndustry($industryType);

            $tools = $legacyTools;

            // Si se solicita, incluir plantillas del sistema
            if ($includeTemplates) {
                $templateTools = $industryToolService->getToolsFromTemplates($industryType);

                // Combinar sin duplicados
                $existingNames = array_column($tools, 'name');
                foreach ($templateTools as $templateTool) {
                    if (!in_array($templateTool['name'], $existingNames)) {
                        $tools[] = $templateTool;
                    }
                }
            }

            return response()->json([
                'success' => true,
                'data' => $tools,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting available tools', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Add a custom tool to an agent from a template
     * Nuevo endpoint para agregar herramientas personalizadas desde plantillas
     */
    public function addToolFromTemplate(Request $request): JsonResponse
    {
        try {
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

            // Verificar que el agente pertenezca al vendor
            $agent = AiAgent::where('id', $request->agent_id)
                ->where('vendors__id', $vendorId)
                ->firstOrFail();

            $industryToolService = app(IndustryToolService::class);

            $tool = $industryToolService->createToolFromTemplate(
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
                'message' => 'Herramienta agregada exitosamente',
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error adding tool from template', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get tools catalog (providers and available templates)
     * Nuevo endpoint para obtener el catálogo de integraciones
     */
    public function getToolsCatalog(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $catalog = config('integrations_catalog.providers', []);
            $categories = config('integrations_catalog.categories', []);

            $providersList = [];
            foreach ($catalog as $key => $config) {
                // Obtener plantillas para este proveedor
                $templateCount = \App\Models\AiAgentToolTemplate::active()
                    ->byDataSourceType('third_party_integration')
                    ->byProvider($key)
                    ->count();

                $providersList[$key] = [
                    'key' => $key,
                    'name' => $config['name'],
                    'icon' => $config['icon'],
                    'category' => $config['category'],
                    'description' => $config['description'],
                    'auth_type' => $config['auth_type'],
                    'auth_fields' => array_keys($config['auth_config'] ?? []),
                    'available_endpoints' => count($config['available_endpoints'] ?? []),
                    'template_count' => $templateCount,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'providers' => array_values($providersList),
                    'categories' => $categories,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting tools catalog', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get tool templates by provider
     * Nuevo endpoint para obtener plantillas por proveedor
     */
    public function getToolTemplatesByProvider(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $provider = $request->query('provider');

            if (empty($provider)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Provider is required',
                ], 422);
            }

            $templates = \App\Models\AiAgentToolTemplate::active()
                ->byDataSourceType('third_party_integration')
                ->byProvider($provider)
                ->orderBy('name')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $templates,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting tool templates by provider', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get analytics/performance data for an agent
     */
    public function getAnalytics(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)->findOrFail($id);

            // Get date range from request (default: last 30 days)
            $startDate = $request->get('start_date', now()->subDays(30)->toDateString());
            $endDate = $request->get('end_date', now()->toDateString() . ' 23:59:59');

            $logs = \App\Models\AiAgentPerformanceLog::forVendor($vendorId)
                ->forDateRange($startDate, $endDate)
                ->latest()
                ->get();

            // Calculate aggregate metrics
            $totalMessages = $logs->sum('message_count');
            $totalTokens = $logs->sum('total_tokens');
            $totalTimeMs = $logs->sum('total_time_ms');
            $totalToolCalls = $logs->sum('tool_calls_count');
            $avgEfficiency = $logs->avg('efficiency_score');
            $avgResponseTime = $totalMessages > 0 ? round($totalTimeMs / $totalMessages / 1000, 2) : 0;
            $avgTokensPerMessage = $totalMessages > 0 ? round($totalTokens / $totalMessages, 2) : 0;

            // Get daily stats for charts
            $dailyStats = \App\Models\AiAgentPerformanceLog::forVendor($vendorId)
                ->forDateRange($startDate, $endDate)
                ->selectRaw("
                    DATE(created_at) as date,
                    SUM(message_count) as messages,
                    SUM(total_tokens) as tokens,
                    AVG(efficiency_score) as avg_efficiency,
                    COUNT(*) as sessions
                ")
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            // Get tool usage from metrics JSON
            $toolUsage = [];
            foreach ($logs as $log) {
                if (isset($log->metrics['tools_used']) && is_array($log->metrics['tools_used'])) {
                    foreach ($log->metrics['tools_used'] as $tool) {
                        $toolName = is_array($tool) ? ($tool['name'] ?? $tool) : $tool;
                        $toolUsage[$toolName] = ($toolUsage[$toolName] ?? 0) + 1;
                    }
                }
            }
            arsort($toolUsage);

            return response()->json([
                'success' => true,
                'data' => [
                    'agent' => [
                        'id' => $agent->id,
                        'name' => $agent->name,
                        'industry_type' => $agent->industry_type,
                    ],
                    'summary' => [
                        'total_messages' => $totalMessages,
                        'total_tokens' => $totalTokens,
                        'total_tool_calls' => $totalToolCalls,
                        'avg_efficiency_score' => round($avgEfficiency ?? 0, 2),
                        'avg_response_time_seconds' => $avgResponseTime,
                        'avg_tokens_per_message' => $avgTokensPerMessage,
                        'total_sessions' => $logs->count(),
                    ],
                    'daily_stats' => $dailyStats,
                    'tool_usage' => $toolUsage,
                    'recent_logs' => $logs->take(10),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting agent analytics', [
                'agent_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ============================================================
    // 🎯 AGENTES ESPECIALIZADOS - NUEVOS ENDPOINTS
    // ============================================================

    /**
     * Optimizar instrucciones con IA
     *
     * POST /vendor/ai-agents/{agent}/optimize-instructions
     */
    public function optimizeInstructions(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)->findOrFail($id);

            $raw = $request->input('custom_instructions_raw');

            if (empty($raw)) {
                return response()->json([
                    'success' => false,
                    'message' => 'custom_instructions_raw es requerido',
                ], 422);
            }

            $optimizer = app(\App\Services\AI\AiInstructionOptimizerService::class);
            $result = $optimizer->optimizeInstructions(
                rawInstructions: $raw,
                roleType: $agent->role_type ?? 'general',
                industryType: $agent->industry_type ?? 'retail',
                availableTools: $agent->tools()->pluck('name')->toArray()
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            Log::error('Error optimizing instructions', [
                'agent_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Aplicar instrucciones optimizadas
     *
     * POST /vendor/ai-agents/{agent}/apply-optimized
     */
    public function applyOptimizedInstructions(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)->findOrFail($id);

            $validated = $request->validate([
                'optimized_instructions' => 'required|string',
                'optimization_metadata' => 'nullable|array',
            ]);

            $agent->update([
                'custom_instructions_optimized' => $validated['optimized_instructions'],
                'optimization_version' => $agent->optimization_version + 1,
                'optimization_metadata' => $validated['optimization_metadata'] ?? [],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Instrucciones optimizadas aplicadas correctamente',
                'data' => [
                    'optimization_version' => $agent->optimization_version,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error applying optimized instructions', [
                'agent_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener configuración de rol del agente
     *
     * GET /vendor/ai-agents/{agent}/role-config
     */
    public function getRoleConfig(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => [
                    'role_type' => $agent->role_type,
                    'role_label' => $agent->role_type_label,
                    'role_description' => $agent->getRolePersonalityDescription(),
                    'active_layers' => $agent->getActivePromptLayers(),
                    'fallback_tools' => $agent->getFallbackTools(),
                    'fallback_config' => $agent->fallback_config,
                    'custom_instructions_raw' => $agent->custom_instructions_raw,
                    'custom_instructions_optimized' => $agent->custom_instructions_optimized,
                    'optimization_version' => $agent->optimization_version,
                    'requires_optimization' => $agent->requiresOptimization(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting agent role config', [
                'agent_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Actualizar configuración de rol del agente
     *
     * PUT /vendor/ai-agents/{agent}/role-config
     */
    public function updateRoleConfig(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)->findOrFail($id);

            // Obtener roles disponibles desde la configuración del sistema
            $systemAiConfigService = app(\App\Services\SystemAiConfigService::class);
            $availableRoles = array_keys($systemAiConfigService->getAvailableRoles());

            // Validar role_type solo con roles disponibles
            $roleValidation = 'nullable|string|in:' . implode(',', $availableRoles);

            $validated = $request->validate([
                'role_type' => $roleValidation,
                'fallback_config' => 'nullable|array',
                'prompt_layers_config' => 'nullable|array',
            ]);

            $agent->update(array_filter([
                'role_type' => $validated['role_type'] ?? null,
                'fallback_config' => $validated['fallback_config'] ?? null,
                'prompt_layers_config' => $validated['prompt_layers_config'] ?? null,
            ], fn($value) => $value !== null));

            return response()->json([
                'success' => true,
                'message' => 'Configuración de rol actualizada correctamente',
                'data' => [
                    'role_type' => $agent->role_type,
                    'role_label' => $agent->role_type_label,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating agent role config', [
                'agent_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener herramientas nativas disponibles para un rol
     *
     * GET /vendor-console/ai-agents/role-tools/{roleType}
     *
     * @param string $roleType
     * @return JsonResponse
     */
    public function getRoleTools(string $roleType): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $nativeToolsService = app(\App\Services\AI\NativeToolsService::class);
            $allTools = $nativeToolsService->getAllNativeToolsForRole($roleType);

            return response()->json([
                'success' => true,
                'data' => $allTools,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting role tools', [
                'role_type' => $roleType,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener vista previa de optimización
     *
     * POST /vendor/ai-agents/{agent}/optimization-preview
     */
    public function getOptimizationPreview(Request $request, $id): JsonResponse
    {
        try {
            validateVendorAccess('administrative');
            $vendorId = getVendorId();
            $agent = AiAgent::where('vendors__id', $vendorId)->findOrFail($id);

            $raw = $request->input('custom_instructions_raw');

            if (empty($raw)) {
                return response()->json([
                    'success' => false,
                    'message' => 'custom_instructions_raw es requerido',
                ], 422);
            }

            $optimizer = app(\App\Services\AI\AiInstructionOptimizerService::class);
            $result = $optimizer->optimizeInstructions(
                rawInstructions: $raw,
                roleType: $agent->role_type ?? 'general',
                industryType: $agent->industry_type ?? 'retail',
                availableTools: $agent->tools()->pluck('name')->toArray()
            );

            $preview = $optimizer->generatePreview($raw, $result);

            return response()->json([
                'success' => true,
                'data' => array_merge($result, $preview),
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting optimization preview', [
                'agent_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generar prompt mejorado usando DeepSeek
     * SIMPLIFICADO: Ya no genera diagramas visuales
     */
    public function generateFlow(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $validator = Validator::make($request->all(), [
                'description' => 'required|string|min:20',
                'tools' => 'nullable|array',
                'role_type' => 'nullable|string|in:sales,support,accountant,purchasing,logistics,general',
                'industry_type' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $description = $request->input('description');
            $tools = $request->input('tools', []);
            $roleType = $request->input('role_type', 'general');
            $industryType = $request->input('industry_type', 'retail');

            // Llamar al servicio simplificado
            $flowService = app(\App\Services\AI\FlowGeneratorService::class);
            $result = $flowService->generateImprovedPrompt(
                description: $description,
                tools: $tools,
                roleType: $roleType,
                industryType: $industryType
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'prompt_original' => $result['prompt_original'] ?? '',
                    'prompt_mejorado' => $result['prompt_mejorado'] ?? '',
                    'sugerencias' => $result['sugerencias'] ?? [],
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error generando prompt mejorado', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // HERRAMIENTAS NATIVAS DEL AGENTE
    // ============================================

    /**
     * Vista de gestión de Productos
     */
    public function productsIndex(): View
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();
        $stats = \App\Models\AiAgentProduct::getStockStatsForVendor($vendorId);

        return view('vendor.tools.products', [
            'stats' => $stats,
        ]);
    }

    /**
     * Listado de productos (API)
     */
    public function productsList(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();
        $search = $request->get('search', '');
        $category = $request->get('category', '');
        $status = $request->get('status', ''); // in_stock, low_stock, out_of_stock, all

        $query = \App\Models\AiAgentProduct::byVendor($vendorId)->active();

        if ($search) {
            $query->search($search);
        }

        if ($category) {
            $query->byCategory($category);
        }

        if ($status === 'in_stock') {
            $query->inStock();
        } elseif ($status === 'low_stock') {
            $query->lowStock();
        } elseif ($status === 'out_of_stock') {
            $query->outOfStock();
        }

        $products = $query->orderBy('name')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    /**
     * Crear producto
     */
    public function productsStore(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'sku' => 'nullable|string|max:100|unique:ai_agent_products,sku,NULL,id,vendors__id,' . getVendorId(),
            'category' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0',
            'stock_available' => 'required|integer|min:0',
            'stock_minimum' => 'required|integer|min:0',
            'track_stock' => 'boolean',
            'image_url' => 'nullable|string|max:500',
        ]);

        $product = \App\Models\AiAgentProduct::create([
            'vendors__id' => getVendorId(),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'sku' => $validated['sku'] ?? null,
            'category' => $validated['category'] ?? null,
            'price' => $validated['price'],
            'stock_available' => $validated['stock_available'],
            'stock_minimum' => $validated['stock_minimum'],
            'track_stock' => $validated['track_stock'] ?? true,
            'image_url' => $validated['image_url'] ?? null,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => __tr('Producto creado correctamente.'),
            'data' => $product,
        ]);
    }

    /**
     * Actualizar producto
     */
    public function productsUpdate(Request $request, $id): JsonResponse
    {
        validateVendorAccess('administrative');

        $product = \App\Models\AiAgentProduct::byVendor(getVendorId())->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'sku' => 'nullable|string|max:100|unique:ai_agent_products,sku,' . $id . ',id,vendors__id,' . getVendorId(),
            'category' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0',
            'stock_available' => 'required|integer|min:0',
            'stock_minimum' => 'required|integer|min:0',
            'track_stock' => 'boolean',
            'image_url' => 'nullable|string|max:500',
        ]);

        $product->update($validated);

        return response()->json([
            'success' => true,
            'message' => __tr('Producto actualizado correctamente.'),
            'data' => $product,
        ]);
    }

    /**
     * Eliminar producto
     */
    public function productsDestroy($id): JsonResponse
    {
        validateVendorAccess('administrative');

        $product = \App\Models\AiAgentProduct::byVendor(getVendorId())->findOrFail($id);
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => __tr('Producto eliminado correctamente.'),
        ]);
    }

    /**
     * Importar productos desde Excel
     */
    public function importProductsExcel(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            if (isDemo() && isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'file' => 'required|file|mimes:csv,xlsx,xls|max:10240',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            $file = $request->file('file');
            $extension = $file->getClientOriginalExtension();
            
            $imported = 0;
            $errors = [];

            // Si es CSV, leer directamente
            if ($extension === 'csv') {
                $handle = fopen($file->getRealPath(), 'r');
                $header = fgetcsv($handle, 0, ',');
                
                while (($row = fgetcsv($handle, 0, ',')) !== false) {
                    try {
                        if (empty($row[0])) {
                            continue;
                        }

                        \App\Models\AiAgentProduct::create([
                            'vendors__id' => $vendorId,
                            'ai_agents__id' => null,
                            'name' => $row[0] ?? '',
                            'description' => $row[1] ?? '',
                            'sku' => $row[2] ?? null,
                            'category' => $row[3] ?? null,
                            'price' => isset($row[4]) ? (float) $row[4] : 0,
                            'stock_available' => isset($row[5]) ? (int) $row[5] : 0,
                            'track_stock' => true,
                            'is_active' => true,
                        ]);

                        $imported++;
                    } catch (\Exception $e) {
                        $errors[] = $e->getMessage();
                    }
                }
                fclose($handle);
            } else {
                // Para Excel, intentar usar PhpSpreadsheet si está disponible
                if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
                    $sheet = $spreadsheet->getActiveSheet();
                    $rows = $sheet->toArray();
                    array_shift($rows); // Saltar header

                    foreach ($rows as $index => $row) {
                        try {
                            if (empty($row[0])) {
                                continue;
                            }

                            \App\Models\AiAgentProduct::create([
                                'vendors__id' => $vendorId,
                                'ai_agents__id' => null,
                                'name' => $row[0] ?? '',
                                'description' => $row[1] ?? '',
                                'sku' => $row[2] ?? null,
                                'category' => $row[3] ?? null,
                                'price' => isset($row[4]) ? (float) $row[4] : 0,
                                'stock_available' => isset($row[5]) ? (int) $row[5] : 0,
                                'track_stock' => true,
                                'is_active' => true,
                            ]);

                            $imported++;
                        } catch (\Exception $e) {
                            $errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
                        }
                    }
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => __tr('Para importar archivos Excel, por favor convierte tu archivo a formato CSV o instala la extensión PhpSpreadsheet.'),
                    ], 422);
                }
            }

            return response()->json([
                'success' => true,
                'message' => __tr('Se importaron :count productos correctamente.', ['count' => $imported]),
                'data' => [
                    'imported' => $imported,
                    'errors' => $errors,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error importing products from Excel', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __tr('Error al importar productos: ') . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Importar productos desde Google Sheets
     */
    public function importProductsSheets(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            if (isDemo() && isDemoVendorAccount()) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Functionality is disabled in this demo.'),
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'url' => 'required|url',
                'credentials' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            $sheetsUrl = $request->input('url');
            $credentialsJson = $request->input('credentials');

            // Extraer el ID del spreadsheet de la URL
            preg_match('/\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/', $sheetsUrl, $matches);

            if (empty($matches[1])) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('URL de Google Sheets inválida.'),
                ], 422);
            }

            $spreadsheetId = $matches[1];

            // Decodificar credenciales
            $credentialsArray = json_decode($credentialsJson, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('Las credenciales deben ser un JSON válido.'),
                ], 422);
            }

            // Verificar que el servicio existe
            if (!class_exists(\App\Services\GoogleSheetsService::class)) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('El servicio de Google Sheets no está disponible.'),
                ], 400);
            }

            // Crear servicio de Google Sheets
            $sheetsService = new \App\Services\GoogleSheetsService($credentialsArray, true);

            // Obtener hojas del spreadsheet
            $sheets = $sheetsService->getSpreadsheetSheets($spreadsheetId);

            if (empty($sheets)) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('No se encontraron hojas en el documento.'),
                ], 400);
            }

            // Obtener primera hoja
            $sheetName = $sheets[0]['title'];

            // Obtener headers
            $headers = $sheetsService->getHeaders($spreadsheetId, $sheetName);
            
            // Obtener todos los datos usando un approach alternativo
            $rows = [];
            try {
                // Usar reflexión para acceder al servicio protegido
                $reflection = new \ReflectionClass($sheetsService);
                $property = $reflection->getProperty('service');
                $property->setAccessible(true);
                $service = $property->getValue($sheetsService);
                
                $range = "{$sheetName}!A2:Z";
                $response = $service->spreadsheets_values->get($spreadsheetId, $range);
                $rows = $response->getValues();
            } catch (\Exception $e) {
                Log::error('Error reading Google Sheets', ['error' => $e->getMessage()]);
                $rows = [];
            }

            if (empty($rows)) {
                return response()->json([
                    'success' => false,
                    'message' => __tr('La hoja está vacía.'),
                ], 400);
            }

            // Saltar header
            array_shift($rows);

            $imported = 0;
            $errors = [];

            foreach ($rows as $index => $row) {
                try {
                    if (empty($row[0])) {
                        continue;
                    }

                    \App\Models\AiAgentProduct::create([
                        'vendors__id' => $vendorId,
                        'ai_agents__id' => null,
                        'name' => $row[0] ?? '',
                        'description' => $row[1] ?? '',
                        'sku' => $row[2] ?? null,
                        'category' => $row[3] ?? null,
                        'price' => isset($row[4]) ? (float) $row[4] : 0,
                        'stock_available' => isset($row[5]) ? (int) $row[5] : 0,
                        'track_stock' => true,
                        'is_active' => true,
                    ]);

                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
                }
            }

            return response()->json([
                'success' => true,
                'message' => __tr('Se importaron :count productos correctamente.', ['count' => $imported]),
                'data' => [
                    'imported' => $imported,
                    'errors' => $errors,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error importing products from Google Sheets', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __tr('Error al importar desde Google Sheets: ') . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Vista de gestión de Citas
     */
    public function appointmentsIndex(): View
    {
        validateVendorAccess('administrative');

        return view('vendor.tools.appointments');
    }

    /**
     * Listado de citas (API)
     */
    public function appointmentsList(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();
        $query = \App\Models\AiAppointment::where('vendors__id', $vendorId)
            ->with(['contact'])
            ->orderBy('date', 'desc')
            ->orderBy('time', 'desc');

        // Filtros
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->has('date_from')) {
            $query->where('date', '>=', $request->get('date_from'));
        }

        if ($request->has('date_to')) {
            $query->where('date', '<=', $request->get('date_to'));
        }

        $appointments = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $appointments,
        ]);
    }

    /**
     * Crear cita
     */
    public function appointmentsStore(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');

        $validated = $request->validate([
            'contacts__id' => 'nullable|exists:contacts,id',
            'client_name' => 'required|string|max:255',
            'client_phone' => 'required|string|max:50',
            'date' => 'required|date|after_or_equal:today',
            'time' => 'required|date_format:H:i',
            'service' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $appointment = \App\Models\AiAppointment::create([
            'vendors__id' => getVendorId(),
            'contacts__id' => $validated['contacts__id'] ?? null,
            'client_name' => $validated['client_name'],
            'client_phone' => $validated['client_phone'],
            'date' => $validated['date'],
            'time' => $validated['time'],
            'service' => $validated['service'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => __tr('Cita agendada correctamente.'),
            'data' => $appointment,
        ]);
    }

    /**
     * Actualizar cita
     */
    public function appointmentsUpdate(Request $request, $id): JsonResponse
    {
        validateVendorAccess('administrative');

        $appointment = \App\Models\AiAppointment::where('vendors__id', getVendorId())->findOrFail($id);

        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_phone' => 'required|string|max:50',
            'date' => 'required|date',
            'time' => 'required|date_format:H:i',
            'service' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'status' => 'required|in:pending,confirmed,completed,cancelled',
        ]);

        $appointment->update($validated);

        return response()->json([
            'success' => true,
            'message' => __tr('Cita actualizada correctamente.'),
            'data' => $appointment,
        ]);
    }

    /**
     * Eliminar cita
     */
    public function appointmentsDestroy($id): JsonResponse
    {
        validateVendorAccess('administrative');

        $appointment = \App\Models\AiAppointment::where('vendors__id', getVendorId())->findOrFail($id);
        $appointment->delete();

        return response()->json([
            'success' => true,
            'message' => __tr('Cita eliminada correctamente.'),
        ]);
    }

    /**
     * Vista de gestión de Pedidos
     */
    public function ordersIndex(): View
    {
        validateVendorAccess('administrative');

        return view('vendor.tools.orders');
    }

    /**
     * Listado de pedidos (API)
     */
    public function ordersList(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();
        $query = \App\Models\AiAgentOrder::where('vendors__id', $vendorId)
            ->with(['contact'])
            ->orderBy('created_at', 'desc');

        // Filtros
        if ($request->has('status')) {
            $query->where('delivery_status', $request->get('status'));
        }

        if ($request->has('date_from')) {
            $query->where('created_at', '>=', $request->get('date_from'));
        }

        if ($request->has('date_to')) {
            $query->where('created_at', '<=', $request->get('date_to'));
        }

        $orders = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /**
     * Crear un nuevo pedido manualmente
     */
    public function ordersStore(Request $request): JsonResponse
    {
        try {
            validateVendorAccess('administrative');

            $vendorId = getVendorId();

            $validator = Validator::make($request->all(), [
                'client_name' => 'required|string|max:255',
                'client_phone' => 'required|string|max:50',
                'items' => 'required|array|min:1',
                'items.*.name' => 'required|string|max:255',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.price' => 'required|numeric|min:0',
                'delivery_type' => 'required|in:pickup,delivery',
                'delivery_address' => 'nullable|string|max:500',
                'delivery_date' => 'nullable|date',
                'delivery_time' => 'nullable|string',
                'notes' => 'nullable|string|max:1000',
                'total_amount' => 'required|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            // Buscar o crear el contacto
            $contact = \App\Models\Contact::where('vendors__id', $vendorId)
                ->where('phone_number', $request->client_phone)
                ->first();

            if (!$contact) {
                $contact = \App\Models\Contact::create([
                    'vendors__id' => $vendorId,
                    'uid' => \YesSecurity::generateUid(),
                    'first_name' => $request->client_name,
                    'phone_number' => $request->client_phone,
                    'messaged_at' => now(),
                ]);
            }

            // Generar número de pedido
            $orderNumber = 'ORD-' . strtoupper(substr(md5(uniqid()), 0, 8));

            // Crear el pedido
            $order = \App\Models\AiAgentOrder::create([
                'vendors__id' => $vendorId,
                'contacts__id' => $contact->id,
                'order_number' => $orderNumber,
                'order_type' => 'manual',
                'items' => array_map(function($item) {
                    return [
                        'product_name' => $item['name'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'subtotal' => $item['quantity'] * $item['price'],
                    ];
                }, $request->items),
                'total_amount' => $request->total_amount,
                'currency' => 'ARS',
                'payment_status' => 'pending',
                'delivery_type' => $request->delivery_type,
                'delivery_address' => $request->delivery_address,
                'delivery_status' => 'pending',
                'delivery_date' => $request->delivery_date,
                'delivery_time' => $request->delivery_time,
                'metadata' => [
                    'notes' => $request->notes,
                    'created_manually' => true,
                ],
            ]);

            Log::info('Order created manually', [
                'order_id' => $order->id,
                'vendor_id' => $vendorId,
                'order_number' => $orderNumber,
            ]);

            return response()->json([
                'success' => true,
                'message' => __tr('Pedido creado exitosamente'),
                'data' => $order,
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error creating order', [
                'vendor_id' => getVendorId(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ver detalle de pedido
     */
    public function ordersShow($id): JsonResponse
    {
        validateVendorAccess('administrative');

        $order = \App\Models\AiAgentOrder::where('vendors__id', getVendorId())
            ->with(['contact'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * Actualizar estado de pedido
     */
    public function ordersUpdateStatus(Request $request, $id): JsonResponse
    {
        validateVendorAccess('administrative');

        $order = \App\Models\AiAgentOrder::where('vendors__id', getVendorId())->findOrFail($id);

        $validated = $request->validate([
            'delivery_status' => 'required|in:pending,confirmed,in_process,delivered,cancelled',
            'payment_status' => 'nullable|in:pending,paid,failed',
        ]);

        $order->update($validated);

        return response()->json([
            'success' => true,
            'message' => __tr('Estado del pedido actualizado.'),
            'data' => $order,
        ]);
    }

    /**
     * Cargar configuración de herramientas por industria desde la base de datos
     * Reemplaza el HARDCODED industryToolsConfig
     */
    private function loadIndustryToolsFromDB(): array
    {
        $templates = \App\Models\AiAgentToolTemplate::active()
            ->system()
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $config = [];

        foreach ($templates as $template) {
            $category = $template->category;

            // Mapear ecommerce a retail para compatibilidad con el frontend
            $industryKey = $category === 'ecommerce' ? 'retail' : $category;

            if (!isset($config[$industryKey])) {
                $config[$industryKey] = [];
            }

            $config[$industryKey][] = [
                'id' => $template->name,
                'name' => $template->display_name,
                'description' => $template->description,
                'operation_type' => $template->operation_type,
                'icon' => $template->icon,
                'supported_data_sources' => $template->supported_data_sources ?? [],
                'default_data_source' => $template->default_data_source,
                'suggested_descriptions' => $template->suggested_descriptions ?? [],
                'fields' => $template->parameters_ui_config ?? [],
            ];
        }

        return $config;
    }
}
