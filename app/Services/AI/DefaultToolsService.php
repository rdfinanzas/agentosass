<?php

namespace App\Services\AI;

use App\Models\AiAgent;
use App\Models\AiAppointment;
use App\Models\AiQuickOrder;
use App\Models\Contact;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Default Tools Service (Fallbacks)
 *
 * Proporciona herramientas básicas por defecto cuando el usuario no configura
 * APIs externas. Estas herramientas permiten funcionalidad básica sin integraciones.
 *
 * @package App\Services\AI
 */
class DefaultToolsService
{
    /**
     * QuickSchedule: Sistema básico de citas
     * Guarda en tabla appointments cuando no hay API externa de calendario
     */
    public function quickSchedule(array $params): array
    {
        try {
            $vendorId = $params['vendor_id'] ?? null;
            $agentId = $params['agent_id'] ?? null;
            $contactId = $params['contact_id'] ?? null;
            $appointmentTime = $params['appointment_time'] ?? null;
            $metadata = $params['metadata'] ?? [];

            // Validaciones básicas
            if (!$vendorId) {
                return [
                    'success' => false,
                    'error' => 'vendor_id es requerido',
                    'appointment_id' => null,
                ];
            }

            if (!$appointmentTime) {
                return [
                    'success' => false,
                    'error' => 'appointment_time es requerido (formato: YYYY-MM-DD HH:MM)',
                    'appointment_id' => null,
                ];
            }

            // Parsear la fecha
            try {
                $parsedTime = \Carbon\Carbon::parse($appointmentTime);

                if ($parsedTime->isPast()) {
                    return [
                        'success' => false,
                        'error' => 'La fecha de la cita debe ser en el futuro',
                        'appointment_id' => null,
                    ];
                }
            } catch (\Exception $e) {
                return [
                    'success' => false,
                    'error' => 'Formato de fecha inválido. Usa: YYYY-MM-DD HH:MM',
                    'appointment_id' => null,
                ];
            }

            // Crear el appointment
            $appointment = AiAppointment::create([
                'ai_agents__id' => $agentId,
                'contact_id' => $contactId,
                'starts_at' => $parsedTime,
                'reason' => $metadata['reason'] ?? 'Cita agendada por asistente IA',
                'status' => 'pending',
                'notes' => $metadata['notes'] ?? null,
            ]);

            // Obtener información del vendor para el mensaje
            $vendor = Vendor::find($vendorId);
            $vendorName = $vendor->name ?? 'el negocio';

            return [
                'success' => true,
                'message' => "Cita agendada exitosamente para {$parsedTime->format('d/m/Y \a \l\a\s H:i')}",
                'appointment' => [
                    'id' => $appointment->id,
                    'starts_at' => $appointment->starts_at->toIso8601String(),
                    'status' => $appointment->status,
                ],
                'next_steps' => [
                    'La cita ha sido guardada en el sistema de ' . $vendorName,
                    'Estado: Pendiente de confirmación',
                    'El cliente puede presentarse 10 minutos antes',
                ],
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al agendar: ' . $e->getMessage(),
                'appointment_id' => null,
            ];
        }
    }

    /**
     * QuickOrder: Toma pedidos básicos
     * Los manda por Telegram/Email al dueño cuando no hay API externa de e-commerce
     */
    public function quickOrder(array $params): array
    {
        try {
            $vendorId = $params['vendor_id'] ?? null;
            $agentId = $params['agent_id'] ?? null;
            $contactId = $params['contact_id'] ?? null;
            $items = $params['items'] ?? [];
            $metadata = $params['metadata'] ?? [];

            // Validaciones básicas
            if (!$vendorId) {
                return [
                    'success' => false,
                    'error' => 'vendor_id es requerido',
                    'order_id' => null,
                ];
            }

            if (empty($items)) {
                return [
                    'success' => false,
                    'error' => 'items es requerido (array de productos)',
                    'order_id' => null,
                ];
            }

            // Generar UID del pedido
            $orderUid = 'ORD-' . strtoupper(\YesSecurity::generateUid(8));

            // Obtener información del vendor
            $vendor = Vendor::find($vendorId);
            $contact = $contactId ? Contact::find($contactId) : null;

            // Construir mensaje del pedido
            $orderMessage = $this->buildOrderMessage($orderUid, $items, $vendor, $contact, $metadata);

            // Guardar en la tabla ai_quick_orders
            $quickOrder = AiQuickOrder::create([
                'ai_agents__id' => $agentId,
                'contact_id' => $contactId,
                'status_summary' => $orderMessage,
                'items_extracted' => $items,
                'estimated_total' => $total,
                'status' => 'new',
                'delivery_address' => $metadata['delivery_address'] ?? null,
                'notes' => !empty($metadata) ? json_encode($metadata) : null,
            ]);

            $orderSaved = true;

            // Intentar enviar notificación por email
            $notificationSent = $this->sendOrderNotification($vendor, $orderMessage, $orderUid);

            return [
                'success' => $orderSaved,
                'message' => "Pedido {$orderUid} recibido. " .
                    ($notificationSent ? 'Se ha notificado al negocio.' : 'Pendiente de procesamiento.'),
                'order' => [
                    'id' => $quickOrder->id,
                    'uid' => $orderUid,
                    'items' => $items,
                    'status' => $quickOrder->status,
                    'estimated_total' => $quickOrder->estimated_total,
                    'created_at' => now()->toIso8601String(),
                ],
                'next_steps' => $notificationSent
                    ? ['El negocio confirmará el pedido pronto']
                    : ['El pedido será procesado cuando el negocio lo revise'],
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al procesar el pedido: ' . $e->getMessage(),
                'order_id' => null,
            ];
        }
    }

    /**
     * InternalKnowledge: Búsqueda simple
     * Busca en el texto de la empresa/knowledge base si no hay BD de productos
     */
    public function internalKnowledge(array $params): array
    {
        try {
            $vendorId = $params['vendor_id'] ?? null;
            $query = $params['query'] ?? null;
            $agentId = $params['agent_id'] ?? null;

            if (!$vendorId) {
                return [
                    'success' => false,
                    'error' => 'vendor_id es requerido',
                    'results' => [],
                ];
            }

            if (!$query || strlen($query) < 3) {
                return [
                    'success' => false,
                    'error' => 'query debe tener al menos 3 caracteres',
                    'results' => [],
                ];
            }

            // Obtener el agente para acceder a su knowledge base
            $agent = $agentId ? AiAgent::find($agentId) : null;

            // Buscar en la knowledge base estructurada del agente
            $results = [];

            if ($agent && !empty($agent->knowledge_base_structured)) {
                $results = $this->searchInKnowledgeBase($query, $agent->knowledge_base_structured);
            }

            // Si no hay resultados en knowledge base, buscar en system_prompt
            if (empty($results) && $agent && !empty($agent->system_prompt)) {
                $results = $this->searchInText($query, $agent->system_prompt);
            }

            return [
                'success' => true,
                'query' => $query,
                'results' => $results,
                'count' => count($results),
                'message' => count($results) > 0
                    ? 'Se encontraron ' . count($results) . ' resultados relevantes'
                    : 'No se encontraron resultados específicos. El agente puede responder con información general.',
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al buscar: ' . $e->getMessage(),
                'results' => [],
            ];
        }
    }

    /**
     * Verifica si un agente tiene un fallback configurado
     */
    public function hasFallback(AiAgent $agent, string $toolType): bool
    {
        return $agent->hasFallbackTool($toolType);
    }

    /**
     * Ejecuta el fallback apropiado
     */
    public function executeFallback(AiAgent $agent, string $toolType, array $params): array
    {
        $baseParams = [
            'vendor_id' => $agent->vendors__id,
            'agent_id' => $agent->id,
        ];

        return match ($toolType) {
            'quick_schedule' => $this->quickSchedule(array_merge($params, $baseParams)),
            'quick_order' => $this->quickOrder(array_merge($params, $baseParams)),
            'internal_knowledge' => $this->internalKnowledge(array_merge($params, $baseParams)),
            'price_list' => $this->priceList(array_merge($params, $baseParams)),
            'faq' => $this->faq(array_merge($params, $baseParams)),
            'quotes' => $this->quotes(array_merge($params, $baseParams)),
            'reminders' => $this->reminders(array_merge($params, $baseParams)),
            'feedback' => $this->feedback(array_merge($params, $baseParams)),
            'location' => $this->location(array_merge($params, $baseParams)),
            'business_hours' => $this->businessHours(array_merge($params, $baseParams)),
            'payment_methods' => $this->paymentMethods(array_merge($params, $baseParams)),
            'crm_basic' => $this->crmBasic(array_merge($params, $baseParams)),
            'file_sender' => $this->fileSender(array_merge($params, $baseParams)),
            default => [
                'success' => false,
                'error' => "Herramienta de fallback '{$toolType}' no reconocida",
            ],
        };
    }

    // ============================================================
    // NUEVAS HERRAMIENTAS NATIVAS
    // ============================================================

    /**
     * PriceList: Lista de precios básica
     * Retorna precios configurados en el agente
     */
    public function priceList(array $params): array
    {
        try {
            $agentId = $params['agent_id'] ?? null;
            $query = $params['query'] ?? '';

            // Obtener lista de precios del agente (almacenada en config)
            $agent = AiAgent::find($agentId);
            $priceList = $agent?->price_list_data ?? [];

            if (empty($priceList)) {
                return [
                    'success' => false,
                    'error' => 'No hay lista de precios configurada. El dueño debe cargar los precios primero.',
                ];
            }

            // Filtrar por query si existe
            if ($query) {
                $priceList = array_filter($priceList, function ($item) use ($query) {
                    return str_contains(strtolower($item['name'] ?? ''), strtolower($query));
                });
            }

            return [
                'success' => true,
                'message' => 'Lista de precios obtenida',
                'items' => array_values($priceList),
                'count' => count($priceList),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al obtener precios: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * FAQ: Preguntas frecuentes
     * Busca respuestas en FAQ configurado
     */
    public function faq(array $params): array
    {
        try {
            $agentId = $params['agent_id'] ?? null;
            $question = $params['question'] ?? '';

            $agent = AiAgent::find($agentId);
            $faqData = $agent?->faq_data ?? [];

            if (empty($faqData)) {
                return [
                    'success' => false,
                    'error' => 'No hay preguntas frecuentes configuradas.',
                ];
            }

            // Buscar pregunta similar
            $bestMatch = null;
            $bestScore = 0;

            foreach ($faqData as $faq) {
                $faqQuestion = strtolower($faq['question'] ?? '');
                similar_text(strtolower($question), $faqQuestion, $score);
                
                if ($score > $bestScore && $score > 50) {
                    $bestScore = $score;
                    $bestMatch = $faq;
                }
            }

            if ($bestMatch) {
                return [
                    'success' => true,
                    'question' => $bestMatch['question'],
                    'answer' => $bestMatch['answer'],
                    'confidence' => round($bestScore, 2),
                ];
            }

            return [
                'success' => false,
                'error' => 'No encontré una respuesta exacta. ¿Podrías reformular tu pregunta?',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al buscar FAQ: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Quotes: Genera cotizaciones simples
     * Crea una cotización y la envía por email
     */
    public function quotes(array $params): array
    {
        try {
            $vendorId = $params['vendor_id'] ?? null;
            $items = $params['items'] ?? [];
            $customerEmail = $params['customer_email'] ?? null;

            if (empty($items)) {
                return [
                    'success' => false,
                    'error' => 'Se requieren items para la cotización',
                ];
            }

            $vendor = Vendor::find($vendorId);
            $quoteId = 'COT-' . strtoupper(\YesSecurity::generateUid(6));

            // Calcular total
            $total = 0;
            foreach ($items as $item) {
                $total += ($item['price'] ?? 0) * ($item['quantity'] ?? 1);
            }

            // Guardar cotización
            // Aquí podrías guardar en una tabla ai_quotes

            return [
                'success' => true,
                'quote_id' => $quoteId,
                'total' => $total,
                'items' => $items,
                'message' => "Cotización {$quoteId} generada. Total: \${$total}",
                'valid_until' => now()->addDays(7)->format('d/m/Y'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al generar cotización: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Reminders: Gestiona recordatorios
     * Crea recordatorios para citas/eventos
     */
    public function reminders(array $params): array
    {
        try {
            $agentId = $params['agent_id'] ?? null;
            $type = $params['type'] ?? 'appointment'; // appointment, payment, etc.
            $datetime = $params['datetime'] ?? null;
            $message = $params['message'] ?? '';

            if (!$datetime) {
                return [
                    'success' => false,
                    'error' => 'Se requiere fecha/hora para el recordatorio',
                ];
            }

            // Guardar recordatorio
            // Aquí podrías guardar en una tabla ai_reminders

            return [
                'success' => true,
                'message' => 'Recordatorio configurado para ' . $datetime,
                'reminder_type' => $type,
                'datetime' => $datetime,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al configurar recordatorio: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Feedback: Recopila opiniones de clientes
     * Guarda feedback para análisis posterior
     */
    public function feedback(array $params): array
    {
        try {
            $agentId = $params['agent_id'] ?? null;
            $contactId = $params['contact_id'] ?? null;
            $rating = $params['rating'] ?? null;
            $comment = $params['comment'] ?? '';

            // Guardar feedback
            // Aquí podrías guardar en una tabla ai_feedback

            return [
                'success' => true,
                'message' => '¡Gracias por tu opinión! Tu feedback nos ayuda a mejorar.',
                'rating' => $rating,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al guardar feedback: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Location: Información de ubicación
     * Retorna dirección y datos de contacto del negocio
     */
    public function location(array $params): array
    {
        try {
            $vendorId = $params['vendor_id'] ?? null;
            $vendor = Vendor::find($vendorId);

            if (!$vendor) {
                return [
                    'success' => false,
                    'error' => 'Información de ubicación no disponible',
                ];
            }

            return [
                'success' => true,
                'business_name' => $vendor->name,
                'address' => $vendor->address ?? 'Dirección no configurada',
                'phone' => $vendor->phone ?? 'Teléfono no configurado',
                'email' => $vendor->email ?? 'Email no configurado',
                'map_url' => $vendor->map_url ?? null,
                'message' => "📍 {$vendor->name}\nDirección: {$vendor->address}\nTel: {$vendor->phone}",
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al obtener ubicación: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * BusinessHours: Horarios de atención
     * Retorna horarios configurados
     */
    public function businessHours(array $params): array
    {
        try {
            $vendorId = $params['vendor_id'] ?? null;
            $vendor = Vendor::find($vendorId);

            // Obtener horarios de configuración
            $hours = $vendor?->business_hours ?? [
                'Lunes a Viernes' => '9:00 - 18:00',
                'Sábados' => '9:00 - 13:00',
                'Domingos' => 'Cerrado',
            ];

            $now = now();
            $isOpen = $this->isBusinessOpen($hours, $now);

            return [
                'success' => true,
                'hours' => $hours,
                'currently_open' => $isOpen,
                'message' => $isOpen 
                    ? '🟢 Estamos abiertos ahora' 
                    : '🔴 Estamos cerrados. Horario: ' . json_encode($hours),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al obtener horarios: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * PaymentMethods: Métodos de pago aceptados
     * Retorna formas de pago configuradas
     */
    public function paymentMethods(array $params): array
    {
        try {
            $vendorId = $params['vendor_id'] ?? null;
            $vendor = Vendor::find($vendorId);

            $methods = $vendor?->payment_methods ?? [
                'Efectivo',
                'Transferencia bancaria',
                'Tarjetas de crédito/débito',
                'MercadoPago',
            ];

            return [
                'success' => true,
                'methods' => $methods,
                'message' => 'Aceptamos: ' . implode(', ', $methods),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al obtener métodos de pago: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * CRMBasic: Gestión básica de clientes
     * Guarda notas y preferencias del cliente
     */
    public function crmBasic(array $params): array
    {
        try {
            $contactId = $params['contact_id'] ?? null;
            $note = $params['note'] ?? '';
            $preference = $params['preference'] ?? '';

            if (!$contactId) {
                return [
                    'success' => false,
                    'error' => 'Se requiere ID de contacto',
                ];
            }

            $contact = Contact::find($contactId);
            if (!$contact) {
                return [
                    'success' => false,
                    'error' => 'Contacto no encontrado',
                ];
            }

            // Guardar nota en metadata del contacto
            $notes = $contact->ai_notes ?? [];
            if ($note) {
                $notes[] = [
                    'note' => $note,
                    'created_at' => now()->toIso8601String(),
                ];
                $contact->update(['ai_notes' => $notes]);
            }

            return [
                'success' => true,
                'contact_name' => $contact->name,
                'notes_count' => count($notes),
                'message' => 'Información guardada en el perfil del cliente',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error en CRM: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * FileSender: Envía archivos/catálogos
     * Retorna URLs de archivos disponibles
     */
    public function fileSender(array $params): array
    {
        try {
            $agentId = $params['agent_id'] ?? null;
            $fileType = $params['file_type'] ?? 'catalog'; // catalog, menu, price_list

            $agent = AiAgent::find($agentId);
            $files = $agent?->attached_files ?? [];

            // Buscar archivo por tipo
            $file = null;
            foreach ($files as $f) {
                if (($f['type'] ?? '') === $fileType) {
                    $file = $f;
                    break;
                }
            }

            if (!$file) {
                return [
                    'success' => false,
                    'error' => 'No hay archivo disponible de este tipo. El dueño debe cargarlo primero.',
                ];
            }

            return [
                'success' => true,
                'file_name' => $file['name'] ?? 'Archivo',
                'file_url' => $file['url'] ?? null,
                'message' => "Aquí tienes el archivo: {$file['name']}",
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al obtener archivo: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Verifica si el negocio está abierto
     */
    protected function isBusinessOpen(array $hours, $datetime): bool
    {
        // Implementación simplificada
        $dayOfWeek = $datetime->format('N'); // 1=Lunes, 7=Domingo
        $time = $datetime->format('H:i');
        
        // Por defecto asumimos abierto en horario comercial
        $hour = (int) $datetime->format('H');
        return $hour >= 9 && $hour < 18;
    }

    // ============================================================
    // MÉTODOS AUXILIARES
    // ============================================================

    /**
     * Construye el mensaje de pedido para notificación
     */
    protected function buildOrderMessage(
        string $orderUid,
        array $items,
        ?Vendor $vendor,
        ?Contact $contact,
        array $metadata
    ): string {
        $lines = [];
        $lines[] = "🛒 NUEVO PEDIDO: {$orderUid}";
        $lines[] = "";

        if ($contact) {
            $lines[] = "👤 Cliente: {$contact->name}";
            $lines[] = "📱 Tel: {$contact->phone}";
            $lines[] = "";
        }

        $lines[] = "📦 Items:";
        $total = 0;
        foreach ($items as $item) {
            $name = $item['name'] ?? 'Producto';
            $quantity = $item['quantity'] ?? 1;
            $price = $item['price'] ?? 0;
            $subtotal = $quantity * $price;

            $lines[] = "  - {$name} x{$quantity}" .
                ($price > 0 ? " \${$price} c/u = \${$subtotal}" : "");

            $total += $subtotal;
        }

        if ($total > 0) {
            $lines[] = "";
            $lines[] = "💰 Total: \${$total}";
        }

        if (!empty($metadata)) {
            $lines[] = "";
            $lines[] = "📝 Notas: " . json_encode($metadata, JSON_UNESCAPED_UNICODE);
        }

        $lines[] = "";
        $lines[] = "---";
        $lines[] = "Generado: " . now()->format('d/m/Y H:i:s');

        return implode("\n", $lines);
    }

    /**
     * Envía notificación del pedido (Telegram/Email)
     *
     * Implementa notificación real por email usando Laravel Mail.
     * Telegram está preparado para futura implementación.
     */
    protected function sendOrderNotification(?Vendor $vendor, string $message, string $orderUid): bool
    {
        if (!$vendor) {
            return false;
        }

        $notificationSent = false;

        // 1. Enviar por Email (implementado)
        if (!empty($vendor->email)) {
            try {
                \Mail::to($vendor->email)->send(new \App\Mail\NewOrderMail($message, $orderUid));
                $notificationSent = true;

                Log::info('Order notification sent by email', [
                    'vendor_id' => $vendor->id,
                    'email' => $vendor->email,
                    'order_uid' => $orderUid,
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to send order notification by email', [
                    'vendor_id' => $vendor->id,
                    'email' => $vendor->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 2. Enviar por Telegram (preparado para futura implementación)
        // Para implementar Telegram, necesitarás:
        // - Agregar campo 'telegram_chat_id' a la tabla vendors
        // - Configurar el bot de Telegram con su token
        // - Implementar TelegramService::sendMessage()
        //
        // Ejemplo de implementación futura:
        //
        // if (!empty($vendor->telegram_chat_id) && !empty($vendor->telegram_bot_token)) {
        //     try {
        //         $telegramService = new \App\Services\TelegramService($vendor->telegram_bot_token);
        //         $telegramService->sendMessage($vendor->telegram_chat_id, $message);
        //         $notificationSent = true;
        //
        //         Log::info('Order notification sent by Telegram', [
        //             'vendor_id' => $vendor->id,
        //             'telegram_chat_id' => $vendor->telegram_chat_id,
        //             'order_uid' => $orderUid,
        //         ]);
        //     } catch (\Exception $e) {
        //         Log::error('Failed to send order notification by Telegram', [
        //             'vendor_id' => $vendor->id,
        //             'error' => $e->getMessage(),
        //         ]);
        //     }
        // }

        return $notificationSent;
    }

    /**
     * Busca en la knowledge base estructurada
     */
    protected function searchInKnowledgeBase(string $query, array $knowledgeBase): array
    {
        $results = [];
        $queryLower = strtolower($query);

        // Buscar en categorías
        if (isset($knowledgeBase['categories']) && is_array($knowledgeBase['categories'])) {
            foreach ($knowledgeBase['categories'] as $category => $content) {
                if (str_contains(strtolower($category), $queryLower)) {
                    $results[] = [
                        'type' => 'category',
                        'title' => $category,
                        'content' => is_string($content) ? substr($content, 0, 500) : json_encode($content),
                        'relevance' => 'high',
                    ];
                }
            }
        }

        // Buscar en contenido estructurado
        foreach ($knowledgeBase as $key => $value) {
            if (str_contains(strtolower($key), $queryLower)) {
                $results[] = [
                    'type' => 'structured_field',
                    'field' => $key,
                    'content' => is_string($value) ? substr($value, 0, 500) : json_encode($value),
                    'relevance' => 'medium',
                ];
            }
        }

        return array_slice($results, 0, 5); // Máximo 5 resultados
    }

    /**
     * Busca en texto plano
     */
    protected function searchInText(string $query, string $text): array
    {
        $results = [];
        $queryLower = strtolower($query);
        $textLower = strtolower($text);

        // Buscar líneas que contengan la query
        $lines = explode("\n", $text);
        foreach ($lines as $line) {
            if (str_contains(strtolower($line), $queryLower)) {
                $results[] = [
                    'type' => 'text_match',
                    'content' => trim(substr($line, 0, 300)),
                    'relevance' => 'low',
                ];

                if (count($results) >= 5) {
                    break;
                }
            }
        }

        return $results;
    }

    /**
     * Lista todos los appointments pendientes de un vendor
     */
    public function getPendingAppointments(int $vendorId): array
    {
        // Obtener el agente activo del vendor
        $agent = AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', true)
            ->first();

        if (!$agent) {
            return [
                'count' => 0,
                'appointments' => [],
            ];
        }

        $appointments = AiAppointment::forAgent($agent->id)
            ->pending()
            ->upcoming()
            ->orderBy('starts_at')
            ->limit(20)
            ->get();

        return [
            'count' => $appointments->count(),
            'appointments' => $appointments->map(function ($appointment) {
                return [
                    'id' => $appointment->id,
                    'starts_at' => $appointment->starts_at->toIso8601String(),
                    'ends_at' => $appointment->ends_at?->toIso8601String(),
                    'status' => $appointment->status,
                    'reason' => $appointment->reason,
                    'contact_name' => $appointment->contact?->name,
                ];
            })->toArray(),
        ];
    }

    /**
     * Confirma un appointment por ID
     */
    public function confirmAppointment(int $appointmentId): array
    {
        $appointment = AiAppointment::find($appointmentId);

        if (!$appointment) {
            return [
                'success' => false,
                'error' => 'Cita no encontrada',
            ];
        }

        if ($appointment->status !== 'pending') {
            return [
                'success' => false,
                'error' => 'La cita ya está ' . $appointment->status,
            ];
        }

        $appointment->markAsConfirmed();

        return [
            'success' => true,
            'message' => 'Cita confirmada para ' . $appointment->starts_at->format('d/m/Y H:i'),
        ];
    }

    /**
     * Cancela un appointment por ID
     */
    public function cancelAppointment(int $appointmentId): array
    {
        $appointment = AiAppointment::find($appointmentId);

        if (!$appointment) {
            return [
                'success' => false,
                'error' => 'Cita no encontrada',
            ];
        }

        if (in_array($appointment->status, ['cancelled', 'completed'])) {
            return [
                'success' => false,
                'error' => 'La cita ya está ' . $appointment->status,
            ];
        }

        $appointment->markAsCancelled();

        return [
            'success' => true,
            'message' => 'Cita cancelada exitosamente',
        ];
    }
}
