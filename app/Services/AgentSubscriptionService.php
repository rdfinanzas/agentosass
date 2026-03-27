<?php

namespace App\Services;

use App\Models\AiAgent;
use App\Models\AiAgentChannel;

/**
 * Servicio para validar límites de agentes y canales según suscripción
 */
class AgentSubscriptionService
{
    /**
     * Obtiene el plan actual del vendor
     *
     * @param int $vendorId
     * @return string|null 'free', 'plan_1', 'plan_2', etc.
     */
    public function getVendorPlan(int $vendorId): ?string
    {
        $subscription = getVendorCurrentActiveSubscription($vendorId);

        if (!$subscription) {
            return 'free';
        }

        // Stripe subscription
        if (isset($subscription->type)) {
            return $subscription->type;
        }

        // Manual subscription
        if (isset($subscription->plan_id)) {
            return $subscription->plan_id;
        }

        return 'free';
    }

    /**
     * Obtiene el límite de agentes para un plan desde el config
     *
     * @param string|null $plan
     * @return int -1 = ilimitado
     */
    public function getMaxAgents(?string $plan): int
    {
        $plansConfig = config('lw-plans');

        if ($plan === 'free') {
            return $plansConfig['free']['features']['ai_agents']['limit'] ?? 1;
        }

        return $plansConfig['paid'][$plan]['features']['ai_agents']['limit'] ?? -1;
    }

    /**
     * Obtiene el límite de canales para un plan desde el config
     *
     * @param string|null $plan
     * @return int -1 = ilimitado
     */
    public function getMaxChannels(?string $plan): int
    {
        $plansConfig = config('lw-plans');

        if ($plan === 'free') {
            return $plansConfig['free']['features']['ai_agent_channels']['limit'] ?? 1;
        }

        return $plansConfig['paid'][$plan]['features']['ai_agent_channels']['limit'] ?? -1;
    }

    /**
     * Verifica si el vendor puede crear más agentes
     *
     * @param int $vendorId
     * @return bool
     */
    public function canCreateAgent(int $vendorId): bool
    {
        $plan = $this->getVendorPlan($vendorId);
        $maxAgents = $this->getMaxAgents($plan);

        if ($maxAgents === -1) {
            return true; // ilimitado
        }

        $currentAgents = $this->getCurrentAgentsCount($vendorId);

        return $currentAgents < $maxAgents;
    }

    /**
     * Verifica si el vendor puede agregar más canales
     *
     * @param int $vendorId
     * @return bool
     */
    public function canAddChannel(int $vendorId): bool
    {
        $plan = $this->getVendorPlan($vendorId);
        $maxChannels = $this->getMaxChannels($plan);

        if ($maxChannels === -1) {
            return true; // ilimitado
        }

        $currentChannels = $this->getCurrentChannelsCount($vendorId);

        return $currentChannels < $maxChannels;
    }

    /**
     * Obtiene la cantidad actual de agentes del vendor
     *
     * @param int $vendorId
     * @return int
     */
    public function getCurrentAgentsCount(int $vendorId): int
    {
        return AiAgent::where('vendors__id', $vendorId)->count();
    }

    /**
     * Obtiene la cantidad actual de canales activos del vendor
     *
     * @param int $vendorId
     * @return int
     */
    public function getCurrentChannelsCount(int $vendorId): int
    {
        return AiAgentChannel::whereHas('agent', function ($query) use ($vendorId) {
            $query->where('vendors__id', $vendorId);
        })->where('is_active', true)->count();
    }

    /**
     * Verifica si un canal está en uso por otro agente
     *
     * @param int $vendorId
     * @param string $channelType 'whatsapp', 'instagram', 'messenger'
     * @param string $identifier phone_number_id, instagram_account_id, o page_id
     * @param int|null $excludeAgentId Excluir este agente de la verificación
     * @return array{in_use: bool, agent_name: string|null, agent_id: int|null}
     */
    public function isChannelInUse(int $vendorId, string $channelType, string $identifier, ?int $excludeAgentId = null): array
    {
        $column = match ($channelType) {
            'whatsapp' => 'phone_number_id',
            'instagram' => 'instagram_account_id',
            'messenger' => 'page_id',
            default => null,
        };

        if (!$column) {
            return ['in_use' => false, 'agent_name' => null, 'agent_id' => null];
        }

        $query = AiAgentChannel::whereHas('agent', function ($query) use ($vendorId) {
            $query->where('vendors__id', $vendorId);
        })->where($column, $identifier);

        if ($excludeAgentId) {
            $query->where('ai_agents__id', '!=', $excludeAgentId);
        }

        $existingChannel = $query->first();

        if (!$existingChannel) {
            return ['in_use' => false, 'agent_name' => null, 'agent_id' => null];
        }

        return [
            'in_use' => true,
            'agent_name' => $existingChannel->agent->name ?? 'Agente desconocido',
            'agent_id' => $existingChannel->ai_agents__id,
        ];
    }

    /**
     * Obtiene información de límites para mostrar en frontend
     *
     * @param int $vendorId
     * @return array
     */
    public function getLimitsInfo(int $vendorId): array
    {
        $plan = $this->getVendorPlan($vendorId);

        return [
            'plan' => $plan,
            'max_agents' => $this->getMaxAgents($plan),
            'max_channels' => $this->getMaxChannels($plan),
            'current_agents' => $this->getCurrentAgentsCount($vendorId),
            'current_channels' => $this->getCurrentChannelsCount($vendorId),
            'can_create_agent' => $this->canCreateAgent($vendorId),
            'can_add_channel' => $this->canAddChannel($vendorId),
        ];
    }
}
