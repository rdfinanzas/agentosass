<?php

namespace App\Services;

use App\Models\VendorThirdPartyIntegration;
use App\Models\AiAgentTool;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Exception;

/**
 * Third Party Integration Service
 *
 * Servicio para gestionar integraciones con APIs de terceros
 * (Shopify, WooCommerce, MercadoLibre, etc.)
 *
 * @package App\Services
 */
class ThirdPartyIntegrationService
{
    /**
     * Conectar con un proveedor de terceros.
     *
     * @param int $vendorId ID del vendor
     * @param string $provider Proveedor (shopify, woocommerce, etc.)
     * @param array $credentials Credenciales de conexión
     * @return VendorThirdPartyIntegration
     * @throws \Exception
     */
    public function connectProvider(int $vendorId, string $provider, array $credentials): VendorThirdPartyIntegration
    {
        // Validar proveedor
        $this->validateProvider($provider);

        // Validar credenciales según el proveedor
        $this->validateCredentials($provider, $credentials);

        // Crear la integración
        $integration = VendorThirdPartyIntegration::create([
            'vendors__id' => $vendorId,
            'uid' => \YesSecurity::generateUid(),
            'provider' => $provider,
            'api_key' => $credentials['api_key'] ?? null,
            'api_secret' => $credentials['api_secret'] ?? null,
            'access_token' => $credentials['access_token'] ?? null,
            'refresh_token' => $credentials['refresh_token'] ?? null,
            'credentials_json' => $credentials['additional'] ?? [],
            'shop_url' => $credentials['shop_url'] ?? null,
            'store_id' => $credentials['store_id'] ?? null,
            'provider_config' => $credentials['provider_config'] ?? [],
            'is_active' => true,
            'is_verified' => false,
        ]);

        // Intentar verificar la conexión
        try {
            $this->verifyConnection($integration->id);
        } catch (Exception $e) {
            // Si falla la verificación, no impedimos la creación
            Log::warning('Integration created but verification failed', [
                'integration_id' => $integration->id,
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
        }

        Log::info('Third party integration created', [
            'integration_id' => $integration->id,
            'provider' => $provider,
            'vendor_id' => $vendorId,
        ]);

        return $integration->fresh();
    }

    /**
     * Verificar la conexión con un proveedor.
     *
     * @param int $integrationId ID de la integración
     * @return bool
     * @throws \Exception
     */
    public function verifyConnection(int $integrationId): bool
    {
        $integration = VendorThirdPartyIntegration::findOrFail($integrationId);

        // Obtener configuración del proveedor
        $providerConfig = $integration->getProviderCatalogConfig();

        if (!$providerConfig) {
            throw new Exception("Proveedor no encontrado: {$integration->provider}");
        }

        // Construir URL de verificación según el proveedor
        $verifyUrl = $this->getVerifyUrl($integration);
        $headers = $this->buildAuthHeaders($integration);
        $method = $providerConfig['verify_method'] ?? 'GET';

        try {
            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->send($method, $verifyUrl);

            $success = $response->successful();

            $integration->markAsVerified($success ? null : $response->body());

            if ($success) {
                Log::info('Integration verified successfully', [
                    'integration_id' => $integrationId,
                    'provider' => $integration->provider,
                ]);
            } else {
                Log::warning('Integration verification failed', [
                    'integration_id' => $integrationId,
                    'provider' => $integration->provider,
                    'status' => $response->status(),
                ]);
            }

            return $success;
        } catch (Exception $e) {
            $integration->markAsVerified($e->getMessage());
            throw $e;
        }
    }

    /**
     * Ejecutar un request a la integración.
     *
     * @param int $integrationId ID de la integración
     * @param string $endpoint Endpoint a llamar
     * @param array $params Parámetros del request
     * @param string $method Método HTTP
     * @return array
     * @throws \Exception
     */
    public function executeRequest(
        int $integrationId,
        string $endpoint,
        array $params = [],
        string $method = 'GET'
    ): array {
        $integration = VendorThirdPartyIntegration::ready()
            ->findOrFail($integrationId);

        // Construir URL completa
        $baseUrl = $this->getBaseUrl($integration);
        $fullUrl = rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/');

        // Reemplazar placeholders en la URL
        foreach ($params as $key => $value) {
            $fullUrl = str_replace('{' . $key . '}', $value, $fullUrl);
        }

        // Construir headers de autenticación
        $headers = $this->buildAuthHeaders($integration);

        try {
            $integration->incrementTotalRequests();

            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->send($method, $fullUrl, $method === 'GET' ? [] : $params);

            if (!$response->successful()) {
                $integration->incrementFailedRequests();

                throw new Exception("Request failed: {$response->status()} {$response->body()}");
            }

            return [
                'success' => true,
                'data' => $response->json(),
                'status' => $response->status(),
            ];
        } catch (Exception $e) {
            $integration->incrementFailedRequests();

            Log::error('Third party request failed', [
                'integration_id' => $integrationId,
                'provider' => $integration->provider,
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Obtener la lista de proveedores disponibles.
     *
     * @return array
     */
    public function getAvailableProviders(): array
    {
        return config('integrations_catalog.providers', []);
    }

    /**
     * Obtener la configuración de un proveedor.
     *
     * @param string $provider Proveedor
     * @return array|null
     */
    public function getProviderConfig(string $provider): ?array
    {
        $catalog = $this->getAvailableProviders();
        return $catalog[$provider] ?? null;
    }

    /**
     * Desconectar una integración.
     *
     * @param int $integrationId ID de la integración
     * @return bool
     * @throws \Exception
     */
    public function disconnect(int $integrationId): bool
    {
        $integration = VendorThirdPartyIntegration::findOrFail($integrationId);

        // Verificar permisos
        $vendorId = getVendorId();
        if ($integration->vendors__id !== $vendorId) {
            throw new Exception('No tienes permiso para desconectar esta integración');
        }

        // Verificar que no esté en uso
        if ($integration->tools()->count() > 0) {
            throw new Exception('No se puede desconectar una integración que está en uso por herramientas activas');
        }

        $integration->delete();

        Log::info('Third party integration disconnected', [
            'integration_id' => $integrationId,
            'provider' => $integration->provider,
        ]);

        return true;
    }

    /**
     * Refrescar el access token (para OAuth).
     *
     * @param int $integrationId ID de la integración
     * @return string Nuevo access token
     * @throws \Exception
     */
    public function refreshAccessToken(int $integrationId): string
    {
        $integration = VendorThirdPartyIntegration::findOrFail($integrationId);

        if (!$integration->needsRefreshToken()) {
            throw new Exception('Esta integración no requiere refresh token');
        }

        // Implementar según el proveedor
        // Esto es genérico, cada proveedor puede tener su propio flujo

        throw new Exception('Refresh token no implementado para este proveedor');
    }

    /**
     * Validar que el proveedor sea válido.
     *
     * @param string $provider
     * @throws ValidationException
     */
    protected function validateProvider(string $provider): void
    {
        $validProviders = array_keys($this->getAvailableProviders());

        if (!in_array($provider, $validProviders)) {
            throw ValidationException::withMessages([
                'provider' => "Proveedor inválido. Opciones válidas: " . implode(', ', $validProviders)
            ]);
        }
    }

    /**
     * Validar las credenciales según el proveedor.
     *
     * @param string $provider
     * @param array $credentials
     * @throws ValidationException
     */
    protected function validateCredentials(string $provider, array $credentials): void
    {
        $providerConfig = $this->getProviderConfig($provider);

        if (!$providerConfig) {
            throw ValidationException::withMessages(['provider' => 'Proveedor no encontrado']);
        }

        $authConfig = $providerConfig['auth_config'] ?? [];

        foreach ($authConfig as $key => $config) {
            if (($config['required'] ?? false) && empty($credentials[$key])) {
                throw ValidationException::withMessages([
                    $key => "El campo {$config['label']} es requerido"
                ]);
            }
        }
    }

    /**
     * Obtener la URL base para la integración.
     *
     * @param VendorThirdPartyIntegration $integration
     * @return string
     */
    protected function getBaseUrl(VendorThirdPartyIntegration $integration): string
    {
        $providerConfig = $integration->getProviderCatalogConfig();
        $baseUrlTemplate = $providerConfig['base_url_template'] ?? '';

        // Reemplazar placeholders
        $baseUrl = str_replace('{shop_url}', $integration->shop_url, $baseUrlTemplate);

        return $baseUrl;
    }

    /**
     * Obtener la URL de verificación.
     *
     * @param VendorThirdPartyIntegration $integration
     * @return string
     */
    protected function getVerifyUrl(VendorThirdPartyIntegration $integration): string
    {
        $baseUrl = $this->getBaseUrl($integration);
        $providerConfig = $integration->getProviderCatalogConfig();
        $verifyPath = $providerConfig['verify_path'] ?? '/admin/api/shop.json';

        return rtrim($baseUrl, '/') . $verifyPath;
    }

    /**
     * Construir headers de autenticación.
     *
     * @param VendorThirdPartyIntegration $integration
     * @return array
     */
    protected function buildAuthHeaders(VendorThirdPartyIntegration $integration): array
    {
        $provider = $integration->provider;
        $providerConfig = $integration->getProviderCatalogConfig();
        $authType = $providerConfig['auth_type'] ?? 'bearer_token';

        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        switch ($authType) {
            case 'api_key':
                $headers['X-API-Key'] = $integration->api_key;
                break;

            case 'bearer_token':
                $headers['Authorization'] = 'Bearer ' . $integration->access_token;
                break;

            case 'basic_auth':
                $headers['Authorization'] = 'Basic ' . base64_encode($integration->api_key . ':' . $integration->api_secret);
                break;

            case 'oauth1':
                // Implementar OAuth1 si es necesario
                break;

            case 'woocommerce':
                // WooCommerce usa consumer key y secret en query params o basic auth
                $headers['Authorization'] = 'Basic ' . base64_encode($integration->api_key . ':' . $integration->api_secret);
                break;
        }

        return $headers;
    }

    /**
     * Probar una conexión antes de guardar.
     *
     * @param int $vendorId
     * @param string $provider
     * @param array $credentials
     * @return array
     */
    public function testConnection(int $vendorId, string $provider, array $credentials): array
    {
        try {
            // Validar
            $this->validateProvider($provider);
            $this->validateCredentials($provider, $credentials);

            // Crear integración temporal para probar
            $tempIntegration = new VendorThirdPartyIntegration([
                'vendors__id' => $vendorId,
                'provider' => $provider,
                'api_key' => $credentials['api_key'] ?? null,
                'api_secret' => $credentials['api_secret'] ?? null,
                'access_token' => $credentials['access_token'] ?? null,
                'shop_url' => $credentials['shop_url'] ?? null,
            ]);

            // Obtener URL de verificación
            $providerConfig = $this->getProviderConfig($provider);
            $baseUrlTemplate = $providerConfig['base_url_template'] ?? '';
            $verifyPath = $providerConfig['verify_path'] ?? '/admin/api/shop.json';

            $baseUrl = str_replace('{shop_url}', $credentials['shop_url'] ?? '', $baseUrlTemplate);
            $verifyUrl = rtrim($baseUrl, '/') . $verifyPath;

            // Construir headers
            $headers = $this->buildAuthHeaders($tempIntegration);

            // Hacer request
            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->get($verifyUrl);

            return [
                'success' => $response->successful(),
                'message' => $response->successful()
                    ? 'Conexión exitosa'
                    : 'Error de conexión: ' . $response->body(),
                'status' => $response->status(),
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Obtener estadísticas de una integración.
     *
     * @param int $integrationId
     * @return array
     */
    public function getIntegrationStats(int $integrationId): array
    {
        $integration = VendorThirdPartyIntegration::findOrFail($integrationId);

        return [
            'total_requests' => $integration->total_requests,
            'failed_requests' => $integration->failed_requests,
            'success_rate' => $integration->success_rate,
            'last_used_at' => $integration->last_used_at,
            'is_verified' => $integration->is_verified,
            'last_verified_at' => $integration->last_verified_at,
            'tools_using' => $integration->tools()->count(),
        ];
    }
}
