<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorExcelFile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'vendors__id',
        'uid',
        'file_name',
        'file_path',
        'file_size',
        'sheet_name',
        'row_count',
        'column_count',
        'headers',
        'data_mapping',
        'is_active',
        'last_used_at',
    ];

    protected $casts = [
        'headers' => 'array',
        'data_mapping' => 'array',
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
        'file_size' => 'integer',
        'row_count' => 'integer',
        'column_count' => 'integer',
    ];

    /**
     * Get the vendor that owns the Excel file.
     */
    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendors__id');
    }

    /**
     * Get the JSON file path
     */
    public function getJsonFilePathAttribute(): string
    {
        return storage_path('app/' . $this->file_path);
    }

    /**
     * Get the data from the JSON file
     */
    public function getDataAttribute(): array
    {
        $filePath = $this->getJsonFilePathAttribute();

        if (!file_exists($filePath)) {
            return [
                'headers' => $this->headers ?? [],
                'rows' => [],
                'metadata' => [
                    'sheet_name' => $this->sheet_name,
                    'row_count' => 0,
                    'column_count' => 0,
                ],
            ];
        }

        return json_decode(file_get_contents($filePath), true) ?: [];
    }

    /**
     * Scope for active Excel files
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for a specific vendor
     */
    public function scopeForVendor($query, $vendorId)
    {
        return $query->where('vendors__id', $vendorId);
    }

    /**
     * Mark as recently used
     */
    public function markAsUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }
}
