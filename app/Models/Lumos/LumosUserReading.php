<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LumosUserReading extends Model
{
    protected $table = 'lumos_user_reading';
    
    protected $fillable = [
        'user_id',
        'lumos_reading_id',
        'deadline',
        'status',
        'source'
    ];
    
    protected $casts = [
        'deadline' => 'datetime',
        'status' => 'integer'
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

