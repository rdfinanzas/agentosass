<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Intention Detection Service
 *
 * Detecta la intención del usuario en los mensajes
 *
 * @package App\Services
 */
class IntentionDetectionService
{
    /**
     * Intenciones soportadas
     */
    const INTENTION_GREETING = 'greeting';
    const INTENTION_FAREWELL = 'farewell';
    const INTENTION_PRODUCT_INQUIRY = 'product_inquiry';
    const INTENTION_STOCK_CHECK = 'stock_check';
    const INTENTION_PRICE_INQUIRY = 'price_inquiry';
    const INTENTION_PURCHASE = 'purchase';
    const INTENTION_APPOINTMENT = 'appointment';
    const INTENTION_RESERVATION = 'reservation';
    const INTENTION_INFO_REQUEST = 'info_request';
    const INTENTION_SUPPORT = 'support';
    const INTENTION_UNKNOWN = 'unknown';

    /**
     * Patrones de detección por intención
     */
    protected array $patterns = [
        self::INTENTION_GREETING => [
            '/\b(hola|buenos d[íi]as|buenas tardes|buenas noches|hey|saludos|buen d[íi]a)\b/i',
            '/^que tal/i',
            '/^todo bien/i',
        ],
        self::INTENTION_FAREWELL => [
            '/\b(chau|adi[óo]s|hasta luego|nos vemos|gracias|bye|goodbye)\b/i',
            '/\b(hasta pronto|me voy)\b/i',
        ],
        self::INTENTION_PRODUCT_INQUIRY => [
            '/\b(tienen|tienen?|tienen|tiene|hay|hay|disponible|disponible?)\s+(un|una|unos|unas|el|la|los|las)\b/i',
            '/\b(busco|buscar|quer[ií]a|necesito)\b/i',
            '/\b(ibuprofeno|paracetamol|amoxicilina|vitamina|medicamento)\b/i',
            '/\b(cu[aá]nto cuesta|precio de|cu[aá]nto est[aá]|cuanto sale)\b/i',
        ],
        self::INTENTION_STOCK_CHECK => [
            '/\b(stock|disponibilidad|tienen? disponible)\b/i',
            '/\b(hay disponibilidad|quedan|tienen)\b/i',
        ],
        self::INTENTION_PRICE_INQUIRY => [
            '/\b(precio|cu[aá]nto cuesta|cu[aá]nto est[aá]|cuanto sale|costo)\b/i',
            '/\b(cuesta|vale|sale)\b/i',
        ],
        self::INTENTION_PURCHASE => [
            '/\b(quiero|comprar|llevo|me llevo|dame|d[ée]me)\b/i',
            '/\b(confirmo|confirmar|reservar)\b/i',
        ],
        self::INTENTION_APPOINTMENT => [
            '/\b(turno|cita|agendar|reservar)\b/i',
            '/\b(m[ée]dico|doctor|profesional|especialidad)\b/i',
        ],
        self::INTENTION_RESERVATION => [
            '/\b(reservar|reserva|mesa|lugar)\b/i',
            '/\b(horario|disponible|cu[aá]ndo|fecha)\b/i',
        ],
        self::INTENTION_INFO_REQUEST => [
            '/\b(horarios|qu[eé] dia|d[íi]as|cu[aá]ndo|d[óo]nde|ubicaci[oó]n|direcci[oó]n)\b/i',
            '/\b(c[oó]mo llegar|d[oó]nde est[aá]n)\b/i',
        ],
        self::INTENTION_SUPPORT => [
            '/\b(ayuda|problema|error|no funciona|funciona mal)\b/i',
            '/\b(soporte|ayuda|consulta)\b/i',
        ],
    ];

    /**
     * Detectar intención del mensaje
     */
    public function detectIntention(string $message, ?string $conversationState = null): string
    {
        // Si hay un estado de conversación previo, usarlo como contexto
        if ($conversationState) {
            $detected = $this->detectWithContext($message, $conversationState);
            if ($detected !== self::INTENTION_UNKNOWN) {
                return $detected;
            }
        }

        // Detectar sin contexto
        foreach ($this->patterns as $intention => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $message)) {
                    Log::info('Intention detected', [
                        'message' => substr($message, 0, 100),
                        'intention' => $intention,
                        'conversation_state' => $conversationState,
                    ]);

                    return $intention;
                }
            }
        }

        return self::INTENTION_UNKNOWN;
    }

    /**
     * Detectar intención con contexto de conversación
     */
    protected function detectWithContext(string $message, string $conversationState): string
    {
        return match ($conversationState) {
            ConversationStateService::STATE_CAPTURING => $this->detectInCapturing($message),
            ConversationStateService::STATE_PAYMENT => $this->detectInPayment($message),
            ConversationStateService::STATE_FULFILLMENT => $this->detectInFulfillment($message),
            default => self::INTENTION_UNKNOWN,
        };
    }

    /**
     * Detectar durante fase de captura
     */
    protected function detectInCapturing(string $message): string
    {
        // Respuestas afirmativas
        if (preg_match('/\b(s[ií]|confirmo|vale|ok|perfecto|correcto)\b/i', $message)) {
            return 'confirmation';
        }

        // Respuestas negativas
        if (preg_match('/\b(no|nop|negativo|cancelar)\b/i', $message)) {
            return 'denial';
        }

        // Dirección
        if (preg_match('/\b(direcci[oó]n|calle|avenida|av\.|casa|departamento|depto\.|piso)\b/i', $message)) {
            return 'delivery_address';
        }

        // Horario
        if (preg_match('/\b(mañana|tarde|noche|horario|hora|cu[aá]ndo)\b/i', $message)) {
            return 'delivery_time';
        }

        return self::INTENTION_UNKNOWN;
    }

    /**
     * Detectar durante fase de pago
     */
    protected function detectInPayment(string $message): string
    {
        if (preg_match('/\b(pagu[eé]|pagado|confirmado)\b/i', $message)) {
            return 'payment_confirmed';
        }

        if (preg_match('/\b(transferencia|efectivo|tarjeta|mercado pago|mp)\b/i', $message)) {
            return 'payment_method';
        }

        return self::INTENTION_UNKNOWN;
    }

    /**
     * Detectar durante fase de fulfillment
     */
    protected function detectInFulfillment(string $message): string
    {
        if (preg_match('/\b(direcci[oó]n|calle|avenida|av\.|casa)\b/i', $message)) {
            return 'delivery_address';
        }

        if (preg_match('/\b(mañana|tarde|noche|horario)\b/i', $message)) {
            return 'delivery_time';
        }

        return self::INTENTION_UNKNOWN;
    }

    /**
     * Extraer entidades del mensaje
     */
    public function extractEntities(string $message, string $intention): array
    {
        $entities = [];

        match ($intention) {
            self::INTENTION_PRODUCT_INQUIRY => $entities = $this->extractProductEntities($message),
            self::INTENTION_PURCHASE => $entities = $this->extractPurchaseEntities($message),
            self::INTENTION_APPOINTMENT => $entities = $this->extractAppointmentEntities($message),
            default => null,
        };

        return $entities;
    }

    /**
     * Extraer entidades relacionadas con productos
     */
    protected function extractProductEntities(string $message): array
    {
        $entities = [];

        // Extraer nombre de producto
        if (preg_match('/\b([A-Z][a-z]{3,}|[a-z]{4,}+)\b/', $message, $matches)) {
            $entities['product_name'] = $matches[1];
        }

        // Extraer cantidad
        if (preg_match('/\b(\d+)\s*(unidad|unidades|cajas|caja|sobres|sobre)\b/i', $message, $matches)) {
            $entities['quantity'] = (int) $matches[1];
        }

        // Extraer principio activo (medicamentos)
        if (preg_match('/\b([A-Z][a-z]+ \d+\s*(mg|ml))\b/i', $message, $matches)) {
            $entities['active_principle'] = $matches[1];
        }

        return $entities;
    }

    /**
     * Extraer entidades relacionadas con compra
     */
    protected function extractPurchaseEntities(string $message): array
    {
        $entities = [];

        // Confirmación
        $entities['confirmed'] = preg_match('/\b(s[ií]|confirmo|quiero|llevo)\b/i', $message) === 1;

        // Tipo de entrega
        if (preg_match('/\b(delivery|env[ií]o|domicilio|a casa)\b/i', $message)) {
            $entities['delivery_type'] = 'delivery';
        } elseif (preg_match('/\b(retirar|paso|busco|voy)\b/i', $message)) {
            $entities['delivery_type'] = 'pickup';
        }

        // Cantidad
        if (preg_match('/\b(\d+)\b/i', $message, $matches)) {
            $entities['quantity'] = (int) $matches[1];
        }

        return $entities;
    }

    /**
     * Extraer entidades relacionadas con turnos/citas
     */
    protected function extractAppointmentEntities(string $message): array
    {
        $entities = [];

        // Especialidad
        $specialties = ['pediatr[íi]a', 'cl[íi]nica', 'cardiolog[íi]a', 'traumatolog[íi]a', 'm[ée]dico', 'doctor'];
        foreach ($specialties as $specialty) {
            if (preg_match("/\b($specialty)\b/i", $message)) {
                $entities['specialty'] = $specialty;
                break;
            }
        }

        // Fecha
        if (preg_match('/\b(hoy|mañana|pasado|lunes|martes|mi[eé]rcoles|jueves|viernes|s[aá]bado|domingo)\b/i', $message, $matches)) {
            $entities['date'] = $matches[1];
        }

        // Horario
        if (preg_match('/\b(\d{1,2})(:(\d{2}))?\s*(hs|h|am|pm)\b/i', $message, $matches)) {
            $entities['time'] = $matches[0];
        }

        return $entities;
    }

    /**
     * Validar intención con entidades
     */
    public function validateIntention(string $intention, array $entities): bool
    {
        return match ($intention) {
            self::INTENTION_PRODUCT_INQUIRY => !empty($entities['product_name'] ?? $entities['active_principle']),
            self::INTENTION_PURCHASE => ($entities['confirmed'] ?? false) === true,
            self::INTENTION_APPOINTMENT => !empty($entities['specialty'] ?? $entities['date']),
            default => true,
        };
    }

    /**
     * Obtener todas las intenciones soportadas
     */
    public function getSupportedIntentions(): array
    {
        return [
            self::INTENTION_GREETING => 'Saludo',
            self::INTENTION_FAREWELL => 'Despedida',
            self::INTENTION_PRODUCT_INQUIRY => 'Consulta de producto',
            self::INTENTION_STOCK_CHECK => 'Consulta de stock',
            self::INTENTION_PRICE_INQUIRY => 'Consulta de precio',
            self::INTENTION_PURCHASE => 'Compra',
            self::INTENTION_APPOINTMENT => 'Turno/Cita',
            self::INTENTION_RESERVATION => 'Reserva',
            self::INTENTION_INFO_REQUEST => 'Información general',
            self::INTENTION_SUPPORT => 'Soporte/Ayuda',
        ];
    }
}
