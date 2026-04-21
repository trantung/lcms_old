<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\HeatUser\StudySessionService;
use App\Models\HeatUser\StudentStudySession;
use Illuminate\Support\Facades\Cache;

class AutoEndInactiveSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sessions:auto-end';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto end inactive study sessions based on heartbeat timeout';

    /**
     * Execute the console command.
     *
     * @param StudySessionService $service
     * @return int
     */
    public function handle(StudySessionService $service)
    {
        $startTime = microtime(true);

        $this->info('Starting auto-end inactive sessions job (Multi-Tenant)...');

        try {
            // Get all active tenant connections
            $tenantConnections = \App\Helpers\HelperTenant::getActiveTenantConnections();
            
            if (empty($tenantConnections)) {
                $this->warn('No active tenants found!');
                return Command::SUCCESS;
            }
            
            $this->info('Found ' . count($tenantConnections) . ' active tenants');
            
            $totalEnded = 0;
            $results = [];
            
            foreach ($tenantConnections as $tenantCode => $connectionName) {
                $this->newLine();
                $this->info("📌 Processing tenant: {$tenantCode} (connection: {$connectionName})");
                
                try {
                    // Set tenant connection in session for service to use
                    session(['tenant_connection' => $connectionName]);
                    
                    // Get metrics before for this tenant
                    $activeCount = StudentStudySession::on($connectionName)
                        ->where('status', StudentStudySession::STATUS_ACTIVE)
                        ->count();
                    
                    $this->info("  Active sessions: {$activeCount}");
                    
                    // Execute auto-end for this tenant
                    $tenantStartTime = microtime(true);
                    $endedCount = $service->autoEndInactiveSessions($connectionName);
                    $tenantExecutionTime = round((microtime(true) - $tenantStartTime) * 1000, 2);
                    
                    $totalEnded += $endedCount;
                    
                    $this->info("  ✓ Ended {$endedCount} sessions in {$tenantExecutionTime}ms");
                    
                    // Store per-tenant metrics
                    Cache::put("auto_end_metrics_{$tenantCode}", [
                        'tenant_code' => $tenantCode,
                        'last_run' => now(),
                        'ended_count' => $endedCount,
                        'execution_time_ms' => $tenantExecutionTime,
                        'active_sessions_before' => $activeCount,
                    ], 3600);
                    
                    $results[$tenantCode] = [
                        'success' => true,
                        'ended_count' => $endedCount,
                        'execution_time_ms' => $tenantExecutionTime,
                    ];
                    
                } catch (\Exception $e) {
                    $this->error("  ✗ Failed: " . $e->getMessage());
                    
                    $results[$tenantCode] = [
                        'success' => false,
                        'error' => $e->getMessage(),
                    ];
                }
            }
            
            // Calculate total execution time
            $totalExecutionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            // Summary
            $this->newLine();
            $this->info("═══════════════════════════════════════");
            $this->info("📊 SUMMARY");
            $this->info("═══════════════════════════════════════");
            $this->info("Total tenants processed: " . count($tenantConnections));
            $this->info("Total sessions ended: {$totalEnded}");
            $this->info("Total execution time: {$totalExecutionTime}ms");
            
            // Store global metrics
            Cache::put('auto_end_metrics_global', [
                'last_run' => now(),
                'total_ended' => $totalEnded,
                'total_execution_time_ms' => $totalExecutionTime,
                'tenants_processed' => count($tenantConnections),
                'results' => $results,
            ], 3600);
            
            // Alert if running slow
            if ($totalExecutionTime > 60000) { // > 60 seconds
                $this->warn("⚠ Job running slow: {$totalExecutionTime}ms");
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('✗ Global failure: ' . $e->getMessage());
            $this->error($e->getTraceAsString());

            return Command::FAILURE;
        }
    }
}

