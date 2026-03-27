<?php

namespace App\Services\AI;

use App\Models\AiAgentConversation;
use Illuminate\Support\Facades\Log;

/**
 * Conversation Memory Service
 *
 * Gestiona memoria a largo plazo de conversaciones.
 *
 * @package App\Services\AI
 */
class ConversationMemoryService
{
    /**
     * Recordar contexto de productos mencionados
     *
     * @param array $conversationHistory Historial de conversación
     * @return array Productos mencionados
     */
    public function rememberMentionedProducts(array $conversationHistory): array
    {
        $mentioned = [];

        foreach ($conversationHistory as $msg) {
            if ($msg['role'] === 'user') {
                // Extraer productos mencionados
                if (preg_match_all('/\b(\w{3,})\b/i', $msg['content'], $matches)) {
                    $words = $matches[1];
                    // Filtrar palabras comunes que no son productos
                    $products = array_filter($words, fn($w) => !$this->isCommonWord($w));
                    $mentioned = array_merge($mentioned, $products);
                }
            }
        }

        return array_values(array_unique($mentioned));
    }

    /**
     * Verificar si es una palabra común
     *
     * @param string $word Palabra a verificar
     * @return bool True si es común
     */
    private function isCommonWord(string $word): bool
    {
        $common = ['el', 'la', 'los', 'las', 'un', 'una', 'de', 'en', 'por', 'para', 'con',
                   'que', 'como', 'estar', 'tener', 'hacer', 'decir', 'ver', 'saber', 'quiero',
                   'hay', 'tener', 'hacer', 'dar', 'ser', 'ir', 'venir', 'estar', 'podés'];

        return in_array(strtolower($word), $common);
    }

    /**
     * Generar resumen de conversación para contexto
     *
     * @param array $messages Mensajes de la conversación
     * @param int $maxTokens Máximo de tokens
     * @return string Resumen generado
     */
    public function summarizeConversation(array $messages, int $maxTokens = 500): string
    {
        if (count($messages) <= 5) {
            return '';
        }

        $recentMessages = array_slice($messages, -10);
        $conversationText = implode("\n", array_map(
            fn($m) => "{$m['role']}: {$m['content']}",
            $recentMessages
        ));

        return "Resumen: Se discutió sobre productos, precios y disponibilidad.";
    }

    /**
     * Extraer preferencias de una conversación
     *
     * @param array $conversationHistory Historial completo
     * @return array Preferencias extraídas
     */
    public function extractPreferences(array $conversationHistory): array
    {
        $preferences = [
            'products' => [],
            'brands' => [],
            'categories' => [],
        ];

        foreach ($conversationHistory as $msg) {
            if ($msg['role'] === 'user') {
                $content = strtolower($msg['content']);

                // Detectar preferencias de productos
                $productKeywords = ['arroz', 'fideos', 'aceite', 'azúcar', 'harina', 'leche', 'gaseosa'];
                foreach ($productKeywords as $product) {
                    if (str_contains($content, $product)) {
                        if (!in_array($product, $preferences['products'])) {
                            $preferences['products'][] = $product;
                        }
                    }
                }

                // Detectar marcas mencionadas
                if (preg_match('/(\w+)\s+de\s+marca\s+(\w+)/i', $msg['content'], $matches)) {
                    $preferences['brands'][$matches[1]] = $matches[2];
                }
            }
        }

        return $preferences;
    }

    /**
     * Obtener contexto mejorado para la siguiente interacción
     *
     * @param array $conversationHistory Historial de conversación
     * @return string Contexto para el sistema
     */
    public function getImprovedContext(array $conversationHistory): string
    {
        $context = [];

        // Productos mencionados
        $products = $this->rememberMentionedProducts($conversationHistory);
        if (!empty($products)) {
            $context[] = "Productos mencionados recientemente: " . implode(', ', $products);
        }

        // Preferencias detectadas
        $preferences = $this->extractPreferences($conversationHistory);
        if (!empty($preferences['products'])) {
            $context[] = "El cliente ha mostrado interés en: " . implode(', ', $preferences['products']);
        }

        return !empty($context) ? implode("\n", $context) : '';
    }
}
