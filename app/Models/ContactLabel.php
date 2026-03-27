<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactLabel extends Model
{
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'contact_labels';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'contacts__id',
        'labels__id',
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
     * Get the contact that owns the contact label.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contacts__id', '_id');
    }

    /**
     * Get the label that owns the contact label.
     */
    public function label(): BelongsTo
    {
        return $this->belongsTo(Label::class, 'labels__id', '_id');
    }
}
