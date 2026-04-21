<?php
// app/Console/Commands/ResetMessageLimits.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ChatLimit;
use Carbon\Carbon;

class ResetMessageLimits extends Command
{
    protected $signature = 'chat:reset-limits';
    protected $description = 'Reset daily message limits for all users';

    public function handle()
    {
        $today = Carbon::today();
        
        // Update all records where last_reset_date is before today
        $updated = ChatLimit::where('last_reset_date', '<', $today)
            ->update([
                'daily_count' => 0,
                'last_reset_date' => $today
            ]);
        
        $this->info("Reset {$updated} message limit records.");
        
        return 0;
    }
}