<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Model;

class LumosHint extends Model
{
    protected $table = 'lumos_hints';
    
    protected $fillable = [
        'content'
    ];
}

