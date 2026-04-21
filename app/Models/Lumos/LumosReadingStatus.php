<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LumosReadingStatus extends Model
{
    protected $table = 'lumos_reading_status';
    
    protected $fillable = [
        'lumos_reading_id',
        'prompt_step_id'
    ];

    public function reading(): BelongsTo
    {
        return $this->belongsTo(LumosReading::class, 'lumos_reading_id');
    }
}


