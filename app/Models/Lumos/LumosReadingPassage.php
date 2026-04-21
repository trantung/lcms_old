<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LumosReadingPassage extends Model
{
    protected $table = 'lumos_reading_passage';
    
    protected $fillable = [
        'lumos_reading_id',
        'code',
        'content',
        'role_id',
        'hint_id'
    ];

    public function reading(): BelongsTo
    {
        return $this->belongsTo(LumosReading::class, 'lumos_reading_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(LumosRole::class, 'role_id');
    }

    public function hint(): BelongsTo
    {
        return $this->belongsTo(LumosHint::class, 'hint_id');
    }
}

