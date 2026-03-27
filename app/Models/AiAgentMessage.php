<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAgentMessage extends Model
{
    protected $table = 'ai_agent_messages';

    public $timestamps = false;

    protected $fillable = [
        'ai_agent_conversations__id',
        'uid',
        'role',
        'content',
        'tool_calls',
        'tool_results',
        'model_used',
        'tokens_used',
        'completion_time_ms',
        'user_feedback',
        'analytics',
    ];

    protected $casts = [
        'ai_agent_conversations__id' => 'integer',
        'tool_calls' => 'array',
        'tool_results' => 'array',
        'tokens_used' => 'integer',
        'completion_time_ms' => 'integer',
        'analytics' => 'array',
        'created_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiAgentConversation::class, 'ai_agent_conversations__id');
    }

    public function scopeOfRole($query, $role)
    {
        return $query->where('role', $role);
    }

    public function scopeForConversation($query, $conversationId)
    {
        return $query->where('ai_agent_conversations__id', $conversationId);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uid)) {
                $model->uid = \YesSecurity::generateUid();
            }
        });
    }
}
