<?php

namespace App\Token\Models;

use Illuminate\Database\Eloquent\Model;

class TokenTransaction extends Model
{
    protected $table = 'token_transactions';

    protected $fillable = [
        'user_id',
        'amount',
        'type',
        'reason_code',
        'ref_type',
        'ref_id',
        'meta',
    ];

    protected $casts = [
        'amount' => 'integer',
        'meta' => 'array',
    ];
}


