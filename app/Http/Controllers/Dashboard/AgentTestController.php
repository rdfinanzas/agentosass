<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\AgentEngineService;
use App\Services\SimulatorUsageService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Agent Test Controller
 *
 * Simulador directo para testing de AI Agent sin simulación de webhooks Meta.
 * El usuario chatea directamente con la IA para probar su bot antes de producción.
 */
class AgentTestController extends Controller
{
    protected AgentEngineService $agentEngine;
    protected SimulatorUsageService $usageService;

    public function __construct(AgentEngineService $agentEngine, SimulatorUsageService $usageService)
    {
        $this->agentEngine = $agentEngine;
        $this->usageService = $usageService;
    }

    /**
     * Show the Agent Test view
     */
    public function index()
    {
        // CRITICAL FIX: Use auth()->user()->vendors__id directly to avoid vendor confusion
        $vendorId = auth()->user()->vendors__id;

        if (!$vendorId) {
            return redirect()->route('vendor.dashboard')
                ->with('error', 'No tienes un vendor asignado. Contacta al administrador.');
        }

        $creditsInfo = $this->usageService->getCreditsInfo($vendorId);

        // Get vendor's AI Agents - ONLY is_active agents
        $agents = \App\Models\AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', 1)
            ->get(['id', 'name', 'industry_type', 'system_prompt', 'uid']);

        return view('central.dashboard.agent-test', [
            'creditsInfo' => $creditsInfo,
            'vendorId' => $vendorId,
            'agents' => $agents,
        ]);
    }

    /**
     * Get current vendor's simulator credits info
     */
    public function getCreditsInfo(): JsonResponse
    {
        try {
            $vendorId = auth()->user()->vendors__id;
            $creditsInfo = $this->usageService->getCreditsInfo($vendorId);

            return response()->json([
                'success' => true,
                'data' => $creditsInfo,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Send message directly to AI Agent (no Meta webhook simulation)
     */
    public function sendMessage(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'message' => 'required|string|max:5000',
                'history' => 'array', // Historial de conversación
                'history.*.role' => 'required|string|in:user,assistant',
                'history.*.content' => 'required|string',
            ]);

            // CRITICAL FIX: Use auth()->user()->vendors__id directly to avoid vendor confusion
            $vendorId = auth()->user()->vendors__id;

            if (!$vendorId) {
                return response()->json([
                    'success' => false,
                    'error' => 'No tienes un vendor asignado.',
                ], 403);
            }

            $message = trim($request->message);
            $history = $request->input('history', []);

            // Check credits
            $creditsInfo = $this->usageService->getCreditsInfo($vendorId);

            if ($creditsInfo['is_exhausted']) {
                return response()->json([
                    'success' => false,
                    'error' => 'Has agotado tus créditos del simulador (' . $creditsInfo['limit'] . ' tokens/mes). Actualiza tu plan para continuar.',
                ], 403);
            }

            // Process message directly with AI Agent (with history)
            $result = $this->agentEngine->processDirectTest($vendorId, $message, $history);

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'] ?? 'Error al procesar el mensaje',
                ], 500);
            }

            // Track token usage
            $tokensUsed = $result['tokens_used'] ?? 0;
            $this->usageService->trackTokens($vendorId, $tokensUsed, 1, 0);

            // Return response
            return response()->json([
                'success' => true,
                'data' => [
                    'user_message' => $message,
                    'agent_response' => $result['response'] ?? '',
                    'tokens_used' => $tokensUsed,
                    'credits_remaining' => $creditsInfo['remaining'] - $tokensUsed,
                    'debug_info' => $result['debug_info'] ?? null,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Clear chat session
     */
    public function clearSession(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Sesión limpiada',
        ]);
    }
}
