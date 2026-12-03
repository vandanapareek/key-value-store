<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ObjectVersion extends Model
{
    // Disable Laravel's default created_at & updated_at string columns
    public $timestamps = false;

    protected $fillable = [
        'object_key',
        'value',
        'timestamp',
    ];

    protected $casts = [
        'value' => 'json',
        'timestamp' => 'integer',
    ];
}
