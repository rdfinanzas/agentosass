<?php

namespace App\Services;

use App\Models\CustomerProfile;
use App\Models\Contact;
use Illuminate\Support\Facades\Log;

/**
 * Customer Profile Service
 *
 * Gestiona los perfiles persistentes de clientes
 *
 * @package App\Services
 */
class CustomerProfileService
{
    /**
     * Obtener perfil del cliente
     */
    public function getProfile(int $contactId, int $vendorId): CustomerProfile
    {
        $profile = CustomerProfile::where('contacts__id', $contactId)
            ->where('vendors__id', $vendorId)
            ->first();

        if (!$profile) {
            // Obtener tipo de industria del vendor
            $industryType = $this->getVendorIndustryType($vendorId);

            $profile = CustomerProfile::create([
                'vendors__id' => $vendorId,
                'contacts__id' => $contactId,
                'industry_type' => $industryType,
                'profile_data' => [],
                'preferences' => [],
                'total_orders' => 0,
                'total_spent' => 0,
            ]);

            Log::info('Customer profile created', [
                'profile_id' => $profile->id,
                'contact_id' => $contactId,
                'vendor_id' => $vendorId,
            ]);
        }

        return $profile;
    }

    /**
     * Actualizar perfil del cliente
     */
    public function updateProfile(int $contactId, int $vendorId, array $data): void
    {
        $profile = $this->getProfile($contactId, $vendorId);

        $updateData = [];

        if (isset($data['profile_data'])) {
            $currentProfileData = $profile->profile_data ?? [];
            $updateData['profile_data'] = array_merge($currentProfileData, $data['profile_data']);
        }

        if (isset($data['preferences'])) {
            $currentPreferences = $profile->preferences ?? [];
            $updateData['preferences'] = array_merge($currentPreferences, $data['preferences']);
        }

        if (!empty($updateData)) {
            $profile->update($updateData);
        }

        Log::info('Customer profile updated', [
            'profile_id' => $profile->id,
            'data' => $data,
        ]);
    }

    /**
     * Obtener datos específicos de industria del perfil
     */
    public function getIndustryData(int $contactId, int $vendorId): array
    {
        $profile = $this->getProfile($contactId, $vendorId);
        return $profile->profile_data ?? [];
    }

    /**
     * Verificar si es primera vez del cliente
     */
    public function isFirstTime(int $contactId, int $vendorId): bool
    {
        $profile = CustomerProfile::where('contacts__id', $contactId)
            ->where('vendors__id', $vendorId)
            ->first();

        return !$profile || $profile->total_orders === 0;
    }

    /**
     * Registrar compra del cliente
     */
    public function registerPurchase(int $contactId, int $vendorId, float $amount): void
    {
        $profile = $this->getProfile($contactId, $vendorId);
        $profile->incrementOrders($amount);

        Log::info('Customer purchase registered', [
            'profile_id' => $profile->id,
            'amount' => $amount,
            'total_orders' => $profile->total_orders,
        ]);
    }

    /**
     * Guardar datos específicos de industria
     */
    public function setIndustryData(int $contactId, int $vendorId, string $key, mixed $value): void
    {
        $profile = $this->getProfile($contactId, $vendorId);
        $profile->setProfileData($key, $value);
    }

    /**
     * Obtener datos específicos de industria
     */
    public function getIndustryDataKey(int $contactId, int $vendorId, string $key, mixed $default = null): mixed
    {
        $profile = $this->getProfile($contactId, $vendorId);
        return $profile->getProfileData($key, $default);
    }

    /**
     * Guardar preferencia del cliente
     */
    public function setPreference(int $contactId, int $vendorId, string $key, mixed $value): void
    {
        $profile = $this->getProfile($contactId, $vendorId);
        $profile->setPreference($key, $value);
    }

    /**
     * Obtener preferencia del cliente
     */
    public function getPreference(int $contactId, int $vendorId, string $key, mixed $default = null): mixed
    {
        $profile = $this->getProfile($contactId, $vendorId);
        return $profile->getPreference($key, $default);
    }

    /**
     * Obtener información de contacto del perfil
     */
    public function getContactInfo(int $contactId, int $vendorId): array
    {
        $profileData = $this->getIndustryData($contactId, $vendorId);

        return [
            'first_name' => $profileData['first_name'] ?? null,
            'last_name' => $profileData['last_name'] ?? null,
            'full_name' => $this->getFullName($contactId, $vendorId),
            'email' => $profileData['email'] ?? null,
            'phone' => $profileData['phone'] ?? null,
            'address' => $profileData['address'] ?? null,
        ];
    }

    /**
     * Obtener nombre completo
     */
    public function getFullName(int $contactId, int $vendorId): string
    {
        $profileData = $this->getIndustryData($contactId, $vendorId);
        $firstName = $profileData['first_name'] ?? '';
        $lastName = $profileData['last_name'] ?? '';

        return trim($firstName . ' ' . $lastName);
    }

    /**
     * Obtener datos de obra social (para farmacias/clínicas)
     */
    public function getInsuranceData(int $contactId, int $vendorId): array
    {
        return $this->getIndustryDataKey($contactId, $vendorId, 'insurance', []);
    }

    /**
     * Guardar datos de obra social
     */
    public function setInsuranceData(int $contactId, int $vendorId, array $insuranceData): void
    {
        $this->setIndustryData($contactId, $vendorId, 'insurance', $insuranceData);
    }

    /**
     * Obtener tipo de industria del vendor
     */
    protected function getVendorIndustryType(int $vendorId): string
    {
        $agent = \App\Models\AiAgent::where('vendors__id', $vendorId)
            ->where('is_active', true)
            ->first();

        return $agent->industry_type ?? 'general';
    }

    /**
     * Obtener clientes VIP (más de X compras)
     */
    public function getVipCustomers(int $vendorId, int $minOrders = 10): array
    {
        return CustomerProfile::byVendor($vendorId)
            ->where('total_orders', '>=', $minOrders)
            ->orderBy('total_spent', 'desc')
            ->with('contact')
            ->get()
            ->toArray();
    }

    /**
     * Obtener clientes frecuentes
     */
    public function getFrequentCustomers(int $vendorId, int $days = 30): array
    {
        return CustomerProfile::byVendor($vendorId)
            ->where('last_purchase_at', '>=', now()->subDays($days))
            ->orderBy('total_orders', 'desc')
            ->with('contact')
            ->get()
            ->toArray();
    }
}
