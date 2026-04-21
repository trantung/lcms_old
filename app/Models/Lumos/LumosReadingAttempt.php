<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LumosReadingAttempt extends Model
{
    use HasFactory;

    protected $table = 'lumos_reading_attempts';

    protected $fillable = [
        'lumos_reading_id',
        'user_id',
        'attempt_no',
        'overall_comment',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function reading(): BelongsTo
    {
        return $this->belongsTo(LumosReading::class, 'lumos_reading_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(LumosUser::class, 'user_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(LumosUserHistory::class, 'attempt_id');
    }
}

