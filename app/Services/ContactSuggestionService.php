<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\InstagramContact;
use App\Models\MessengerContact;
use App\Models\UnifiedContact;
use App\Models\UnifiedContactChannel;
use App\Models\ContactLinkSuggestion;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Contact Suggestion Service
 *
 * Analiza contactos de diferentes canales y genera sugerencias de vinculación.
 * Usa algoritmos de similitud para identificar posibles duplicados.
 *
 * @package App\Services
 */
class ContactSuggestionService
{
    /**
     * Genera sugerencias de vinculación para un vendor
     *
     * @param int $vendorId ID del vendor
     * @param array $options Opciones de análisis
     * @return array Sugerencias generadas
     */
    public function generateSuggestions(int $vendorId, array $options = []): array
    {
        $limit = $options['limit'] ?? 50;
        $minScore = $options['min_score'] ?? 70;
        $channels = $options['channels'] ?? ['whatsapp', 'instagram', 'messenger'];

        $suggestions = [];
        $processedPairs = [];

        // Obtener contactos de cada canal
        $contactsByChannel = $this->getContactsByChannel($vendorId, $channels);

        // Analizar combinaciones de canales
        $channelPairs = [
            ['whatsapp', 'instagram'],
            ['whatsapp', 'messenger'],
            ['instagram', 'messenger'],
        ];

        foreach ($channelPairs as $pair) {
            $channelA = $pair[0];
            $channelB = $pair[1];

            if (!isset($contactsByChannel[$channelA]) || !isset($contactsByChannel[$channelB])) {
                continue;
            }

            $contactsA = $contactsByChannel[$channelA];
            $contactsB = $contactsByChannel[$channelB];

            foreach ($contactsA as $contactA) {
                foreach ($contactsB as $contactB) {
                    // Evitar procesar el mismo par dos veces
                    $pairKey = $this->getPairKey($contactA->id, $contactB->id);
                    if (isset($processedPairs[$pairKey])) {
                        continue;
                    }
                    $processedPairs[$pairKey] = true;

                    // Calcular similitud
                    $score = $this->calculateSimilarityScore($contactA, $contactB);

                    if ($score >= $minScore) {
                        $suggestions[] = [
                            'contact_a_id' => $contactA->id,
                            'contact_a_type' => $channelA,
                            'contact_a_name' => $contactA->full_name ?? $contactA->name ?? 'Unknown',
                            'contact_a_phone' => $contactA->phone_number ?? null,
                            'contact_b_id' => $contactB->id,
                            'contact_b_type' => $channelB,
                            'contact_b_name' => $contactB->full_name ?? $contactB->name ?? 'Unknown',
                            'contact_b_phone' => $contactB->phone_number ?? null,
                            'similarity_score' => $score,
                            'match_reasons' => $this->getMatchReasons($contactA, $contactB),
                        ];
                    }
                }
            }

            if (count($suggestions) >= $limit) {
                break;
            }
        }

        // Ordenar por score descendente
        usort($suggestions, function ($a, $b) {
            return $b['similarity_score'] <=> $a['similarity_score'];
        });

        return array_slice($suggestions, 0, $limit);
    }

    /**
     * Obtiene contactos agrupados por canal
     */
    protected function getContactsByChannel(int $vendorId, array $channels): array
    {
        $contactsByChannel = [];

        foreach ($channels as $channel) {
            $contacts = match ($channel) {
                'whatsapp' => Contact::where('vendors__id', $vendorId)
                    ->select('_id', 'name', 'phone_number', 'email')
                    ->limit(100)
                    ->get(),

                'instagram' => InstagramContact::where('vendors__id', $vendorId)
                    ->select('id', 'full_name', 'phone_number', 'email')
                    ->limit(100)
                    ->get(),

                'messenger' => MessengerContact::where('vendors__id', $vendorId)
                    ->select('id', 'full_name', 'phone_number', 'email')
                    ->limit(100)
                    ->get(),

                default => collect(),
            };

            $contactsByChannel[$channel] = $contacts;
        }

        return $contactsByChannel;
    }

    /**
     * Calcula el puntaje de similitud entre dos contactos
     */
    protected function calculateSimilarityScore($contactA, $contactB): int
    {
        $score = 0;
        $maxScore = 0;

        // 1. Comparación por teléfono (peso: 35)
        $maxScore += 35;
        if (!empty($contactA->phone_number) && !empty($contactB->phone_number)) {
            $phoneA = $this->normalizePhone($contactA->phone_number);
            $phoneB = $this->normalizePhone($contactB->phone_number);

            if ($phoneA === $phoneB) {
                $score += 35; // 100% match en teléfono
            } elseif ($this->phoneSimilarity($phoneA, $phoneB) > 0.8) {
                $score += 28; // 80%+ similitud en teléfono
            }
        }

        // 2. Comparación por email (peso: 30)
        $maxScore += 30;
        if (!empty($contactA->email) && !empty($contactB->email)) {
            $emailA = strtolower(trim($contactA->email));
            $emailB = strtolower(trim($contactB->email));

            if ($emailA === $emailB) {
                $score += 30; // 100% match en email
            }
        }

        // 3. Comparación por nombre (peso: 25)
        $maxScore += 25;
        $nameA = $contactA->full_name ?? $contactA->name ?? '';
        $nameB = $contactB->full_name ?? $contactB->name ?? '';

        if (!empty($nameA) && !empty($nameB)) {
            $nameSimilarity = $this->stringSimilarity($nameA, $nameB);
            $score += intval($nameSimilarity * 25);
        }

        // 4. Comparación por DNI (si está disponible) (peso: 10)
        $maxScore += 10;
        if (isset($contactA->dni) && isset($contactB->dni) && !empty($contactA->dni) && !empty($contactB->dni)) {
            if ($contactA->dni === $contactB->dni) {
                $score += 10; // 100% match en DNI
            }
        }

        return $maxScore > 0 ? intval(($score / $maxScore) * 100) : 0;
    }

    /**
     * Normaliza un número de teléfono para comparación
     */
    protected function normalizePhone(string $phone): string
    {
        // Eliminar todos los caracteres no numéricos
        $normalized = preg_replace('/[^0-9]/', '', $phone);

        // Eliminar códigos de país comunes
        $normalized = preg_replace('/^(54|595|56)?/', '', $normalized);

        // Eliminar prefijo 9 de Argentina (Trabajo)
        if (str_starts_with($normalized, '9')) {
            $normalized = substr($normalized, 1);
        }

        return $normalized;
    }

    /**
     * Calcula similitud entre dos números de teléfono
     */
    protected function phoneSimilarity(string $phoneA, string $phoneB): float
    {
        if ($phoneA === $phoneB) {
            return 1.0;
        }

        // Calcular distancia de Levenshtein
        $distance = levenshtein($phoneA, $phoneB);
        $maxLength = max(strlen($phoneA), strlen($phoneB));

        if ($maxLength === 0) {
            return 1.0;
        }

        return 1.0 - ($distance / $maxLength);
    }

    /**
     * Calcula similitud entre dos strings usando Levenshtein
     */
    protected function stringSimilarity(string $strA, string $strB): float
    {
        // Normalizar strings
        $strA = $this->normalizeString($strA);
        $strB = $this->normalizeString($strB);

        if ($strA === $strB) {
            return 1.0;
        }

        // Calcular distancia de Levenshtein
        $distance = levenshtein($strA, $strB);
        $maxLength = max(strlen($strA), strlen($strB));

        if ($maxLength === 0) {
            return 1.0;
        }

        return 1.0 - ($distance / $maxLength);
    }

    /**
     * Normaliza un string para comparación
     */
    protected function normalizeString(string $str): string
    {
        // Convertir a minúsculas
        $str = strtolower($str);

        // Eliminar acentos
        $str = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'],
            ['a', 'e', 'i', 'o', 'u', 'u', 'n'],
            $str
        );

        // Eliminar espacios extra y caracteres especiales
        $str = preg_replace('/\s+/', ' ', $str);
        $str = preg_replace('/[^a-z0-9\s]/', '', $str);

        return trim($str);
    }

    /**
     * Obtiene las razones por las que dos contactos hacen match
     */
    protected function getMatchReasons($contactA, $contactB): array
    {
        $reasons = [];

        // Verificar teléfono
        if (!empty($contactA->phone_number) && !empty($contactB->phone_number)) {
            $phoneA = $this->normalizePhone($contactA->phone_number);
            $phoneB = $this->normalizePhone($contactB->phone_number);

            if ($phoneA === $phoneB) {
                $reasons[] = 'phone_exact';
            } elseif ($this->phoneSimilarity($phoneA, $phoneB) > 0.8) {
                $reasons[] = 'phone_similar';
            }
        }

        // Verificar email
        if (!empty($contactA->email) && !empty($contactB->email)) {
            if (strtolower(trim($contactA->email)) === strtolower(trim($contactB->email))) {
                $reasons[] = 'email';
            }
        }

        // Verificar nombre
        $nameA = $contactA->full_name ?? $contactA->name ?? '';
        $nameB = $contactB->full_name ?? $contactB->name ?? '';

        if (!empty($nameA) && !empty($nameB)) {
            if ($this->stringSimilarity($nameA, $nameB) > 0.7) {
                $reasons[] = 'name_similar';
            }
        }

        return $reasons;
    }

    /**
     * Genera una clave única para un par de contactos
     */
    protected function getPairKey(int $idA, int $idB): string
    {
        $sorted = [$idA, $idB];
        sort($sorted);
        return $sorted[0] . '-' . $sorted[1];
    }

    /**
     * Guarda sugerencias en la base de datos
     */
    public function saveSuggestions(int $vendorId, array $suggestions): int
    {
        $count = 0;

        foreach ($suggestions as $suggestion) {
            // Verificar si ya existe una sugerencia para este par
            $pairKey = $this->getPairKey($suggestion['contact_a_id'], $suggestion['contact_b_id']);

            $existing = ContactLinkSuggestion::where('vendors__id', $vendorId)
                ->where('pair_key', $pairKey)
                ->first();

            if (!$existing) {
                ContactLinkSuggestion::create([
                    'vendors__id' => $vendorId,
                    'uid' => 'sugg_' . Str::uuid()->toString(),
                    'pair_key' => $pairKey,
                    'contact_a_id' => $suggestion['contact_a_id'],
                    'contact_a_type' => $suggestion['contact_a_type'],
                    'contact_b_id' => $suggestion['contact_b_id'],
                    'contact_b_type' => $suggestion['contact_b_type'],
                    'similarity_score' => $suggestion['similarity_score'],
                    'match_reasons' => $suggestion['match_reasons'],
                    'status' => 'pending',
                ]);

                $count++;
            }
        }

        return $count;
    }

    /**
     * Obtiene sugerencias pendientes para un vendor
     */
    public function getPendingSuggestions(int $vendorId, int $limit = 20): array
    {
        return ContactLinkSuggestion::where('vendors__id', $vendorId)
            ->where('status', 'pending')
            ->orderBy('similarity_score', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Aprueba una sugerencia de vinculación
     */
    public function approveSuggestion(int $suggestionId): array
    {
        $suggestion = ContactLinkSuggestion::find($suggestionId);

        if (!$suggestion) {
            Log::warning('ContactSuggestion: Suggestion not found', [
                'suggestion_id' => $suggestionId,
            ]);

            return [
                'success' => false,
                'error' => 'Suggestion not found',
            ];
        }

        if ($suggestion->status === 'approved') {
            Log::info('ContactSuggestion: Suggestion already approved', [
                'suggestion_id' => $suggestionId,
            ]);

            return [
                'success' => false,
                'error' => 'Suggestion already approved',
            ];
        }

        if ($suggestion->status === 'rejected') {
            Log::info('ContactSuggestion: Suggestion was rejected, cannot approve', [
                'suggestion_id' => $suggestionId,
            ]);

            return [
                'success' => false,
                'error' => 'Suggestion was rejected, cannot approve',
            ];
        }

        try {
            $contactA = $this->getChannelContact(
                $suggestion->contact_a_type,
                $suggestion->contact_a_id,
                $suggestion->vendors__id
            );

            $contactB = $this->getChannelContact(
                $suggestion->contact_b_type,
                $suggestion->contact_b_id,
                $suggestion->vendors__id
            );

            if (!$contactA) {
                Log::warning('ContactSuggestion: Contact A not found', [
                    'suggestion_id' => $suggestionId,
                    'contact_a_type' => $suggestion->contact_a_type,
                    'contact_a_id' => $suggestion->contact_a_id,
                ]);

                return [
                    'success' => false,
                    'error' => "Contact A ({$suggestion->contact_a_type}) not found",
                ];
            }

            if (!$contactB) {
                Log::warning('ContactSuggestion: Contact B not found', [
                    'suggestion_id' => $suggestionId,
                    'contact_b_type' => $suggestion->contact_b_type,
                    'contact_b_id' => $suggestion->contact_b_id,
                ]);

                return [
                    'success' => false,
                    'error' => "Contact B ({$suggestion->contact_b_type}) not found",
                ];
            }

            // Usar el servicio de unificación para vincular
            $unificationService = new ContactUnificationService();
            $unifiedContact = $unificationService->linkContacts(
                $contactA->toArray(),
                $suggestion->contact_a_type,
                $contactB->toArray(),
                $suggestion->contact_b_type,
                $suggestion->vendors__id
            );

            // Actualizar estado de la sugerencia
            $suggestion->update([
                'status' => 'approved',
                'approved_at' => now(),
            ]);

            Log::info('ContactSuggestion: Suggestion approved successfully', [
                'suggestion_id' => $suggestionId,
                'unified_contact_id' => $unifiedContact['id'] ?? null,
            ]);

            return [
                'success' => true,
                'unified_contact' => $unifiedContact,
            ];

        } catch (\Exception $e) {
            Log::error('ContactSuggestion: Error approving suggestion', [
                'suggestion_id' => $suggestionId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Error approving suggestion: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Rechaza una sugerencia de vinculación
     */
    public function rejectSuggestion(int $suggestionId): array
    {
        $suggestion = ContactLinkSuggestion::find($suggestionId);

        if (!$suggestion) {
            return [
                'success' => false,
                'error' => 'Suggestion not found',
            ];
        }

        $suggestion->update([
            'status' => 'rejected',
            'rejected_at' => now(),
        ]);

        return [
            'success' => true,
            'message' => 'Suggestion rejected',
        ];
    }

    /**
     * Obtiene un contacto de un canal específico
     */
    protected function getChannelContact(string $channelType, $contactId, int $vendorId)
    {
        return match ($channelType) {
            'whatsapp' => Contact::where('vendors__id', $vendorId)->find($contactId),
            'instagram' => InstagramContact::where('vendors__id', $vendorId)->find($contactId),
            'messenger' => MessengerContact::where('vendors__id', $vendorId)->find($contactId),
            default => null,
        };
    }
}
