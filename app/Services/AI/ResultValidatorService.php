<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Log;

/**
 * Result Validator Service
 *
 * Valida y filtra resultados de herramientas para asegurar calidad.
 *
 * @package App\Services\AI
 */
class ResultValidatorService
{
    /**
     * Validar resultado de herramienta
     *
     * @param array $toolResult Resultado a validar
     * @return array Validación completa
     */
    public function validate(array $toolResult): array
    {
        $validation = [
            'is_valid' => true,
            'is_empty' => false,
            'has_error' => false,
            'quality_score' => 1.0,
            'issues' => [],
            'should_retry' => false,
            'retry_strategy' => null
        ];

        // 1. Verificar si hay error explícito
        if (!($toolResult['success'] ?? true)) {
            $validation['is_valid'] = false;
            $validation['has_error'] = true;
            $validation['quality_score'] = 0.0;
            $validation['issues'][] = $toolResult['error'] ?? 'Error desconocido';
            return $validation;
        }

        // 2. Verificar si está vacío
        $data = $toolResult['data'] ?? null;

        if ($this->isEmpty($data)) {
            $validation['is_empty'] = true;
            $validation['quality_score'] = 0.1;
            $validation['issues'][] = 'Resultado vacío';
            $validation['should_retry'] = true;
            $validation['retry_strategy'] = 'broader_params';
            return $validation;
        }

        // 3. Verificar calidad de los datos
        if (is_array($data)) {
            $count = count($data);

            if ($count === 0) {
                $validation['is_empty'] = true;
                $validation['quality_score'] = 0.2;
                $validation['should_retry'] = true;
            } elseif ($count < 3) {
                $validation['quality_score'] = 0.5;
                $validation['issues'][] = 'Pocos resultados';
                $validation['should_retry'] = true;
                $validation['retry_strategy'] = 'alternative_tool';
            } else {
                $validation['quality_score'] = min(1.0, 0.5 + ($count / 20));
            }

            // 4. Verificar completitud de datos
            $completeness = $this->checkCompleteness($data);
            if ($completeness < 0.5) {
                $validation['quality_score'] *= 0.7;
                $validation['issues'][] = 'Datos incompletos';
            }
        }

        return $validation;
    }

    /**
     * Verificar si un valor está vacío
     *
     * @param mixed $value Valor a verificar
     * @return bool True si está vacío
     */
    private function isEmpty($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (is_array($value) && count($value) === 0) {
            return true;
        }

        return false;
    }

    /**
     * Verificar completitud de datos
     *
     * @param array $data Datos a verificar
     * @return float Porcentaje de completitud (0-1)
     */
    private function checkCompleteness(array $data): float
    {
        if (count($data) === 0) {
            return 0.0;
        }

        $totalFields = 0;
        $filledFields = 0;

        $firstItem = $data[0];

        foreach ($firstItem as $value) {
            $totalFields++;
            if ($value !== null && $value !== '') {
                $filledFields++;
            }
        }

        return $totalFields > 0 ? $filledFields / $totalFields : 0.0;
    }

    /**
     * Filtrar resultados para mostrar al usuario
     *
     * @param array $toolResult Resultado a filtrar
     * @param int $maxItems Máximo de items
     * @return array Resultados filtrados
     */
    public function filterForDisplay(array $toolResult, int $maxItems = 10): array
    {
        $data = $toolResult['data'] ?? [];

        if (!is_array($data)) {
            return ['formatted' => [$data]];
        }

        // Limitar cantidad
        if (count($data) > $maxItems) {
            $data = array_slice($data, 0, $maxItems);
        }

        // Formatear cada item
        $formatted = [];
        foreach ($data as $item) {
            $formatted[] = $this->formatItem($item);
        }

        return [
            'formatted' => $formatted,
            'total_count' => count($toolResult['data'] ?? []),
            'displayed_count' => count($formatted),
            'truncated' => count($toolResult['data'] ?? []) > $maxItems
        ];
    }

    /**
     * Formatear un item para mostrar
     *
     * @param array $item Item a formatear
     * @return array Item formateado
     */
    private function formatItem(array $item): array
    {
        // Eliminar campos null
        $formatted = array_filter($item, fn($v) => $v !== null && $v !== '');

        // Capitalizar keys
        return array_combine(
            array_map(fn($k) => ucwords(str_replace('_', ' ', $k)), array_keys($formatted)),
            array_values($formatted)
        );
    }
}
