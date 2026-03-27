<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Label extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'labels';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'vendors__id',
        'title',
        'text_color',
        'bg_color',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the contact labels for the label.
     */
    public function contactLabels(): HasMany
    {
        return $this->hasMany(ContactLabel::class, 'labels__id', '_id');
    }
}
