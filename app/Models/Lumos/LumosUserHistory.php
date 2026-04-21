<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LumosUserHistory extends Model
{
    protected $table = 'lumos_user_histories';
    
    protected $fillable = [
        'user_id',
        'step_id',
        'data',
        'lumos_reading_id',
        'status'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(LumosUser::class, 'user_id');
    }

    public function reading(): BelongsTo
    {
        return $this->belongsTo(LumosReading::class, 'lumos_reading_id');
    }
}

