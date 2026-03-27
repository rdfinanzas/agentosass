<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAgentToolLog extends Model
{
    protected $table = 'ai_agent_tool_logs';

    public $timestamps = false;

    protected $fillable = [
        'ai_agent_tools__id',
        'ai_agents__id',
        'vendors__id',
        'uid',
        'parameters',
        'request_body',
        'response_body',
        'http_status_code',
        'execution_time_ms',
        'success',
        'error_message',
        'was_cached',
        'cache_key',
        'executed_at',
    ];

    protected $casts = [
        'ai_agent_tools__id' => 'integer',
        'ai_agents__id' => 'integer',
        'vendors__id' => 'integer',
        'parameters' => 'array',
        'http_status_code' => 'integer',
        'execution_time_ms' => 'integer',
        'success' => 'boolean',
        'was_cached' => 'boolean',
        'executed_at' => 'datetime',
    ];

    public function tool(): BelongsTo
    {
        return $this->belongsTo(AiAgentTool::class, 'ai_agent_tools__id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agents__id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendors__id', '_id');
    }

    public function scopeSuccessful($query)
    {
        return $query->where('success', true);
    }

    public function scopeFailed($query)
    {
        return $query->where('success', false);
    }

    public function scopeCached($query)
    {
        return $query->where('was_cached', true);
    }

    public function scopeForVendor($query, $vendorId)
    {
        return $query->where('vendors__id', $vendorId);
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
