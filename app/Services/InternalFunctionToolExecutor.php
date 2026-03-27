<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Internal Function Tool Executor
 *
 * Ejecuta funciones PHP predefinidas del sistema para AI Agents.
 * Proporciona funciones utilitarias comunes que el IA puede usar.
 *
 * @package App\Services
 */
class InternalFunctionToolExecutor
{
    /**
     * Funciones del sistema predefinidas
     *
     * Cada función tiene un schema de parámetros y su lógica de ejecución.
     */
    protected array $systemFunctions = [
        'calculate_discount' => [
            'description' => 'Calcula el precio final aplicando un descuento',
            'parameters' => [
                'price' => ['type' => 'number', 'required' => true, 'description' => 'Precio original'],
                'discount_percent' => ['type' => 'number', 'required' => true, 'description' => 'Porcentaje de descuento (0-100)'],
            ],
            'return_mapping' => ['final_price' => 'price', 'discount_amount' => 'discount'],
        ],
        'format_date' => [
            'description' => 'Formatea una fecha a un formato específico',
            'parameters' => [
                'date' => ['type' => 'string', 'required' => true, 'description' => 'Fecha en formato Y-m-d o timestamp'],
                'format' => ['type' => 'string', 'required' => false, 'description' => 'Formato de fecha (ej: d/m/Y)', 'default' => 'd/m/Y'],
            ],
            'return_mapping' => ['formatted_date' => 'date'],
        ],
        'validate_dni' => [
            'description' => 'Valida un DNI argentino (formato y longitud)',
            'parameters' => [
                'dni' => ['type' => 'string', 'required' => true, 'description' => 'Número de DNI'],
            ],
            'return_mapping' => ['is_valid' => 'valid', 'message' => 'msg'],
        ],
        'calculate_distance' => [
            'description' => 'Calcula la distancia entre dos coordenadas geográficas en km',
            'parameters' => [
                'lat1' => ['type' => 'number', 'required' => true, 'description' => 'Latitud del punto 1'],
                'lon1' => ['type' => 'number', 'required' => true, 'description' => 'Longitud del punto 1'],
                'lat2' => ['type' => 'number', 'required' => true, 'description' => 'Latitud del punto 2'],
                'lon2' => ['type' => 'number', 'required' => true, 'description' => 'Longitud del punto 2'],
            ],
            'return_mapping' => ['distance_km' => 'distance', 'distance_miles' => 'miles'],
        ],
        'format_currency' => [
            'description' => 'Formatea un monto como moneda',
            'parameters' => [
                'amount' => ['type' => 'number', 'required' => true, 'description' => 'Monto a formatear'],
                'currency' => ['type' => 'string', 'required' => false, 'description' => 'Código de moneda (ARS, USD, EUR)', 'default' => 'ARS'],
                'locale' => ['type' => 'string', 'required' => false, 'description' => 'Locale para formato', 'default' => 'es_AR'],
            ],
            'return_mapping' => ['formatted' => 'amount', 'symbol' => 'currency'],
        ],
        'calculate_age' => [
            'description' => 'Calcula la edad a partir de una fecha de nacimiento',
            'parameters' => [
                'birth_date' => ['type' => 'string', 'required' => true, 'description' => 'Fecha de nacimiento (Y-m-d)'],
            ],
            'return_mapping' => ['age' => 'years', 'age_months' => 'months'],
        ],
        'extract_numbers' => [
            'description' => 'Extrae todos los números de un string de texto',
            'parameters' => [
                'text' => ['type' => 'string', 'required' => true, 'description' => 'Texto del cual extraer números'],
            ],
            'return_mapping' => ['numbers' => 'nums', 'first_number' => 'first'],
        ],
        'normalize_phone' => [
            'description' => 'Normaliza un número de teléfono argentino',
            'parameters' => [
                'phone' => ['type' => 'string', 'required' => true, 'description' => 'Número de teléfono'],
            ],
            'return_mapping' => ['normalized' => 'phone', 'area_code' => 'area', 'number' => 'number'],
        ],
        'time_diff' => [
            'description' => 'Calcula la diferencia de tiempo entre dos fechas',
            'parameters' => [
                'date1' => ['type' => 'string', 'required' => true, 'description' => 'Primera fecha (Y-m-d H:i:s)'],
                'date2' => ['type' => 'string', 'required' => false, 'description' => 'Segunda fecha (default: ahora)'],
            ],
            'return_mapping' => ['days' => 'd', 'hours' => 'h', 'minutes' => 'm'],
        ],
        'business_days_until' => [
            'description' => 'Calcula los días hábiles entre hoy y una fecha futura',
            'parameters' => [
                'target_date' => ['type' => 'string', 'required' => true, 'description' => 'Fecha objetivo (Y-m-d)'],
            ],
            'return_mapping' => ['business_days' => 'days', 'total_days' => 'total'],
        ],
    ];

    /**
     * Ejecuta una función interna
     *
     * @param string $functionName Nombre de la función a ejecutar
     * @param array $parameters Parámetros para la función
     * @return array Resultado de la ejecución
     */
    public function execute(string $functionName, array $parameters = []): array
    {
        if (!isset($this->systemFunctions[$functionName])) {
            return [
                'success' => false,
                'error' => "Function '{$functionName}' not found in system functions",
            ];
        }

        // Validar parámetros
        $validation = $this->validateParameters($functionName, $parameters);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'error' => 'Invalid parameters: ' . implode(', ', $validation['errors']),
            ];
        }

        // Ejecutar la función
        try {
            $result = match ($functionName) {
                'calculate_discount' => $this->calculateDiscount($parameters),
                'format_date' => $this->formatDate($parameters),
                'validate_dni' => $this->validateDni($parameters),
                'calculate_distance' => $this->calculateDistance($parameters),
                'format_currency' => $this->formatCurrency($parameters),
                'calculate_age' => $this->calculateAge($parameters),
                'extract_numbers' => $this->extractNumbers($parameters),
                'normalize_phone' => $this->normalizePhone($parameters),
                'time_diff' => $this->timeDiff($parameters),
                'business_days_until' => $this->businessDaysUntil($parameters),
                default => [
                    'success' => false,
                    'error' => "Function '{$functionName}' not implemented",
                ],
            };

            return [
                'success' => true,
                'function' => $functionName,
                'result' => $result,
            ];

        } catch (\Exception $e) {
            Log::error('Internal function execution error', [
                'function' => $functionName,
                'parameters' => $parameters,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => 'Error executing function: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Valida los parámetros de una función
     */
    protected function validateParameters(string $functionName, array $parameters): array
    {
        $errors = [];
        $functionDef = $this->systemFunctions[$functionName];

        foreach ($functionDef['parameters'] as $paramName => $paramDef) {
            // Verificar parámetros requeridos
            if ($paramDef['required'] && !isset($parameters[$paramName])) {
                $errors[] = "Missing required parameter: {$paramName}";
                continue;
            }

            // Usar valor default si existe
            if (!isset($parameters[$paramName]) && isset($paramDef['default'])) {
                $parameters[$paramName] = $paramDef['default'];
            }

            // Validar tipo
            if (isset($parameters[$paramName])) {
                $value = $parameters[$paramName];
                $type = $paramDef['type'];

                if ($type === 'number' && !is_numeric($value)) {
                    $errors[] = "Parameter '{$paramName}' must be numeric";
                }

                if ($type === 'string' && !is_string($value)) {
                    $errors[] = "Parameter '{$paramName}' must be a string";
                }
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Calcula el precio final con descuento
     */
    protected function calculateDiscount(array $params): array
    {
        $price = floatval($params['price']);
        $discountPercent = floatval($params['discount_percent']);

        $discountAmount = $price * ($discountPercent / 100);
        $finalPrice = $price - $discountAmount;

        return [
            'original_price' => $price,
            'discount_percent' => $discountPercent,
            'discount_amount' => round($discountAmount, 2),
            'final_price' => round($finalPrice, 2),
        ];
    }

    /**
     * Formatea una fecha
     */
    protected function formatDate(array $params): array
    {
        $date = $params['date'];
        $format = $params['format'] ?? 'd/m/Y';

        // Si es un timestamp numérico
        if (is_numeric($date)) {
            $date = date('Y-m-d H:i:s', $date);
        }

        try {
            $formatted = date($format, strtotime($date));
            return [
                'original' => $date,
                'formatted' => $formatted,
                'format' => $format,
            ];
        } catch (\Exception $e) {
            return [
                'original' => $date,
                'formatted' => $date,
                'error' => 'Invalid date format',
            ];
        }
    }

    /**
     * Valida un DNI argentino
     */
    protected function validateDni(array $params): array
    {
        $dni = preg_replace('/[^0-9]/', '', $params['dni']);

        $isValid = strlen($dni) >= 7 && strlen($dni) <= 9;
        $message = $isValid ? 'DNI válido' : 'DNI inválido: debe tener entre 7 y 9 dígitos';

        return [
            'dni' => $dni,
            'is_valid' => $isValid,
            'message' => $message,
            'length' => strlen($dni),
        ];
    }

    /**
     * Calcula la distancia entre dos coordenadas (fórmula Haversine)
     */
    protected function calculateDistance(array $params): array
    {
        $lat1 = floatval($params['lat1']);
        $lon1 = floatval($params['lon1']);
        $lat2 = floatval($params['lat2']);
        $lon2 = floatval($params['lon2']);

        $earthRadiusKm = 6371;
        $earthRadiusMiles = 3959;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * asin(sqrt($a));

        $distanceKm = $earthRadiusKm * $c;
        $distanceMiles = $earthRadiusMiles * $c;

        return [
            'distance_km' => round($distanceKm, 2),
            'distance_miles' => round($distanceMiles, 2),
            'point_1' => ['lat' => $lat1, 'lon' => $lon1],
            'point_2' => ['lat' => $lat2, 'lon' => $lon2],
        ];
    }

    /**
     * Formatea un monto como moneda
     */
    protected function formatCurrency(array $params): array
    {
        $amount = floatval($params['amount']);
        $currency = $params['currency'] ?? 'ARS';
        $locale = $params['locale'] ?? 'es_AR';

        $symbols = [
            'ARS' => '$',
            'USD' => 'US$',
            'EUR' => '€',
            'BRL' => 'R$',
        ];

        $symbol = $symbols[$currency] ?? $currency;

        $formatted = number_format($amount, 2, ',', '.') . ' ' . $symbol;

        return [
            'amount' => $amount,
            'currency' => $currency,
            'formatted' => $formatted,
            'symbol' => $symbol,
        ];
    }

    /**
     * Calcula la edad a partir de una fecha de nacimiento
     */
    protected function calculateAge(array $params): array
    {
        $birthDate = $params['birth_date'];
        $now = new \DateTime();
        $birth = new \DateTime($birthDate);

        $interval = $now->diff($birth);

        return [
            'age' => $interval->y,
            'age_months' => $interval->y * 12 + $interval->m,
            'birth_date' => $birthDate,
        ];
    }

    /**
     * Extrae todos los números de un string
     */
    protected function extractNumbers(array $params): array
    {
        $text = $params['text'];
        preg_match_all('/\d+/', $text, $matches);

        $numbers = $matches[0] ?? [];
        $firstNumber = !empty($numbers) ? $numbers[0] : null;

        return [
            'original_text' => $text,
            'numbers' => $numbers,
            'count' => count($numbers),
            'first_number' => $firstNumber,
        ];
    }

    /**
     * Normaliza un número de teléfono argentino
     */
    protected function normalizePhone(array $params): array
    {
        $phone = preg_replace('/[^0-9]/', '', $params['phone']);

        // Quitar el 54 del código de país si está presente
        if (str_starts_with($phone, '54')) {
            $phone = substr($phone, 2);
        }

        // Quitar el 9 de Trabajo si está presente
        if (str_starts_with($phone, '9')) {
            $phone = substr($phone, 1);
        }

        // Extraer código de área
        $areaCode = '';
        $number = '';

        if (strlen($phone) === 10) {
            // Formato: código de área (2-3 dígitos) + número (7-8 dígitos)
            $areaCode = substr($phone, 0, 2) . substr($phone, 2, 1);
            $number = substr($phone, 3);
        } elseif (strlen($phone) >= 8) {
            // Asumir código de área de 2 dígitos
            $areaCode = substr($phone, 0, 2);
            $number = substr($phone, 2);
        } else {
            $number = $phone;
        }

        return [
            'original' => $params['phone'],
            'normalized' => $phone,
            'area_code' => $areaCode,
            'number' => $number,
            'full' => $areaCode ? $areaCode . '-' . $number : $phone,
        ];
    }

    /**
     * Calcula la diferencia de tiempo entre dos fechas
     */
    protected function timeDiff(array $params): array
    {
        $date1 = new \DateTime($params['date1']);
        $date2 = isset($params['date2']) ? new \DateTime($params['date2']) : new \DateTime();

        $interval = $date2->diff($date1);

        return [
            'days' => $interval->days,
            'hours' => $interval->h + ($interval->days * 24),
            'minutes' => $interval->i + ($interval->h * 60) + ($interval->days * 24 * 60),
            'inverted' => $interval->invert === 1,
            'date1' => $date1->format('Y-m-d H:i:s'),
            'date2' => $date2->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Calcula los días hábiles entre hoy y una fecha futura
     */
    protected function businessDaysUntil(array $params): array
    {
        $targetDate = new \DateTime($params['target_date']);
        $today = new \DateTime();

        // Asegurar que la fecha objetivo sea futura
        if ($targetDate < $today) {
            return [
                'target_date' => $params['target_date'],
                'business_days' => 0,
                'total_days' => 0,
                'message' => 'Target date is in the past',
            ];
        }

        $interval = $today->diff($targetDate);
        $totalDays = $interval->days;

        $businessDays = 0;
        $current = clone $today;

        while ($current <= $targetDate) {
            $dayOfWeek = (int) $current->format('N'); // 1 = Lunes, 7 = Domingo

            // Lunes a viernes son días hábiles
            if ($dayOfWeek <= 5) {
                $businessDays++;
            }

            $current->modify('+1 day');
        }

        return [
            'target_date' => $params['target_date'],
            'from_date' => $today->format('Y-m-d'),
            'business_days' => $businessDays,
            'total_days' => $totalDays,
        ];
    }

    /**
     * Obtiene la lista de funciones disponibles
     */
    public function getAvailableFunctions(): array
    {
        return $this->systemFunctions;
    }

    /**
     * Obtiene la definición de una función específica
     */
    public function getFunctionDefinition(string $functionName): ?array
    {
        return $this->systemFunctions[$functionName] ?? null;
    }
}
