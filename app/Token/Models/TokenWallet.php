<?php

namespace App\Token\Models;

use Illuminate\Database\Eloquent\Model;

class TokenWallet extends Model
{
    protected $table = 'token_wallets';

    protected $fillable = [
        'user_id',
        'balance',
        'lifetime_earned',
        'lifetime_spent',
    ];

    protected $casts = [
        'balance' => 'integer',
        'lifetime_earned' => 'integer',
        'lifetime_spent' => 'integer',
    ];
}


