<?php

namespace App\Common\Database\Model;

use Illuminate\Database\Eloquent\Model;

class RateLimit extends Model
{
    protected $table = 'rate_limits';

    protected $keyType = 'string';
    public $incrementing = false;

    // Rate limits table doesn't have created_at and updated_at in the schema
    public $timestamps = false;

    protected $fillable = [
        'id',
        'key',
        'attempts',
        'last_attempt_at',
        'blocked_until',
    ];

    protected $casts = [
        'last_attempt_at' => 'datetime',
        'blocked_until' => 'datetime',
    ];
}
