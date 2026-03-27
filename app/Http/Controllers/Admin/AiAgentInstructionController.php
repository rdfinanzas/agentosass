<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Services\AI\AiInstructionOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * AiAgentInstructionController
 *
 * Controlador para gestionar la optimización de instrucciones de agentes IA.
 * Permite a los usuarios escribir instrucciones en lenguaje natural y obtener
 * versiones optimizadas por IA.
 *
 * @package App\Http\Controllers\Admin
 */
class AiAgentInstructionController extends Controller
{
    /**
     * Servicio de optimización de instrucciones
     *
     * @var AiInstructionOptimizerService
     */
    protected AiInstructionOptimizerService $optimizerService;

    /**
     * Constructor
     */
    public function __construct(AiInstructionOptimizerService $optimizerService)
    {
        $this->optimizerService = $optimizerService;

        // Middleware de autenticación
        $this->middleware(['auth', 'verified']);
    }

    /**
     * Muestra el formulario de optimización de instrucciones para un agente
     */
    public function edit(Request $request, string $agentUid)
    {
        $vendorId = Auth::user()?->vendors__id;

        if (!$vendorId) {
            abort(403, 'Debes estar asociado a un vendor para acceder a esta función.');
        }

        $agent = AiAgent::where('uid', $agentUid)
            ->where('vendors__id', $vendorId)
            ->firstOrFail();

        return view('vendor.ai-agents.instructions.edit', compact('agent'));
    }

    /**
     * Optimiza las instrucciones proporcionadas por el usuario
     *
     * @param Request $request
     * @param string $agentUid
     * @return JsonResponse
     */
    public function optimize(Request $request, string $agentUid): JsonResponse
    {
        $vendorId = Auth::user()?->vendors__id;

        if (!$vendorId) {
            return response()->json([
                'success' => false,
                'error' => 'Debes estar asociado a un vendor para realizar esta acción.',
            ], 403);
        }

        $agent = AiAgent::where('uid', $agentUid)
            ->where('vendors__id', $vendorId)
            ->firstOrFail();

        // Validar la solicitud
        $validated = $request->validate([
            'raw_instructions' => 'required|string|min:10|max:10000',
            'role_type' => [
                'nullable',
                Rule::in(['sales', 'accountant', 'support', 'purchasing', 'logistics', 'general']),
            ],
        ]);

        $rawInstructions = $validated['raw_instructions'];
        $roleType = $validated['role_type'] ?? $agent->role_type ?? 'general';
        $industryType = $agent->industry_type ?? 'custom';

        try {
            // Obtener herramientas disponibles para recomendación
            $availableTools = [];
            if (!empty($agent->enabled_tools) && is_array($agent->enabled_tools)) {
                $availableTools = $agent->enabled_tools;
            }

            // Optimizar las instrucciones
            $optimized = $this->optimizerService->optimizeInstructions(
                rawInstructions: $rawInstructions,
                roleType: $roleType,
                industryType: $industryType,
                availableTools: $availableTools
            );

            // Validar seguridad de las instrucciones optimizadas
            $isSafe = $this->optimizerService->validateSafety($optimized);

            if (!$isSafe) {
                return response()->json([
                    'success' => false,
                    'error' => 'Las instrucciones optimizadas contienen contenido potencialmente inseguro. Por favor reformula tu solicitud.',
                ], 400);
            }

            // Generar preview antes/después
            $preview = $this->optimizerService->generatePreview($rawInstructions, $optimized);

            return response()->json([
                'success' => true,
                'data' => [
                    'raw' => $rawInstructions,
                    'optimized' => $optimized['optimized_instructions'] ?? '',
                    'preview' => $preview,
                    'confidence_score' => $optimized['confidence_score'] ?? 0,
                    'suggestions' => $optimized['suggestions'] ?? [],
                    'detected_intents' => $optimized['detected_intents'] ?? [],
                    'tool_recommendations' => $optimized['tool_recommendations'] ?? [],
                    'metadata' => $optimized['optimization_metadata'] ?? [],
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al optimizar las instrucciones: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Guarda las instrucciones optimizadas en el agente
     *
     * @param Request $request
     * @param string $agentUid
     * @return JsonResponse
     */
    public function save(Request $request, string $agentUid): JsonResponse
    {
        $vendorId = Auth::user()?->vendors__id;

        if (!$vendorId) {
            return response()->json([
                'success' => false,
                'error' => 'Debes estar asociado a un vendor para realizar esta acción.',
            ], 403);
        }

        $agent = AiAgent::where('uid', $agentUid)
            ->where('vendors__id', $vendorId)
            ->firstOrFail();

        // Validar la solicitud
        $validated = $request->validate([
            'raw_instructions' => 'required|string',
            'optimized_instructions' => 'required|string',
            'metadata' => 'nullable|array',
        ]);

        try {
            // Guardar ambas versiones
            $agent->custom_instructions_raw = $validated['raw_instructions'];
            $agent->custom_instructions_optimized = $validated['optimized_instructions'];

            // Guardar metadata de optimización
            if (!empty($validated['metadata'])) {
                $agent->optimization_metadata = array_merge(
                    $agent->optimization_metadata ?? [],
                    $validated['metadata']
                );
            }

            // Incrementar versión de optimización
            $agent->incrementOptimizationVersion();

            $agent->save();

            return response()->json([
                'success' => true,
                'message' => 'Instrucciones guardadas correctamente.',
                'data' => [
                    'agent_uid' => $agent->uid,
                    'optimization_version' => $agent->optimization_version,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al guardar las instrucciones: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtiene las instrucciones actuales de un agente
     *
     * @param Request $request
     * @param string $agentUid
     * @return JsonResponse
     */
    public function show(Request $request, string $agentUid): JsonResponse
    {
        $vendorId = Auth::user()?->vendors__id;

        if (!$vendorId) {
            return response()->json([
                'success' => false,
                'error' => 'Debes estar asociado a un vendor para realizar esta acción.',
            ], 403);
        }

        $agent = AiAgent::where('uid', $agentUid)
            ->where('vendors__id', $vendorId)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => [
                'raw' => $agent->custom_instructions_raw,
                'optimized' => $agent->custom_instructions_optimized,
                'effective' => $agent->getEffectiveSystemPrompt(),
                'role_type' => $agent->role_type,
                'industry_type' => $agent->industry_type,
                'optimization_version' => $agent->optimization_version,
                'requires_optimization' => $agent->requiresOptimization(),
            ],
        ]);
    }

    /**
     * Descarta la optimización y elimina las instrucciones optimizadas
     *
     * @param Request $request
     * @param string $agentUid
     * @return JsonResponse
     */
    public function discard(Request $request, string $agentUid): JsonResponse
    {
        $vendorId = Auth::user()?->vendors__id;

        if (!$vendorId) {
            return response()->json([
                'success' => false,
                'error' => 'Debes estar asociado a un vendor para realizar esta acción.',
            ], 403);
        }

        $agent = AiAgent::where('uid', $agentUid)
            ->where('vendors__id', $vendorId)
            ->firstOrFail();

        try {
            // Solo limpiar las instrucciones optimizadas, mantener las crudas
            $agent->custom_instructions_optimized = null;
            $agent->save();

            return response()->json([
                'success' => true,
                'message' => 'Instrucciones optimizadas descartadas.',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al descartar las instrucciones: ' . $e->getMessage(),
            ], 500);
        }
    }
}
