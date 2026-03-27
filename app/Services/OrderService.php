<?php

namespace App\Services;

use App\Models\AiAgentOrder;
use App\Models\AiAgentConversation;
use Illuminate\Support\Facades\Log;

/**
 * Order Service
 *
 * Gestiona las órdenes/pedidos de los clientes
 *
 * @package App\Services
 */
class OrderService
{
    protected CustomerProfileService $customerProfileService;

    public function __construct(CustomerProfileService $customerProfileService)
    {
        $this->customerProfileService = $customerProfileService;
    }

    /**
     * Crear nueva orden
     */
    public function createOrder(
        int $conversationId,
        array $items,
        float $total,
        string $currency = 'ARS',
        ?string $deliveryType = null,
        ?string $deliveryAddress = null
    ): AiAgentOrder {
        $conversation = AiAgentConversation::find($conversationId);

        $order = AiAgentOrder::create([
            'vendors__id' => $conversation->vendors__id,
            'contacts__id' => $conversation->contacts__id,
            'conversations__id' => $conversationId,
            'order_type' => 'whatsapp',
            'items' => $items,
            'total_amount' => $total,
            'currency' => $currency,
            'payment_status' => 'pending',
            'delivery_type' => $deliveryType ?? 'pickup',
            'delivery_address' => $deliveryAddress,
            'delivery_status' => 'pending',
            'metadata' => [
                'created_via' => 'ai_agent',
            ],
        ]);

        Log::info('Order created', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'conversation_id' => $conversationId,
            'total' => $total,
        ]);

        return $order;
    }

    /**
     * Actualizar estado de pago
     */
    public function updatePayment(
        int $orderId,
        string $status,
        ?string $method = null,
        ?string $reference = null
    ): void {
        $order = AiAgentOrder::find($orderId);

        $updateData = ['payment_status' => $status];

        if ($method) {
            $updateData['payment_method'] = $method;
        }

        if ($reference) {
            $updateData['payment_reference'] = $reference;
        }

        $order->update($updateData);

        // Si el pago fue confirmado, registrar en el perfil del cliente
        if ($status === 'paid' && $order->contacts__id) {
            $this->customerProfileService->registerPurchase(
                $order->contacts__id,
                $order->vendors__id,
                (float) $order->total_amount
            );
        }

        Log::info('Order payment updated', [
            'order_id' => $orderId,
            'status' => $status,
            'method' => $method,
        ]);
    }

    /**
     * Actualizar estado de delivery
     */
    public function updateDelivery(
        int $orderId,
        array $deliveryData
    ): void {
        $order = AiAgentOrder::find($orderId);

        $updateData = [];

        if (isset($deliveryData['status'])) {
            $updateData['delivery_status'] = $deliveryData['status'];
        }

        if (isset($deliveryData['address'])) {
            $updateData['delivery_address'] = $deliveryData['address'];
        }

        if (isset($deliveryData['reference'])) {
            $updateData['delivery_reference'] = $deliveryData['reference'];
        }

        if (!empty($updateData)) {
            $order->update($updateData);
        }

        Log::info('Order delivery updated', [
            'order_id' => $orderId,
            'data' => $deliveryData,
        ]);
    }

    /**
     * Obtener estado de orden
     */
    public function getOrderStatus(int $orderId): array
    {
        $order = AiAgentOrder::with(['contact', 'conversation'])->find($orderId);

        if (!$order) {
            return [
                'success' => false,
                'error' => 'Order not found',
            ];
        }

        return [
            'success' => true,
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'total' => $order->total_amount,
                'currency' => $order->currency,
                'payment_status' => $order->payment_status,
                'payment_status_label' => $order->payment_status_label,
                'payment_method' => $order->payment_method,
                'payment_reference' => $order->payment_reference,
                'delivery_type' => $order->delivery_type,
                'delivery_address' => $order->delivery_address,
                'delivery_status' => $order->delivery_status,
                'delivery_status_label' => $order->delivery_status_label,
                'delivery_reference' => $order->delivery_reference,
                'items' => $order->items,
                'created_at' => $order->created_at->toIso8601String(),
            ],
        ];
    }

    /**
     * Obtener órdenes pendientes de pago
     */
    public function getPendingPaymentOrders(int $vendorId): array
    {
        return AiAgentOrder::byVendor($vendorId)
            ->pendingPayment()
            ->with(['contact', 'conversation'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'total' => $order->total_amount,
                    'created_at' => $order->created_at->diffForHumans(),
                    'customer' => $order->contact?->first_name ?? 'Cliente',
                ];
            })
            ->toArray();
    }

    /**
     * Obtener órdenes pendientes de delivery
     */
    public function getPendingDeliveryOrders(int $vendorId): array
    {
        return AiAgentOrder::byVendor($vendorId)
            ->where('payment_status', 'paid')
            ->where('delivery_type', 'delivery')
            ->where('delivery_status', 'pending')
            ->with(['contact', 'conversation'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'total' => $order->total_amount,
                    'delivery_address' => $order->delivery_address,
                    'items' => $order->items,
                    'customer' => $order->contact?->first_name ?? 'Cliente',
                    'customer_phone' => $order->contact?->phone_number ?? '',
                ];
            })
            ->toArray();
    }

    /**
     * Generar enlace de pago (Mercado Pago - placeholder)
     */
    public function generatePaymentLink(int $orderId, string $provider = 'mercadopago'): string
    {
        $order = AiAgentOrder::find($orderId);

        // Por ahora retornamos un placeholder
        // En producción, esto llamaría a la API de Mercado Pago o Stripe
        $paymentLink = "https://mpago.li/placeholder?order_id={$order->order_number}&amount={$order->total_amount}";

        Log::info('Payment link generated', [
            'order_id' => $orderId,
            'provider' => $provider,
            'link' => $paymentLink,
        ]);

        return $paymentLink;
    }

    /**
     * Procesar pago webhooks
     */
    public function processPaymentWebhook(string $provider, array $payload): void
    {
        // Procesar webhooks de Mercado Pago, Stripe, etc.
        // Por ahora es un placeholder

        Log::info('Payment webhook received', [
            'provider' => $provider,
            'payload' => $payload,
        ]);

        // Ejemplo para Mercado Pago:
        // if ($provider === 'mercadopago' && isset($payload['data']['id'])) {
        //     $paymentId = $payload['data']['id'];
        //     // Consultar API de MP para obtener estado
        //     // Actualizar orden correspondiente
        // }
    }

    /**
     * Cancelar orden
     */
    public function cancelOrder(int $orderId, ?string $reason = null): void
    {
        $order = AiAgentOrder::find($orderId);
        $order->markAsCancelled();

        if ($reason) {
            $order->update([
                'metadata' => array_merge($order->metadata ?? [], [
                    'cancellation_reason' => $reason,
                ]),
            ]);
        }

        Log::info('Order cancelled', [
            'order_id' => $orderId,
            'reason' => $reason,
        ]);
    }

    /**
     * Obtener resumen para el cliente
     */
    public function getOrderSummary(int $orderId): string
    {
        $order = AiAgentOrder::find($orderId);

        $lines = [];
        $lines[] = "📋 *ORDEN N°: {$order->order_number}*";
        $lines[] = "";

        foreach ($order->items as $item) {
            $lines[] = "• {$item['name']} x{$item['quantity']} = \${$item['subtotal']}";
        }

        $lines[] = "";
        $lines[] = "💰 *TOTAL: \${$order->total_amount}*";

        if ($order->delivery_type === 'delivery') {
            $lines[] = "🚚 Delivery: +\$500";
        }

        return implode("\n", $lines);
    }
}
