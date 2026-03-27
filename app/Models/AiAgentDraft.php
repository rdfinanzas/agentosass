<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo para drafts (borradores) de agentes AI
 *
 * Representa un agente en proceso de creación que aún no se ha guardado
 * en la tabla principal ai_agents.
 */
class AiAgentDraft extends Model
{
    use SoftDeletes;

    /**
     * La tabla asociada al modelo
     */
    protected $table = 'ai_agent_drafts';

    /**
     * Los atributos que son asignables masivamente
     */
    protected $fillable = [
        'vendor_id',
        'name',
        'industry_type',
        'role_type',
        'business_description',
        'business_hours',
        'business_location',
        'payment_methods',
        'tools_config',
        'fallback_config',
        'custom_tools',
        'generated_flow',
        'current_step',
        'completed_at',
    ];

    /**
     * Los atributos que deben ser convertidos a tipos nativos
     */
    protected $casts = [
        'tools_config' => 'array',
        'fallback_config' => 'array',
        'custom_tools' => 'array',
        'generated_flow' => 'array', // 🎯 Cast para el flujo generado
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Relación con el vendor
     */
    public function vendor()
    {
        // Nota: Usamos 'vendors._id' porque la tabla vendors usa _id como primary key
        return $this->belongsTo(Vendor::class, 'vendor_id', '_id');
    }

    // ==============================
    // SCOPES
    // ==============================

    /**
     * Drafts de un vendor específico
     */
    public function scopeByVendor($query, $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }

    /**
     * Drafts incompletos (no han sido completados)
     */
    public function scopeIncomplete($query)
    {
        return $query->whereNull('completed_at');
    }

    /**
     * Drafts completados
     */
    public function scopeCompleted($query)
    {
        return $query->whereNotNull('completed_at');
    }

    /**
     * Drafts de una industria específica
     */
    public function scopeByIndustry($query, $industry)
    {
        return $query->where('industry_type', $industry);
    }

    /**
     * Drafts más viejos que X días
     */
    public function scopeOlderThanDays($query, $days)
    {
        return $query->where('created_at', '<', now()->subDays($days));
    }

    // ==============================
    // MÉTODOS ÚTILES
    // ==============================

    /**
     * Verifica si el draft está completo
     */
    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Marca el draft como completado
     */
    public function markAsComplete(): void
    {
        $this->update(['completed_at' => now()]);
    }

    /**
     * Obtiene los datos del draft como array para la API
     */
    public function toDraftArray(): array
    {
        return [
            'id' => $this->id,
            'step' => $this->current_step,
            'timestamp' => $this->created_at ? $this->created_at->timestamp * 1000 : 0,
            'agentName' => $this->name,
            'agentIndustryType' => $this->industry_type,
            'agentRoleType' => $this->role_type,
            'businessDescription' => $this->business_description,
            'businessHours' => $this->business_hours,
            'businessLocation' => $this->business_location,
            'paymentMethods' => $this->payment_methods,
            'tools' => $this->tools_config ?? [
                'appointments' => false,
                'products' => false,
                'orders' => false,
                'customers' => false,
            ],
            'fallback_config' => $this->fallback_config ?? [
                'appointments' => 0,
                'products' => 0,
                'orders' => 0,
                'customers' => 0,
            ],
            'customTools' => $this->custom_tools ?? [],
            'generatedFlow' => $this->generated_flow,
        ];
    }

    /**
     * Crea o actualiza un draft desde los datos del formulario
     * PERMITE múltiples drafts por vendor (uno por nombre de agente)
     */
    public static function createOrUpdateFromData(int $vendorId, array $data): self
    {
        $agentName = $data['agentName'] ?? 'sin_nombre';
        
        return self::updateOrCreate(
            [
                'vendor_id' => $vendorId,
                'name' => $agentName, // 🔥 Clave: un draft por nombre de agente
                'completed_at' => null, // Solo actualizar drafts incompletos
            ],
            [
                'industry_type' => $data['agentIndustryType'] ?? null,
                'role_type' => $data['agentRoleType'] ?? null,
                'business_description' => $data['businessDescription'] ?? null,
                'business_hours' => $data['businessHours'] ?? null,
                'business_location' => $data['businessLocation'] ?? null,
                'payment_methods' => $data['paymentMethods'] ?? null,
                'tools_config' => $data['tools'] ?? null,
                'fallback_config' => $data['fallback_config'] ?? null,
                'custom_tools' => $data['customTools'] ?? null,
                'generated_flow' => $data['generatedFlow'] ?? null,
                'current_step' => $data['step'] ?? 1,
                'updated_at' => now(),
            ]
        );
    }

    /**
     * Elimina drafts viejos (más de 7 días) de un vendor
     */
    public static function deleteOldDrafts(int $vendorId): int
    {
        return self::byVendor($vendorId)
            ->incomplete()
            ->olderThanDays(15)
            ->delete();
    }

    /**
     * Obtiene el draft activo (incompleto) de un vendor
     * @deprecated Usar getActiveDrafts() para obtener todos
     */
    public static function getActiveDraft(int $vendorId): ?self
    {
        return self::byVendor($vendorId)
            ->incomplete()
            ->orderBy('created_at', 'desc')
            ->first();
    }

    /**
     * Obtiene TODOS los drafts activos (incompletos) de un vendor
     */
    public static function getActiveDrafts(int $vendorId): \Illuminate\Database\Eloquent\Collection
    {
        return self::byVendor($vendorId)
            ->incomplete()
            ->orderBy('updated_at', 'desc')
            ->get();
    }
}
