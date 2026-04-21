<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LumosRequest extends Model
{
    protected $table = 'lumos_requests';
    
    protected $fillable = [
        'lumos_reading_id',
        'request',
        'questions',
        'ai_response',
        'type',
        'is_order',
        'answer',
        'a_hint_01',
        'a_hint_02',
        'a_hint_03'
    ];

    public function reading(): BelongsTo
    {
        return $this->belongsTo(LumosReading::class, 'lumos_reading_id');
    }
}

