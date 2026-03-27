<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiAgentConversation extends Model
{
    use SoftDeletes;

    protected $table = 'ai_agent_conversations';

    protected $fillable = [
        'ai_agents__id',
        'vendors__id',
        'contacts__id',
        'uid',
        'session_id',
        'title',
        'summary',
        'metadata',
        'message_count',
        'tool_call_count',
        'total_tokens_used',
        'status',
        'last_message_at',
    ];

    protected $casts = [
        'ai_agents__id' => 'integer',
        'vendors__id' => 'integer',
        'contacts__id' => 'integer',
        'metadata' => 'array',
        'message_count' => 'integer',
        'tool_call_count' => 'integer',
        'total_tokens_used' => 'integer',
        'last_message_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contacts__id', '_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiAgentMessage::class, 'ai_agent_conversations__id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForVendor($query, $vendorId)
    {
        return $query->where('vendors__id', $vendorId);
    }

    public function scopeForAgent($query, $agentId)
    {
        return $query->where('ai_agents__id', $agentId);
    }

    public function scopeForContact($query, $contactId)
    {
        return $query->where('contacts__id', $contactId);
    }

    public function scopeWithSession($query, $sessionId)
    {
        return $query->where('session_id', $sessionId);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uid)) {
                $model->uid = \YesSecurity::generateUid();
            }
            if (empty($model->session_id)) {
                $model->session_id = \YesSecurity::generateUid() . '-' . time();
            }
        });
    }
}
