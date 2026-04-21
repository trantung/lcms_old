<?php
// app/Models/ChatLimit.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class ChatLimit extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'user_id',
        'daily_count',
        'last_reset_date',
    ];
    
    protected $casts = [
        'last_reset_date' => 'date',
    ];
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    /**
     * Check if the user has reached their daily message limit
     */
    public function hasReachedLimit($maxDailyMessages = 20)
    {
        // Reset counter if it's a new day
        $today = Carbon::today();
        if ($this->last_reset_date->lt($today)) {
            $this->daily_count = 0;
            $this->last_reset_date = $today;
            $this->save();
            return false;
        }
        
        return $this->daily_count >= $maxDailyMessages;
    }
    
    /**
     * Increment the user's daily message count
     */
    public function incrementCount()
    {
        $this->daily_count += 1;
        $this->save();
        
        return $this->daily_count;
    }
    
    /**
     * Get remaining messages for the day
     */
    public function remainingMessages($maxDailyMessages = 20)
    {
        // Reset counter if it's a new day
        $today = Carbon::today();
        if ($this->last_reset_date->lt($today)) {
            $this->daily_count = 0;
            $this->last_reset_date = $today;
            $this->save();
            return $maxDailyMessages;
        }
        
        return max(0, $maxDailyMessages - $this->daily_count);
    }
}