<?php

namespace App\Services\HeatUser;

use App\Models\HeatUser\StudentStudySession;
use App\Models\HeatUser\StudentDailyStudyTime;
use App\Models\HeatUser\StudentHistoryStudyTime;
use App\Models\HeatUser\StudentContestStudyTime;
use App\Helpers\HelperTenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * EXAMPLE FILE - Multi-Tenant Version
 * 
 * This file shows how to update methods to support multi-tenant.
 * Copy these patterns to your actual StudySessionService.php
 */
class StudySessionService_EXAMPLE
{
    const MIN_SESSION_DURATION_MINUTES = 5;
    const HEARTBEAT_INTERVAL_MINUTES = 5;
    const HEARTBEAT_TIMEOUT_MINUTES = 10;

    /**
     * EXAMPLE 1: Start Session (Multi-Tenant)
     */
    public function startSession($studentId, $idHistoryContest, $idBaiKiemTra, $idHistory)
    {
        // ⭐ Get tenant connection
        $tenantConnection = HelperTenant::getCurrentTenantConnection();
        
        // Check if there's an existing active/auto_ended session
        // ⭐ Use ->on($tenantConnection) for query
        $existingSession = StudentStudySession::on($tenantConnection)
            ->where('student_id', $studentId)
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
        // ⭐ Use ->on($tenantConnection) for create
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
            'tenant' => $tenantConnection, // ⭐ Log tenant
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
     * EXAMPLE 2: Heartbeat (Multi-Tenant)
     */
    public function heartbeat($sessionId, $studentId)
    {
        // ⭐ Get tenant connection
        $tenantConnection = HelperTenant::getCurrentTenantConnection();
        
        // ⭐ Use ->on($tenantConnection)
        $session = StudentStudySession::on($tenantConnection)
            ->where('id', $sessionId)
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
     * EXAMPLE 3: Auto End Inactive Sessions (Multi-Tenant)
     * 
     * ⚠️ Most complex method!
     */
    public function autoEndInactiveSessions()
    {
        // ⭐ Get tenant connection (set by cron command)
        $tenantConnection = HelperTenant::getCurrentTenantConnection();
        
        // ⭐ Add tenant to lock key to avoid conflicts between tenants
        $lock = Cache::lock('auto_end_sessions_' . $tenantConnection, 300);

        if (!$lock->get()) {
            Log::info('Auto-end job skipped: another process is running', [
                'tenant' => $tenantConnection
            ]);
            return 0;
        }

        try {
            $timeoutThreshold = now()->subMinutes(self::HEARTBEAT_TIMEOUT_MINUTES);
            $count = 0;

            // ⭐ Use ->on($tenantConnection) for query
            StudentStudySession::on($tenantConnection)
                ->where('status', StudentStudySession::STATUS_ACTIVE)
                ->where(function($query) use ($timeoutThreshold) {
                    $query->where('last_heartbeat_at', '<', $timeoutThreshold)
                          ->orWhereNull('last_heartbeat_at');
                })
                ->chunkById(500, function($sessions) use (&$count, $tenantConnection) {
                    // ⭐ Use tenant connection for transaction
                    DB::connection($tenantConnection)->beginTransaction();

                    try {
                        foreach ($sessions as $session) {
                            // ⭐ Set connection for existing model
                            $session->setConnection($tenantConnection);
                            $session->refresh();

                            // Double-check status
                            if ($session->status !== StudentStudySession::STATUS_ACTIVE) {
                                continue;
                            }

                            $endTime = $session->last_heartbeat_at
                                ? Carbon::parse($session->last_heartbeat_at)
                                : Carbon::parse($session->session_start_at)
                                    ->addMinutes(self::HEARTBEAT_INTERVAL_MINUTES);

                            // ⭐ Pass tenant connection to endSessionWithTime
                            $this->endSessionWithTime(
                                $session, 
                                $endTime, 
                                StudentStudySession::STATUS_AUTO_ENDED,
                                $tenantConnection // ⭐ Pass connection
                            );

                            $count++;
                        }

                        DB::connection($tenantConnection)->commit();
                    } catch (\Exception $e) {
                        DB::connection($tenantConnection)->rollBack();
                        Log::error('Error in chunk processing', [
                            'tenant' => $tenantConnection,
                            'error' => $e->getMessage()
                        ]);
                    }
                });

            Log::info("Auto ended sessions", [
                'tenant' => $tenantConnection,
                'count' => $count
            ]);

            return $count;

        } catch (\Exception $e) {
            Log::error('Auto-end sessions failed', [
                'tenant' => $tenantConnection,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        } finally {
            $lock->release();
        }
    }

    /**
     * EXAMPLE 4: End Session with Time (Multi-Tenant)
     * 
     * ⭐ Need to accept $tenantConnection parameter
     */
    private function endSessionWithTime(
        StudentStudySession $session, 
        Carbon $endTime, 
        $status,
        $tenantConnection = null // ⭐ Add parameter
    ) {
        // ⭐ Get tenant connection if not provided
        if (!$tenantConnection) {
            $tenantConnection = HelperTenant::getCurrentTenantConnection();
        }
        
        // ⭐ Ensure session uses correct connection
        $session->setConnection($tenantConnection);
        
        $startTime = Carbon::parse($session->session_start_at);

        // Calculate actual duration
        $durationSeconds = $endTime->diffInSeconds($startTime);
        $durationMinutes = $durationSeconds / 60;

        // Apply minimum 15 minutes rule
        $adjustedMinutes = max($durationMinutes, self::MIN_SESSION_DURATION_MINUTES);
        $adjustedSeconds = $adjustedMinutes * 60;

        // Update session
        $session->update([
            'session_end_at' => $endTime,
            'status' => $status,
            'duration_seconds' => $durationSeconds,
            'adjusted_duration_seconds' => $adjustedSeconds,
        ]);

        // Distribute time across days
        $this->distributeDailyTime($session, $startTime, $endTime, $tenantConnection);

        // Update history-level aggregation
        $this->updateHistoryStudyTime($session, $adjustedMinutes, $status, $tenantConnection);

        // Update contest-level aggregation
        $this->updateContestStudyTime($session, $adjustedMinutes, $status, $tenantConnection);
    }

    /**
     * EXAMPLE 5: Update Daily Study Time (Multi-Tenant)
     */
    private function updateDailyStudyTime($studentId, $date, $minutes, $tenantConnection = null)
    {
        // ⭐ Get tenant connection if not provided
        if (!$tenantConnection) {
            $tenantConnection = HelperTenant::getCurrentTenantConnection();
        }
        
        // ⭐ Use ->on($tenantConnection) for updateOrCreate
        StudentDailyStudyTime::on($tenantConnection)->updateOrCreate(
            [
                'student_id' => $studentId,
                'study_date' => $date,
            ],
            [
                'total_minutes' => DB::raw("total_minutes + {$minutes}"),
                'session_count' => DB::raw('session_count + 1'),
            ]
        );
    }

    /**
     * EXAMPLE 6: Update History Study Time (Multi-Tenant)
     */
    private function updateHistoryStudyTime(
        StudentStudySession $session, 
        $minutes, 
        $sessionStatus,
        $tenantConnection = null
    ) {
        // ⭐ Get tenant connection if not provided
        if (!$tenantConnection) {
            $tenantConnection = HelperTenant::getCurrentTenantConnection();
        }
        
        // Determine aggregation status
        $aggStatus = StudentHistoryStudyTime::STATUS_IN_PROGRESS;
        if ($sessionStatus === StudentStudySession::STATUS_COMPLETED) {
            $aggStatus = StudentHistoryStudyTime::STATUS_COMPLETED;
        } elseif ($sessionStatus === StudentStudySession::STATUS_STOPPED) {
            $aggStatus = StudentHistoryStudyTime::STATUS_STOPPED;
        }

        // ⭐ Use ->on($tenantConnection) for firstOrNew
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
            'tenant' => $tenantConnection,
            'student_id' => $session->student_id,
            'id_history' => $session->id_history,
            'total_minutes' => $historyTime->total_minutes,
        ]);
    }

    /**
     * EXAMPLE 7: Check Existing Session (Multi-Tenant)
     */
    public function checkExistingSession($studentId, $idHistory = null, $idHistoryContest = null)
    {
        // ⭐ Get tenant connection
        $tenantConnection = HelperTenant::getCurrentTenantConnection();
        
        // ⭐ Use ->on($tenantConnection)
        $query = StudentStudySession::on($tenantConnection)
            ->where('student_id', $studentId)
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
}

/**
 * 📝 PATTERN SUMMARY
 * 
 * 1. Add at start of method:
 *    $tenantConnection = HelperTenant::getCurrentTenantConnection();
 * 
 * 2. For queries:
 *    Model::on($tenantConnection)->where(...)->first()
 * 
 * 3. For create:
 *    Model::on($tenantConnection)->create([...])
 * 
 * 4. For existing models:
 *    $model->setConnection($tenantConnection)->update([...])
 * 
 * 5. For transactions:
 *    DB::connection($tenantConnection)->beginTransaction()
 * 
 * 6. For locks:
 *    Cache::lock('key_' . $tenantConnection, 300)
 * 
 * 7. In logs:
 *    Log::info('...', ['tenant' => $tenantConnection, ...])
 * 
 * 8. Pass connection to private methods:
 *    private function method($param, $tenantConnection = null)
 */

