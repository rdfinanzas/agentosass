<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\AgentSimulatorService;
use App\Services\SimulatorUsageService;
use App\Models\AiAgent;
use App\Models\AgentSimulatorSession;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Exception;

/**
 * Agent Simulator Controller
 *
 * Controlador para el simulador de AI Agent.
 * Permite chatear directamente con el agente sin crear contactos/webhooks.
 *
 * @package App\Http\Controllers\Vendor
 */
class AgentSimulatorController extends Controller
{
    /**
     * Servicio del simulador.
     *
     * @var AgentSimulatorService
     */
    protected AgentSimulatorService $simulatorService;

    /**
     * Servicio de tracking de uso.
     *
     * @var SimulatorUsageService
     */
    protected SimulatorUsageService $usageService;

    /**
     * Constructor.
     */
    public function __construct(
        AgentSimulatorService $simulatorService,
        SimulatorUsageService $usageService
    ) {
        $this->simulatorService = $simulatorService;
        $this->usageService = $usageService;
    }

    /**
     * Mostrar la página principal del simulador.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        validateVendorAccess('administrative');

        $vendorId = getVendorId();
        
        // Obtener agent_id del query parameter si existe
        $selectedAgentId = $request->query('agent_id');
        
        // Obtener agentes disponibles del vendor
        $agents = $this->simulatorService->getAvailableAgents($vendorId);
        
        \Illuminate\Support\Facades\Log::info('Simulator Index Debug', [
            'vendor_id' => $vendorId,
            'agents_count' => $agents->count(),
            'selectedAgentId' => $selectedAgentId,
        ]);
        
        // Si hay un agente seleccionado por URL, solo mostrar ese
        if ($selectedAgentId) {
            $agents = $agents->filter(function($agent) use ($selectedAgentId) {
                return $agent->id == $selectedAgentId;
            });
        }

        // Obtener información de créditos
        $creditsInfo = $this->usageService->getCreditsInfo($vendorId);

        // Obtener sesiones activas recientes
        $activeSessions = $this->simulatorService->getActiveSessions($vendorId, 5);

        return view('vendor.ai-agent.agent-simulator', [
            'agents' => $agents,
            'creditsInfo' => $creditsInfo,
            'activeSessions' => $activeSessions,
            'selectedAgentId' => $selectedAgentId,
        ]);
    }

    /**
     * Crear una nueva sesión de simulación.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function createSession(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');

        $validator = Validator::make($request->all(), [
            'agent_id' => 'required|integer',
            'mode' => 'required|in:sandbox,preview',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $vendorId = getVendorId();
            $agentId = $request->input('agent_id');
            $mode = $request->input('mode', 'sandbox');

            $session = $this->simulatorService->createSession($vendorId, $agentId, $mode);

            return response()->json([
                'success' => true,
                'session' => [
                    'id' => $session->id,
                    'session_id' => $session->session_id,
                    'mode' => $session->mode,
                    'created_at' => $session->created_at,
                ],
                'credits_info' => $this->usageService->getCreditsInfo($vendorId),
            ]);

        } catch (Exception $e) {
            Log::error('Error creating simulator session', [
                'vendor_id' => getVendorId(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Enviar un mensaje a la sesión.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendMessage(Request $request): JsonResponse
    {
        validateVendorAccess('administrative');

        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'message' => 'required|string|max:5000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $sessionId = $request->input('session_id');
            $message = $request->input('message');

            $result = $this->simulatorService->sendMessage($sessionId, $message);

            return response()->json([
                'success' => true,
                'response' => $result['response'],
                'tokens_used' => $result['tokens_used'],
                'tool_calls' => $result['tool_calls'],
                'intention' => $result['intention'],
                'confidence' => $result['confidence'],
                'debug_info' => $result['debug_info'],
                'credits_info' => $result['credits_info'],
            ]);

        } catch (Exception $e) {
            Log::error('Error sending simulator message', [
                'vendor_id' => getVendorId(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Obtener historial de mensajes de una sesión.
     *
     * @param int $sessionId
     * @return JsonResponse
     */
    public function getHistory(int $sessionId): JsonResponse
    {
        validateVendorAccess('administrative');

        try {
            $vendorId = getVendorId();

            // Verificar que la sesión pertenece al vendor
            $session = AgentSimulatorSession::where('id', $sessionId)
                ->where('vendors__id', $vendorId)
                ->firstOrFail();

            $messages = $this->simulatorService->getSessionHistory($sessionId);

            return response()->json([
                'success' => true,
                'messages' => $messages,
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Sesión no encontrada',
            ], 404);

        } catch (Exception $e) {
            Log::error('Error getting simulator history', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Eliminar una sesión.
     *
     * @param int $sessionId
     * @return JsonResponse
     */
    public function deleteSession(int $sessionId): JsonResponse
    {
        validateVendorAccess('administrative');

        try {
            $vendorId = getVendorId();

            // Verificar que la sesión pertenece al vendor
            $session = AgentSimulatorSession::where('id', $sessionId)
                ->where('vendors__id', $vendorId)
                ->firstOrFail();

            $this->simulatorService->deleteSession($sessionId);

            return response()->json([
                'success' => true,
                'message' => 'Sesión eliminada correctamente',
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Sesión no encontrada',
            ], 404);

        } catch (Exception $e) {
            Log::error('Error deleting simulator session', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Obtener información de créditos del vendor.
     *
     * @return JsonResponse
     */
    public function getCreditsInfo(): JsonResponse
    {
        validateVendorAccess('administrative');

        try {
            $vendorId = getVendorId();
            $creditsInfo = $this->usageService->getCreditsInfo($vendorId);

            return response()->json([
                'success' => true,
                'credits' => $creditsInfo,
            ]);

        } catch (Exception $e) {
            Log::error('Error getting credits info', [
                'vendor_id' => getVendorId(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Completar una sesión (marcar como completada).
     *
     * @param int $sessionId
     * @return JsonResponse
     */
    public function completeSession(int $sessionId): JsonResponse
    {
        validateVendorAccess('administrative');

        try {
            $vendorId = getVendorId();

            // Verificar que la sesión pertenece al vendor
            $session = AgentSimulatorSession::where('id', $sessionId)
                ->where('vendors__id', $vendorId)
                ->firstOrFail();

            $this->simulatorService->completeSession($sessionId);

            return response()->json([
                'success' => true,
                'message' => 'Sesión completada correctamente',
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Sesión no encontrada',
            ], 404);

        } catch (Exception $e) {
            Log::error('Error completing simulator session', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
