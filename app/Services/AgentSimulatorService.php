<?php

namespace App\Services;

use App\Models\AgentSimulatorSession;
use App\Models\AgentSimulatorMessage;
use App\Models\AiAgent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Agent Simulator Service
 *
 * Servicio principal del simulador de AI Agent.
 * Gestiona sesiones, mensajes e interacciones con el agente.
 *
 * @package App\Services
 */
class AgentSimulatorService
{
    /**
     * Servicio de tracking de uso.
     *
     * @var SimulatorUsageService
     */
    protected SimulatorUsageService $usageService;

    /**
     * Servicio del motor de agentes.
     *
     * @var AgentEngineService
     */
    protected AgentEngineService $agentEngine;

    /**
     * Constructor.
     */
    public function __construct(
        SimulatorUsageService $usageService,
        AgentEngineService $agentEngine
    ) {
        $this->usageService = $usageService;
        $this->agentEngine = $agentEngine;
    }

    /**
     * Crear una nueva sesión de simulación.
     *
     * @param int $vendorId
     * @param int $agentId
     * @param string $mode sandbox|preview
     * @return AgentSimulatorSession
     * @throws Exception
     */
    public function createSession(int $vendorId, int $agentId, string $mode = 'sandbox'): AgentSimulatorSession
    {
        // Verificar que el agente existe y pertenece al vendor
        $agent = AiAgent::where('id', $agentId)
            ->where('vendors__id', $vendorId)
            ->first();

        if (!$agent) {
            throw new Exception('Agente no encontrado o no autorizado.');
        }

        // Verificar créditos
        $creditsInfo = $this->usageService->getCreditsInfo($vendorId);
        if ($creditsInfo['is_exhausted']) {
            throw new Exception('Has alcanzado tu límite mensual de tokens. ' .
                'Actualiza tu plan para continuar usando el simulador.');
        }

        // Crear sesión
        $session = AgentSimulatorSession::createNew($vendorId, $agentId, $mode);

        // Incrementar contador de sesiones
        $this->usageService->incrementSessionCount($vendorId);

        Log::info('Simulator session created', [
            'vendor_id' => $vendorId,
            'agent_id' => $agentId,
            'session_id' => $session->session_id,
            'mode' => $mode,
        ]);

        return $session;
    }

    /**
     * Enviar un mensaje al agente en la sesión.
     *
     * @param int $sessionId
     * @param string $message
     * @return array
     * @throws Exception
     */
    public function sendMessage(int $sessionId, string $message): array
    {
        $session = AgentSimulatorSession::find($sessionId);

        if (!$session) {
            throw new Exception('Sesión no encontrada.');
        }

        if ($session->status !== 'active') {
            throw new Exception('La sesión no está activa.');
        }

        // Verificar créditos antes de procesar
        $estimatedTokens = $this->estimateMessageTokens($message);
        if (!$this->usageService->hasEnoughCredits($session->vendors__id, $estimatedTokens)) {
            throw new Exception('No tienes suficientes créditos para este mensaje. ' .
                'Actualiza tu plan para continuar.');
        }

        try {
            DB::beginTransaction();

            // Guardar mensaje del usuario
            AgentSimulatorMessage::createIncoming($sessionId, $message, 0);

            // Procesar mensaje con el agente en modo sandbox
            $response = $this->agentEngine->processMessage(
                vendorId: $session->vendors__id,
                userMessage: $message,
                contactId: null,
                sessionId: $session->session_id,
                mode: 'sandbox'
            );

            // Guardar respuesta del asistente
            AgentSimulatorMessage::createOutgoing(
                $sessionId,
                $response['response'],
                $response['tokens_used'] ?? 0,
                $response['tool_calls'] ?? null,
                $response['intention'] ?? null,
                $response['confidence'] ?? null,
                $response['debug_info'] ?? null
            );

            // Actualizar stats de sesión
            $session->updateStats(
                $response['tokens_used'] ?? 0,
                !empty($response['tool_calls']) ? 1 : 0
            );

            // Tracking de uso ya se hace en processSandboxMessage
            // pero necesitamos asegurarnos de incluir los tokens del mensaje del usuario
            $this->usageService->trackTokens(
                $session->vendors__id,
                $response['tokens_used'] ?? 0,
                messages: 2,
                tools: !empty($response['tool_calls']) ? 1 : 0
            );

            DB::commit();

            Log::info('Simulator message processed', [
                'session_id' => $sessionId,
                'tokens_used' => $response['tokens_used'] ?? 0,
            ]);

            return [
                'response' => $response['response'],
                'tokens_used' => $response['tokens_used'] ?? 0,
                'tool_calls' => $response['tool_calls'] ?? null,
                'intention' => $response['intention'] ?? null,
                'confidence' => $response['confidence'] ?? null,
                'debug_info' => $response['debug_info'] ?? null,
                'credits_info' => $this->usageService->getCreditsInfo($session->vendors__id),
            ];

        } catch (Exception $e) {
            DB::rollBack();
            $session->markAsError();
            Log::error('Error processing simulator message', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Obtener historial de mensajes de una sesión.
     *
     * @param int $sessionId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getSessionHistory(int $sessionId)
    {
        return AgentSimulatorMessage::where('agent_simulator_session_id', $sessionId)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Obtener estadísticas de una sesión.
     *
     * @param int $sessionId
     * @return array
     */
    public function getSessionStats(int $sessionId): array
    {
        $session = AgentSimulatorSession::find($sessionId);

        if (!$session) {
            throw new Exception('Sesión no encontrada.');
        }

        $messages = $this->getSessionHistory($sessionId);

        $toolExecutions = 0;
        foreach ($messages as $message) {
            if ($message->hasToolCalls()) {
                $toolExecutions++;
            }
        }

        return [
            'session_id' => $session->session_id,
            'mode' => $session->mode,
            'status' => $session->status,
            'message_count' => $session->message_count,
            'tokens_used' => $session->tokens_used,
            'tools_executed' => $session->tools_executed,
            'created_at' => $session->created_at,
            'updated_at' => $session->updated_at,
            'ai_agent' => $session->aiAgent,
        ];
    }

    /**
     * Eliminar una sesión.
     *
     * @param int $sessionId
     * @return bool
     */
    public function deleteSession(int $sessionId): bool
    {
        $session = AgentSimulatorSession::find($sessionId);

        if (!$session) {
            return false;
        }

        return $session->delete();
    }

    /**
     * Obtener información de créditos del vendor.
     *
     * @param int $vendorId
     * @return array
     */
    public function getCreditsStatus(int $vendorId): array
    {
        return $this->usageService->getCreditsInfo($vendorId);
    }

    /**
     * Obtener sesiones activas del vendor.
     *
     * @param int $vendorId
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getActiveSessions(int $vendorId, int $limit = 10)
    {
        return AgentSimulatorSession::where('vendors__id', $vendorId)
            ->where('status', 'active')
            ->with('aiAgent')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Marcar sesión como completada.
     *
     * @param int $sessionId
     * @return bool
     */
    public function completeSession(int $sessionId): bool
    {
        $session = AgentSimulatorSession::find($sessionId);

        if (!$session) {
            return false;
        }

        return $session->markAsCompleted();
    }

    /**
     * Estimar tokens que consumirá un mensaje.
     *
     * @param string $message
     * @return int
     */
    protected function estimateMessageTokens(string $message): int
    {
        // Estimación conservadora: prompt + completion
        $calculator = app(TokenCalculatorService::class);
        $promptTokens = $calculator->estimateTokens($message);

        // Estimar que la respuesta será similar al prompt
        return $promptTokens * 2;
    }

    /**
     * Obtener agentes disponibles del vendor.
     *
     * @param int $vendorId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAvailableAgents(int $vendorId)
    {
        $agents = AiAgent::where('vendors__id', $vendorId)
            ->where('status', 1)
            ->select('id', 'name', 'industry_type')
            ->get();
        
        return $agents;
    }
}
