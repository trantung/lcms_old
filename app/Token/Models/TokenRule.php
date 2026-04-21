<?php

namespace App\Token\Models;

use Illuminate\Database\Eloquent\Model;

class TokenRule extends Model
{
    protected $table = 'token_rules';

    protected $fillable = [
        'code',
        'amount',
        'enabled',
        'direction',
        'daily_limit',
        'cooldown_seconds',
        'meta',
    ];

    protected $casts = [
        'amount' => 'integer',
        'enabled' => 'boolean',
        'daily_limit' => 'integer',
        'cooldown_seconds' => 'integer',
        'meta' => 'array',
    ];
}


