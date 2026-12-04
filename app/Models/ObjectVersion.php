<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a stored version of a key-value object.
 *
 * Each record contains the object's key, JSON value,
 * and its UNIX timestamp.
 *
 * @author Vandana Pareek
 */

class ObjectVersion extends Model
{
    // Disable Laravel's default created_at & updated_at string columns
    public $timestamps = false;

    // Attributes that can be mass assigned.
    protected $fillable = [
        'object_key',
        'value',
        'timestamp',
    ];

    // Attribute type conversions.
    protected $casts = [
        'value' => 'json',
        'timestamp' => 'integer',
    ];
}
