<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;

abstract class Model extends Eloquent
{
    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = '_id';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * The "type" of the auto-incrementing ID.
     *
     * @var string
     */
    protected $keyType = 'int';

    /**
     * Boot the model.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Generate UID automatically for all models
        static::creating(function ($model) {
            if (empty($model->_uid)) {
                $model->_uid = \YesSecurity::generateUid();
            }
        });
    }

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
     * Custom scope for searching across multiple columns
     */
    public function scopeSearch($query, $searchTerm, $searchableColumns)
    {
        if (!empty($searchTerm) && !empty($searchableColumns) && is_array($searchableColumns)) {
            $query->where(function ($whereQuery) use ($searchableColumns, $searchTerm) {
                foreach ($searchableColumns as $searchableFieldName) {
                    $whereQuery->orWhere(
                        $searchableFieldName,
                        'like',
                        '%' . $searchTerm . '%'
                    );
                }
            });
        }

        return $query;
    }

    /**
     * Get the table name with Laravel prefix
     */
    public function getTable()
    {
        return $this->table ?? parent::getTable();
    }
}
