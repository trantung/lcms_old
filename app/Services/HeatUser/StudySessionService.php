<?php

namespace App\Services\HeatUser;

use App\Models\HeatUser\StudentStudySession;
use App\Models\HeatUser\StudentDailyStudyTime;
use App\Models\HeatUser\StudentHistoryStudyTime;
use App\Models\HeatUser\StudentContestStudyTime;
use App\Models\StudentScore;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class StudySessionService
{
    const MIN_SESSION_DURATION_MINUTES = 5;
    const HEARTBEAT_INTERVAL_MINUTES = 5;
    const HEARTBEAT_TIMEOUT_MINUTES = 10;

    /**
     * Start a new study session
     */
    public function startSession($studentId, $idHistoryContest, $idBaiKiemTra, $idHistory, $tenantConnection)
    {
        // Check if there's an existing active/auto_ended session
        $existingSession = StudentStudySession::on($tenantConnection)->where('student_id', $studentId)
            ->where('id_history', $idHistory)
            ->whereIn('status', [StudentStudySession::STATUS_ACTIVE, StudentStudySession::STATUS_AUTO_ENDED])
            ->first();

        if ($existingSession) {
            return [
                'success' => false,
                'type' => 'need_continue',
                'session_id' => $existingSession->id,
                'status' => $existingSession->status,
                'message' => 'Có bài làm chưa hoàn thành. Vui lòng tiếp tục.'
            ];
        }

        // Create new session
        $session = StudentStudySession::on($tenantConnection)->create([
            'student_id' => $studentId,
            'id_history_contest' => $idHistoryContest,
            'id_history' => $idHistory,
            'id_bai_kiem_tra' => $idBaiKiemTra,
            'session_start_at' => now(),
            'last_heartbeat_at' => now(),
            'status' => StudentStudySession::STATUS_ACTIVE,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        Log::info('Study session started', [
            'session_id' => $session->id,
            'student_id' => $studentId,
            'id_history' => $idHistory,
        ]);

        return [
            'success' => true,
            'type' => 'new',
            'session_id' => $session->id,
            'message' => 'Bắt đầu session mới'
        ];
    }

    /**
     * Continue an existing session
     */
    public function continueSession($studentId, $sessionId, $tenantConnection)
    {
        $session = StudentStudySession::on($tenantConnection)->where('id', $sessionId)
            ->where('student_id', $studentId)
            ->whereIn('status', [StudentStudySession::STATUS_ACTIVE, StudentStudySession::STATUS_AUTO_ENDED])
            ->first();
            
        if (!$session) {
            throw new \Exception('Không tìm thấy session để tiếp tục. Vui lòng start mới.');
        }

        // If session is still active (not auto-ended yet), end it first
        if ($session->status === StudentStudySession::STATUS_ACTIVE) {
            $endTime = $session->last_heartbeat_at
                ? Carbon::parse($session->last_heartbeat_at)
                : Carbon::parse($session->session_start_at)->addMinutes(self::MIN_SESSION_DURATION_MINUTES);

            $this->endSessionWithTime($session, $endTime, StudentStudySession::STATUS_PAUSED, $tenantConnection);
        }

        // Create new session for continuation
        $newSession = StudentStudySession::on($tenantConnection)->create([
            'student_id' => $session->student_id,
            'id_history_contest' => $session->id_history_contest,
            'id_history' => $session->id_history,
            'id_bai_kiem_tra' => $session->id_bai_kiem_tra,
            'session_start_at' => now(),
            'last_heartbeat_at' => now(),
            'status' => StudentStudySession::STATUS_ACTIVE,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        Log::info('Study session continued', [
            'old_session_id' => $session->id,
            'new_session_id' => $newSession->id,
            'student_id' => $studentId,
        ]);

        return [
            'success' => true,
            'session_id' => $newSession->id,
            'old_session_id' => $session->id,
            'old_session_duration_minutes' => round($session->adjusted_duration_seconds / 60, 2),
            'message' => 'Tiếp tục làm bài'
        ];
    }

    /**
     * Heartbeat - keep session alive
     */
    public function heartbeat($sessionId, $studentId, $tenantConnection)
    {
        $session = StudentStudySession::on($tenantConnection)->where('id', $sessionId)
            ->where('student_id', $studentId)
            ->where('status', StudentStudySession::STATUS_ACTIVE)
            ->first();

        if (!$session) {
            return [
                'success' => false,
                'message' => 'Session không tồn tại hoặc đã kết thúc'
            ];
        }

        $session->update([
            'last_heartbeat_at' => now()
        ]);

        return [
            'success' => true,
            'message' => 'Heartbeat updated'
        ];
    }

    /**
     * Submit/End session
     */
    public function submitSession($sessionId, $studentId, $tenantConnection)
    {
        $session = StudentStudySession::on($tenantConnection)->where('id', $sessionId)
            ->where('student_id', $studentId)
            ->where('status', StudentStudySession::STATUS_ACTIVE)
            ->first();

        if (!$session) {
            throw new \Exception('Session không tồn tại hoặc đã kết thúc');
        }

        // Submit uses current time (now) as end time
        $this->endSessionWithTime($session, now(), StudentStudySession::STATUS_COMPLETED, $tenantConnection);

        Log::info('Study session submitted', [
            'session_id' => $session->id,
            'student_id' => $studentId,
            'duration_minutes' => $session->adjusted_duration_minutes,
        ]);

        return [
            'success' => true,
            'duration_minutes' => round($session->adjusted_duration_seconds / 60, 2),
            'message' => 'Đã nộp bài thành công'
        ];
    }

    /**
     * Stop session - user actively stops
     */
    public function stopSession($sessionId, $studentId, $tenantConnection)
    {
        $session = StudentStudySession::on($tenantConnection)->where('id', $sessionId)
            ->where('student_id', $studentId)
            ->where('status', StudentStudySession::STATUS_ACTIVE)
            ->first();

        if (!$session) {
            throw new \Exception('Session không tồn tại hoặc đã kết thúc');
        }

        // Stop uses current time (now) as end time
        $this->endSessionWithTime($session, now(), StudentStudySession::STATUS_STOPPED, $tenantConnection);

        Log::info('Study session stopped', [
            'session_id' => $session->id,
            'student_id' => $studentId,
            'duration_minutes' => $session->adjusted_duration_minutes,
        ]);

        return [
            'success' => true,
            'session_id' => $session->id,
            'duration_minutes' => round($session->adjusted_duration_seconds / 60, 2),
            'message' => 'Đã dừng session thành công. Lần sau cần start mới.'
        ];
    }

    /**
     * Auto end inactive sessions (called by cron job)
     */
    /**
     * Auto-end inactive sessions for a specific tenant connection
     * 
     * @param string|null $tenantConnection Tenant database connection name
     * @return int Number of sessions ended
     */
    public function autoEndInactiveSessions($tenantConnection = null)
    {
        // Use lock key with tenant connection to avoid conflicts
        // $lockKey = $tenantConnection ? "auto_end_sessions_{$tenantConnection}" : 'auto_end_sessions';
        // $lock = Cache::lock($lockKey, 300); // 5 minutes timeout
        // $tenantConnection = 'lms_tenant_icc';
        // if (!$lock->get()) {
        //     Log::info('Auto-end job skipped: another process is running', [
        //         'tenant_connection' => $tenantConnection
        //     ]);
        //     return 0;
        // }

        try {
            $timeoutThreshold = now()->subMinutes(self::HEARTBEAT_TIMEOUT_MINUTES);
            $count = 0;
            
            Log::info('Auto-end sessions: Starting query', [
                'tenant_connection' => $tenantConnection,
                'timeout_threshold' => $timeoutThreshold->format('Y-m-d H:i:s'),
                'current_time' => now()->format('Y-m-d H:i:s'),
                'heartbeat_timeout_minutes' => self::HEARTBEAT_TIMEOUT_MINUTES,
            ]);
            
            // Build query with tenant connection
            $query = $tenantConnection 
                ? StudentStudySession::on($tenantConnection)
                : StudentStudySession::query();

            // Get count before processing
            $totalActiveSessions = (clone $query)
                ->where('status', StudentStudySession::STATUS_ACTIVE)
                ->count();
                
            Log::info('Auto-end sessions: Total active sessions found', [
                'tenant_connection' => $tenantConnection,
                'total_active' => $totalActiveSessions,
            ]);

            // Debug: Check some active sessions to see their last_heartbeat_at
            $sampleSessions = (clone $query)
                ->where('status', StudentStudySession::STATUS_ACTIVE)
                ->orderBy('last_heartbeat_at', 'desc')
                ->limit(5)
                ->get(['id', 'student_id', 'last_heartbeat_at', 'session_start_at', 'status']);

            Log::info('Auto-end sessions: Sample active sessions', [
                'tenant_connection' => $tenantConnection,
                'timeout_threshold' => $timeoutThreshold->format('Y-m-d H:i:s'),
                'samples' => $sampleSessions->map(function($s) use ($timeoutThreshold) {
                    return [
                        'id' => $s->id,
                        'student_id' => $s->student_id,
                        'last_heartbeat_at' => $s->last_heartbeat_at ? Carbon::parse($s->last_heartbeat_at)->format('Y-m-d H:i:s') : null,
                        'session_start_at' => Carbon::parse($s->session_start_at)->format('Y-m-d H:i:s'),
                        'is_timed_out' => $s->last_heartbeat_at ? Carbon::parse($s->last_heartbeat_at)->lt($timeoutThreshold) : true,
                        'minutes_since_heartbeat' => $s->last_heartbeat_at ? abs(now()->diffInMinutes(Carbon::parse($s->last_heartbeat_at), false)) : null,
                    ];
                })->toArray(),
            ]);

            // Count sessions that match timeout condition
            $timedOutCount = (clone $query)
                ->where('status', StudentStudySession::STATUS_ACTIVE)
                ->where(function($query) use ($timeoutThreshold) {
                    $query->where('last_heartbeat_at', '<', $timeoutThreshold)
                          ->orWhereNull('last_heartbeat_at');
                })
                ->count();

            Log::info('Auto-end sessions: Sessions matching timeout condition', [
                'tenant_connection' => $tenantConnection,
                'total_active' => $totalActiveSessions,
                'timed_out_count' => $timedOutCount,
                'timeout_threshold' => $timeoutThreshold->format('Y-m-d H:i:s'),
            ]);

            // Process in chunks to avoid memory issues
            $query->where('status', StudentStudySession::STATUS_ACTIVE)
                ->where(function($query) use ($timeoutThreshold) {
                    $query->where('last_heartbeat_at', '<', $timeoutThreshold)
                          ->orWhereNull('last_heartbeat_at');
                })
                ->chunkById(500, function($sessions) use (&$count, $tenantConnection, $timeoutThreshold) {
                    Log::info('Auto-end sessions: Processing chunk', [
                        'tenant_connection' => $tenantConnection,
                        'chunk_size' => $sessions->count(),
                    ]);
                    
                    // Use tenant connection for transaction
                    $connection = $tenantConnection ?? config('database.default');
                    DB::connection($connection)->beginTransaction();

                    try {
                        foreach ($sessions as $session) {
                            // Refresh to get latest data
                            $session->refresh();

                            // Double-check status (might have been updated by another process)
                            if ($session->status !== StudentStudySession::STATUS_ACTIVE) {
                                Log::debug('Auto-end sessions: Skipping non-active session', [
                                    'session_id' => $session->id,
                                    'status' => $session->status,
                                ]);
                                continue;
                            }

                            // Calculate end time: user can be active up to HEARTBEAT_INTERVAL_MINUTES after last heartbeat
                            // But don't exceed current time (session has already timed out)
                            if ($session->last_heartbeat_at) {
                                $endTime = Carbon::parse($session->last_heartbeat_at)->addMinutes(self::HEARTBEAT_INTERVAL_MINUTES);
                                // Don't exceed current time since session has timed out
                                if ($endTime->gt(now())) {
                                    $endTime = now();
                                }
                            } else {
                                // No heartbeat, use session_start_at + HEARTBEAT_INTERVAL_MINUTES
                                $endTime = Carbon::parse($session->session_start_at)->addMinutes(self::HEARTBEAT_INTERVAL_MINUTES);
                            }

                            Log::info('Auto-end sessions: Ending session', [
                                'session_id' => $session->id,
                                'student_id' => $session->student_id,
                                'last_heartbeat_at' => $session->last_heartbeat_at,
                                'session_start_at' => $session->session_start_at,
                                'end_time' => $endTime->format('Y-m-d H:i:s'),
                                'tenant_connection' => $tenantConnection,
                            ]);

                            // Use the tenant connection passed to method
                            $this->endSessionWithTime($session, $endTime, StudentStudySession::STATUS_AUTO_ENDED, $tenantConnection);

                            $count++;
                        }

                        DB::connection($connection)->commit();
                    } catch (\Exception $e) {
                        DB::connection($connection)->rollBack();
                        Log::error('Error in chunk processing', [
                            'error' => $e->getMessage(),
                            'tenant_connection' => $tenantConnection
                        ]);
                    }
                });

            Log::info("Auto ended {$count} inactive sessions", [
                'tenant_connection' => $tenantConnection
            ]);

            return $count;

        } catch (\Exception $e) {
            Log::error('Auto-end sessions failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'tenant_connection' => $tenantConnection
            ]);
            throw $e;
        } finally {
            // $lock->release();
        }
    }

    /**
     * End session with specific time
     */
    private function endSessionWithTime(StudentStudySession $session, Carbon $endTime, $status, $tenantConnection)
    {
        $startTime = Carbon::parse($session->session_start_at);
        
        // Calculate actual duration - ensure it's always positive
        // Use startTime->diffInSeconds(endTime) to ensure positive value
        $durationSeconds = abs($startTime->diffInSeconds($endTime));
        $durationMinutes = $durationSeconds / 60;
        // dd($durationSeconds, $durationMinutes);

        // Apply rounding rules: round up to nearest multiple of 5 minutes
        // - If < 5 minutes → round up to 5 minutes
        // - If >= 5 minutes → round up to nearest multiple of 5 minutes (e.g., 43 → 45)
        if ($durationMinutes < 5) {
            $adjustedMinutes = 5;
        } else {
            $adjustedMinutes = ceil($durationMinutes / 5) * 5;
        }
        
        $adjustedSeconds = $adjustedMinutes * 60;

        // Update session
        $session->update([
            'session_end_at' => $endTime,
            'status' => $status,
            'duration_seconds' => $durationSeconds,
            'adjusted_duration_seconds' => $adjustedSeconds,
        ]);

        // Refresh session to get updated values
        $session->refresh();
        // Distribute time across days (pass calculated values to avoid reading from session)
        $this->distributeDailyTime($session, $startTime, $endTime, $durationSeconds, $adjustedSeconds, $tenantConnection);
        
        // Update history-level aggregation
        $this->updateHistoryStudyTime($session, $adjustedMinutes, $status, $tenantConnection);
        
        // Update contest-level aggregation
        $this->updateContestStudyTime($session, $adjustedMinutes, $status, $tenantConnection);
    }

    /**
     * Distribute time across days (handle cross-day sessions)
     */
    private function distributeDailyTime(StudentStudySession $session, Carbon $startTime, Carbon $endTime, $durationSeconds, $adjustedSeconds, $tenantConnection)
    {
        $currentDate = $startTime->copy()->startOfDay();
        $endDate = $endTime->copy()->startOfDay();
        
        Log::info('distributeDailyTime START', [
            'session_id' => $session->id,
            'student_id' => $session->student_id,
            'startTime' => $startTime->format('Y-m-d H:i:s'),
            'endTime' => $endTime->format('Y-m-d H:i:s'),
            'currentDate' => $currentDate->format('Y-m-d H:i:s'),
            'endDate' => $endDate->format('Y-m-d H:i:s'),
            'durationSeconds' => $durationSeconds,
            'adjustedSeconds' => $adjustedSeconds,
            'tenantConnection' => $tenantConnection
        ]);
        
        $loopCount = 0;
        while ($currentDate <= $endDate) {
            $loopCount++;
            $dayStart = $currentDate->copy();
            $dayEnd = $currentDate->copy()->endOfDay();

            // Determine actual start/end for this day
            $sessionStartInDay = $startTime->greaterThan($dayStart) ? $startTime : $dayStart;
            $sessionEndInDay = $endTime->lessThan($dayEnd) ? $endTime : $dayEnd;

            // Calculate actual seconds in this day - ensure it's always positive
            $secondsInDay = abs($sessionStartInDay->diffInSeconds($sessionEndInDay));

            Log::info('distributeDailyTime LOOP', [
                'loop_count' => $loopCount,
                'currentDate' => $currentDate->format('Y-m-d'),
                'dayStart' => $dayStart->format('Y-m-d H:i:s'),
                'dayEnd' => $dayEnd->format('Y-m-d H:i:s'),
                'sessionStartInDay' => $sessionStartInDay->format('Y-m-d H:i:s'),
                'sessionEndInDay' => $sessionEndInDay->format('Y-m-d H:i:s'),
                'secondsInDay' => $secondsInDay,
                'will_skip' => $secondsInDay <= 0
            ]);

            if ($secondsInDay <= 0) {
                Log::warning('distributeDailyTime SKIP: secondsInDay <= 0', [
                    'currentDate' => $currentDate->format('Y-m-d'),
                    'secondsInDay' => $secondsInDay
                ]);
                $currentDate->addDay();
                continue;
            }

            // Proportionally distribute adjusted time
            if ($durationSeconds > 0) {
                $proportion = $secondsInDay / $durationSeconds;
                $adjustedSecondsInDay = round($adjustedSeconds * $proportion);
            } else {
                $adjustedSecondsInDay = $secondsInDay;
            }

            Log::info('distributeDailyTime CALLING updateDailyStudyTime', [
                'student_id' => $session->student_id,
                'date' => $currentDate->toDateString(),
                'adjustedSecondsInDay' => $adjustedSecondsInDay,
                'adjustedMinutesInDay' => $adjustedSecondsInDay / 60,
                'tenantConnection' => $tenantConnection
            ]);

            // Update daily statistics
            $this->updateDailyStudyTime(
                $session->student_id,
                $currentDate->toDateString(),
                $adjustedSecondsInDay / 60, // convert to minutes
                $tenantConnection
            );

            $currentDate->addDay();
        }
        
        Log::info('distributeDailyTime END', [
            'session_id' => $session->id,
            'total_loops' => $loopCount
        ]);
    }

    /**
     * Update daily study time statistics
     */
    private function updateDailyStudyTime($studentId, $date, $minutes, $tenantConnection)
    {
        if (!$tenantConnection) {
            Log::warning('updateDailyStudyTime: tenantConnection is null', [
                'student_id' => $studentId,
                'date' => $date,
                'minutes' => $minutes
            ]);
            return;
        }

        try {
            $query = StudentDailyStudyTime::on($tenantConnection);
            
            $existing = $query->where('student_id', $studentId)
                ->where('study_date', $date)
                ->first();

            if ($existing) {
                // Update existing record
                $query->where('student_id', $studentId)
                    ->where('study_date', $date)
                    ->update([
                        'total_minutes' => DB::raw("total_minutes + {$minutes}"),
                        'session_count' => DB::raw('session_count + 1'),
                    ]);
            } else {
                // Create new record
                Log::info('Create new daily study time', [
                    'student_id' => $studentId,
                    'date' => $date,
                    'minutes' => $minutes,
                    'tenantConnection' => $tenantConnection
                ]);
                StudentDailyStudyTime::on($tenantConnection)->create([
                    'student_id' => $studentId,
                    'study_date' => $date,
                    'total_minutes' => $minutes,
                    'session_count' => 1,
                ]);
            }

            Log::info('Updated daily study time', [
                'student_id' => $studentId,
                'date' => $date,
                'minutes' => $minutes,
                'tenant_connection' => $tenantConnection
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update daily study time', [
                'student_id' => $studentId,
                'date' => $date,
                'minutes' => $minutes,
                'tenant_connection' => $tenantConnection,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get student statistics by date range
     */
    public function getStudentStatistics($studentId, $fromDate, $toDate)
    {
        $dailyStats = StudentDailyStudyTime::where('student_id', $studentId)
            ->whereBetween('study_date', [$fromDate, $toDate])
            ->orderBy('study_date')
            ->get()
            ->map(function($stat) {
                return [
                    'date' => $stat->study_date->format('Y-m-d'),
                    'total_minutes' => round($stat->total_minutes, 2),
                    'total_hours' => round($stat->total_minutes / 60, 2),
                    'formatted_time' => $stat->formatted_time,
                    'session_count' => $stat->session_count,
                ];
            });

        return [
            'student_id' => $studentId,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'total_days' => $dailyStats->count(),
            'total_minutes' => round($dailyStats->sum('total_minutes'), 2),
            'total_hours' => round($dailyStats->sum('total_minutes') / 60, 2),
            'total_sessions' => $dailyStats->sum('session_count'),
            'daily_breakdown' => $dailyStats,
        ];
    }

    // /**
    //  * Get heatmap data for last 12 months
    //  * Returns daily study time data for heatmap calendar visualization
    //  * Based on student_score and student_contest_study_time
    //  * 
    //  * Logic:
    //  * 1. Get idHistoryContest from student_score in last 12 months
    //  * 2. Get contest study time records from student_contest_study_time
    //  * 3. Distribute total_minutes across days based on first_started_at and last_activity_at
    //  * 
    //  * @param int $studentId
    //  * @param string|null $tenantConnection
    //  * @return array
    //  */
    // public function getHeatmapData($studentId, $tenantConnection = null)
    // {
    //     // Calculate date range: same month last year to current month
    //     // Example: If current is Nov 2025, range is Nov 2024 - Nov 2025 (12 months)
    //     $now = Carbon::now();
    //     $fromDate = $now->copy()->subYear()->startOfMonth();
    //     $toDate = $now->copy()->endOfMonth();

    //     // Step 1: Get idHistoryContest from student_score in last 12 months
    //     $studentScoreQuery = $tenantConnection 
    //         ? StudentScore::on($tenantConnection)
    //         : StudentScore::query();
            
    //     $studentScores = $studentScoreQuery->where('student_id', $studentId)
    //         ->whereNotNull('idHistoryContest')
    //         ->whereBetween('created_at', [$fromDate, $toDate])
    //         ->get();

    //     if ($studentScores->isEmpty()) {
    //         // No score data, return empty data for all days
    //         return $this->generateEmptyDailyData($studentId, $fromDate, $toDate);
    //     }

    //     // Get unique idHistoryContest array
    //     $contestIds = $studentScores->pluck('idHistoryContest')->filter()->unique()->toArray();

    //     if (empty($contestIds)) {
    //         return $this->generateEmptyDailyData($studentId, $fromDate, $toDate);
    //     }

    //     // Step 2: Get contest study time records from student_contest_study_time
    //     $contestTimeQuery = $tenantConnection 
    //         ? StudentContestStudyTime::on($tenantConnection)
    //         : StudentContestStudyTime::query();
            
    //     $contestTimes = $contestTimeQuery->where('student_id', $studentId)
    //         ->whereIn('id_history_contest', $contestIds)
    //         ->whereNotNull('total_minutes')
    //         ->where('total_minutes', '>', 0)
    //         ->get();

    //     if ($contestTimes->isEmpty()) {
    //         return $this->generateEmptyDailyData($studentId, $fromDate, $toDate);
    //     }

    //     // Step 3: Distribute total_minutes across days
    //     $dailyTimeMap = $this->distributeContestTimeToDays($contestTimes, $fromDate, $toDate);

    //     // Generate all days in the range and map with data
    //     $dailyData = [];
    //     $currentDate = $fromDate->copy();

    //     while ($currentDate <= $toDate) {
    //         $dateKey = $currentDate->format('Y-m-d');
    //         $totalSeconds = $dailyTimeMap->get($dateKey, 0);
    //         $totalMinutes = floor($totalSeconds / 60);

    //         $dailyData[] = [
    //             'date' => $dateKey,
    //             'total_seconds' => (int)$totalSeconds,
    //             'total_minutes' => (int)$totalMinutes,
    //         ];

    //         $currentDate->addDay();
    //     }

    //     return [
    //         'student_id' => $studentId,
    //         'from_date' => $fromDate->format('Y-m-d'),
    //         'to_date' => $toDate->format('Y-m-d'),
    //         'daily_data' => $dailyData,
    //     ];
    // }

        /**
     * Get heatmap data for last 12 months
     * Returns daily study time data for heatmap calendar visualization
     * Based on student_daily_study_time table
     * 
     * @param int $studentId
     * @param string|null $tenantConnection
     * @return array
     */
    public function getHeatmapData($studentId, $tenantConnection = null)
    {
        // Calculate date range: same month last year to current month
        // Example: If current is Nov 2025, range is Nov 2024 - Nov 2025 (12 months)
        $now = Carbon::now();
        $fromDate = $now->copy()->subYear()->startOfMonth();
        $toDate = $now->copy()->endOfMonth();

        // Get daily study time records from student_daily_study_time
        $dailyTimeQuery = $tenantConnection 
            ? StudentDailyStudyTime::on($tenantConnection)
            : StudentDailyStudyTime::query();
            
        $dailyTimes = $dailyTimeQuery->where('student_id', $studentId)
            ->whereBetween('study_date', [$fromDate->format('Y-m-d'), $toDate->format('Y-m-d')])
            ->where('total_minutes', '>', 0)
            ->get()
            ->keyBy(function($item) {
                return $item->study_date->format('Y-m-d');
            });

        // Generate all days in the range and map with data
        $dailyData = [];
        $currentDate = $fromDate->copy();

        while ($currentDate <= $toDate) {
            $dateKey = $currentDate->format('Y-m-d');
            $dailyTime = $dailyTimes->get($dateKey);
            
            if ($dailyTime) {
                $totalMinutes = (float)$dailyTime->total_minutes;
                $totalSeconds = (int)round($totalMinutes * 60);
            } else {
                $totalMinutes = 0;
                $totalSeconds = 0;
            }

            $dailyData[] = [
                'date' => $dateKey,
                'total_seconds' => $totalSeconds,
                'total_minutes' => (int)floor($totalMinutes),
            ];

            $currentDate->addDay();
        }

        return [
            'student_id' => $studentId,
            'from_date' => $fromDate->format('Y-m-d'),
            'to_date' => $toDate->format('Y-m-d'),
            'daily_data' => $dailyData,
        ];
    }

    /**
     * Debug method: Get raw data from student_score and student_contest_study_time
     * for specific dates to verify heatmap calculation
     * 
     * @param int $studentId
     * @param string $startDate Format: Y-m-d
     * @param string $endDate Format: Y-m-d
     * @param string|null $tenantConnection
     * @return array
     */
    public function getDebugHeatmapData($studentId, $startDate, $endDate, $tenantConnection = null)
    {
        $fromDate = Carbon::parse($startDate)->startOfDay();
        $toDate = Carbon::parse($endDate)->endOfDay();

        // Step 1: Get student_score records
        $studentScoreQuery = $tenantConnection 
            ? StudentScore::on($tenantConnection)
            : StudentScore::query();
            
        $studentScores = $studentScoreQuery->where('student_id', $studentId)
            ->whereNotNull('idHistoryContest')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->get();

        // Step 2: Get unique contest IDs
        $contestIds = $studentScores->pluck('idHistoryContest')->filter()->unique()->toArray();

        // Step 3: Get contest study time records
        $contestTimeQuery = $tenantConnection 
            ? StudentContestStudyTime::on($tenantConnection)
            : StudentContestStudyTime::query();
            
        $contestTimes = $contestTimeQuery->where('student_id', $studentId)
            ->whereIn('id_history_contest', $contestIds)
            ->get();

        // Step 4: Calculate daily distribution
        $dailyTimeMap = $this->distributeContestTimeToDays($contestTimes, $fromDate, $toDate);

        // Format contest times for debug
        $contestTimesDebug = $contestTimes->map(function($ct) {
            return [
                'id' => $ct->id,
                'id_history_contest' => $ct->id_history_contest,
                'total_minutes' => $ct->total_minutes,
                'first_started_at' => $ct->first_started_at ? $ct->first_started_at->format('Y-m-d H:i:s') : null,
                'last_activity_at' => $ct->last_activity_at ? $ct->last_activity_at->format('Y-m-d H:i:s') : null,
                'status' => $ct->status,
            ];
        });

        // Format daily data
        $dailyData = [];
        $currentDate = $fromDate->copy();
        while ($currentDate <= $toDate) {
            $dateKey = $currentDate->format('Y-m-d');
            $totalSeconds = $dailyTimeMap->get($dateKey, 0);
            $totalMinutes = floor($totalSeconds / 60);

            $dailyData[] = [
                'date' => $dateKey,
                'total_seconds' => (int)$totalSeconds,
                'total_minutes' => (int)$totalMinutes,
            ];

            $currentDate->addDay();
        }

        return [
            'student_id' => $studentId,
            'date_range' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'student_scores' => [
                'count' => $studentScores->count(),
                'records' => $studentScores->map(function($ss) {
                    return [
                        'id' => $ss->id,
                        'idHistoryContest' => $ss->idHistoryContest,
                        'created_at' => $ss->created_at ? $ss->created_at->format('Y-m-d H:i:s') : null,
                    ];
                }),
            ],
            'contest_ids' => $contestIds,
            'contest_study_times' => [
                'count' => $contestTimes->count(),
                'records' => $contestTimesDebug,
            ],
            'daily_data' => $dailyData,
        ];
    }

    /**
     * Distribute contest study time across days
     * Distributes total_minutes from contest study time records across days
     * based on first_started_at and last_activity_at
     * 
     * @param Collection $contestTimes
     * @param Carbon $fromDate
     * @param Carbon $toDate
     * @return Collection Map of date => total_seconds
     */
    private function distributeContestTimeToDays(Collection $contestTimes, Carbon $fromDate, Carbon $toDate): Collection
    {
        $dailyTimeMap = collect();

        foreach ($contestTimes as $contestTime) {
            $totalMinutes = (float)$contestTime->total_minutes;
            
            if ($totalMinutes <= 0) {
                continue;
            }

            $totalSeconds = floor($totalMinutes * 60);

            // Get date range for this contest
            $firstStarted = $contestTime->first_started_at 
                ? Carbon::parse($contestTime->first_started_at) 
                : null;
            $lastActivity = $contestTime->last_activity_at 
                ? Carbon::parse($contestTime->last_activity_at) 
                : null;

            // If no dates, skip this contest
            if (!$firstStarted && !$lastActivity) {
                continue;
            }

            // Determine date range
            $startDate = $firstStarted ? $firstStarted->copy()->startOfDay() : $lastActivity->copy()->startOfDay();
            $endDate = $lastActivity ? $lastActivity->copy()->startOfDay() : $firstStarted->copy()->startOfDay();

            // Clamp to date range
            if ($startDate < $fromDate) {
                $startDate = $fromDate->copy();
            }
            if ($endDate > $toDate) {
                $endDate = $toDate->copy();
            }

            // Calculate number of days
            $daysCount = max(1, $startDate->diffInDays($endDate) + 1);

            // Distribute time evenly across days
            $secondsPerDay = floor($totalSeconds / $daysCount);
            $remainingSeconds = $totalSeconds - ($secondsPerDay * $daysCount);

            $currentDate = $startDate->copy();
            $dayIndex = 0;

            while ($currentDate <= $endDate && $currentDate <= $toDate) {
                $dateKey = $currentDate->format('Y-m-d');
                
                // Add base seconds per day
                $secondsForDay = $secondsPerDay;
                
                // Distribute remaining seconds to first days
                if ($dayIndex < $remainingSeconds) {
                    $secondsForDay += 1;
                }

                $dailyTimeMap->put($dateKey, $dailyTimeMap->get($dateKey, 0) + $secondsForDay);

                $currentDate->addDay();
                $dayIndex++;
            }
        }

        return $dailyTimeMap;
    }

    /**
     * Generate empty daily data for all days in range
     * 
     * @param int $studentId
     * @param Carbon $fromDate
     * @param Carbon $toDate
     * @return array
     */
    private function generateEmptyDailyData($studentId, Carbon $fromDate, Carbon $toDate): array
    {
        $dailyData = [];
        $currentDate = $fromDate->copy();

        while ($currentDate <= $toDate) {
            $dailyData[] = [
                'date' => $currentDate->format('Y-m-d'),
                'total_seconds' => 0,
                'total_minutes' => 0,
            ];

            $currentDate->addDay();
        }

        return [
            'student_id' => $studentId,
            'from_date' => $fromDate->format('Y-m-d'),
            'to_date' => $toDate->format('Y-m-d'),
            'daily_data' => $dailyData,
        ];
    }

    /**
     * Get student current active session
     */
    public function getActiveSession($studentId, $idHistory)
    {
        return StudentStudySession::where('student_id', $studentId)
            ->where('id_history', $idHistory)
            ->whereIn('status', [StudentStudySession::STATUS_ACTIVE, StudentStudySession::STATUS_AUTO_ENDED])
            ->first();
    }
    
    /**
     * Check if student has existing session that can be continued
     * Returns session info if exists
     */
    public function checkExistingSession($studentId, $idHistory = null, $idHistoryContest = null, $tenantConnection)
    {
        $query = StudentStudySession::on($tenantConnection)->where('student_id', $studentId)
            ->whereIn('status', [StudentStudySession::STATUS_ACTIVE, StudentStudySession::STATUS_AUTO_ENDED]);
        
        if ($idHistory) {
            $query->where('id_history', $idHistory);
        } elseif ($idHistoryContest) {
            $query->where('id_history_contest', $idHistoryContest);
        } else {
            return null;
        }
        
        $session = $query->orderBy('created_at', 'desc')->first();
        
        if (!$session) {
            return [
                'has_existing' => false,
                'session_id' => null,
                'status' => null,
                'message' => 'No existing session found'
            ];
        }
        
        return [
            'has_existing' => true,
            'session_id' => $session->id,
            'id_history' => $session->id_history,
            'id_history_contest' => $session->id_history_contest,
            'status' => $session->status,
            'started_at' => $session->session_start_at,
            'last_heartbeat_at' => $session->last_heartbeat_at,
            'message' => 'Found existing session that can be continued'
        ];
    }
    
    /**
     * Update history-level study time aggregation
     */
    private function updateHistoryStudyTime(StudentStudySession $session, $minutes, $sessionStatus, $tenantConnection)
    {
        // Determine aggregation status
        $aggStatus = StudentHistoryStudyTime::STATUS_IN_PROGRESS;
        if ($sessionStatus === StudentStudySession::STATUS_COMPLETED) {
            $aggStatus = StudentHistoryStudyTime::STATUS_COMPLETED;
        } elseif ($sessionStatus === StudentStudySession::STATUS_STOPPED) {
            $aggStatus = StudentHistoryStudyTime::STATUS_STOPPED;
        }
        
        // Find or create record
        $historyTime = StudentHistoryStudyTime::on($tenantConnection)->firstOrNew([
            'student_id' => $session->student_id,
            'id_history' => $session->id_history,
        ]);
        
        // If first time, set initial values
        if (!$historyTime->exists) {
            $historyTime->id_bai_kiem_tra = $session->id_bai_kiem_tra;
            $historyTime->first_started_at = $session->session_start_at;
            $historyTime->total_minutes = 0;
            $historyTime->session_count = 0;
            $historyTime->status = StudentHistoryStudyTime::STATUS_IN_PROGRESS;
        }
        
        // Update values
        $historyTime->total_minutes += $minutes;
        $historyTime->session_count += 1;
        $historyTime->last_activity_at = $session->session_end_at;
        
        // Update status if completed or stopped
        if ($aggStatus === StudentHistoryStudyTime::STATUS_COMPLETED) {
            $historyTime->status = StudentHistoryStudyTime::STATUS_COMPLETED;
            $historyTime->completed_at = $session->session_end_at;
        } elseif ($aggStatus === StudentHistoryStudyTime::STATUS_STOPPED) {
            $historyTime->status = StudentHistoryStudyTime::STATUS_STOPPED;
        }
        
        $historyTime->save();
        
        Log::info('Updated history study time', [
            'student_id' => $session->student_id,
            'id_history' => $session->id_history,
            'total_minutes' => $historyTime->total_minutes,
            'session_count' => $historyTime->session_count,
        ]);
    }
    
    /**
     * Update contest-level study time aggregation
     */
    private function updateContestStudyTime(StudentStudySession $session, $minutes, $sessionStatus, $tenantConnection)
    {
        // Find or create record
        $contestTime = StudentContestStudyTime::on($tenantConnection)->firstOrNew([
            'student_id' => $session->student_id,
            'id_history_contest' => $session->id_history_contest,
        ]);
        
        // If first time, set initial values
        if (!$contestTime->exists) {
            $contestTime->id_bai_kiem_tra = $session->id_bai_kiem_tra;
            $contestTime->first_started_at = $session->session_start_at;
            $contestTime->total_minutes = 0;
            $contestTime->total_sessions = 0;
            $contestTime->parts_completed = 0;
            $contestTime->total_parts = 1; // Will be updated if multi-part
            $contestTime->status = StudentContestStudyTime::STATUS_IN_PROGRESS;
        }
        
        // Update values
        $contestTime->total_minutes += $minutes;
        $contestTime->total_sessions += 1;
        $contestTime->last_activity_at = $session->session_end_at;
        
        // If this part is completed, increment parts_completed
        if ($sessionStatus === StudentStudySession::STATUS_COMPLETED) {
            // Check if this id_history was already counted as completed
            $alreadyCompleted = StudentHistoryStudyTime::on($tenantConnection)->where('student_id', $session->student_id)
                ->where('id_history', $session->id_history)
                ->where('status', StudentHistoryStudyTime::STATUS_COMPLETED)
                ->exists();
            
            // Only increment if this is the first completion of this id_history
            if ($alreadyCompleted) {
                // Get count of unique completed id_history for this contest
                $completedParts = StudentHistoryStudyTime::on($tenantConnection)->where('student_id', $session->student_id)
                    ->whereIn('id_history', function($query) use ($session, $tenantConnection) {
                        $query->select('id_history')
                            ->from('student_study_sessions')
                            ->where('student_id', $session->student_id)
                            ->where('id_history_contest', $session->id_history_contest);
                    })
                    ->where('status', StudentHistoryStudyTime::STATUS_COMPLETED)
                    ->count();
                
                $contestTime->parts_completed = $completedParts;
            }
            
            // Check if all parts completed
            if ($contestTime->parts_completed >= $contestTime->total_parts) {
                $contestTime->status = StudentContestStudyTime::STATUS_COMPLETED;
                $contestTime->completed_at = $session->session_end_at;
            }
        } elseif ($sessionStatus === StudentStudySession::STATUS_STOPPED) {
            $contestTime->status = StudentContestStudyTime::STATUS_STOPPED;
        }
        
        $contestTime->save();
        
        Log::info('Updated contest study time', [
            'student_id' => $session->student_id,
            'id_history_contest' => $session->id_history_contest,
            'total_minutes' => $contestTime->total_minutes,
            'parts_completed' => $contestTime->parts_completed,
        ]);
    }
}

