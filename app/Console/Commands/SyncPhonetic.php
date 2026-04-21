<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\ApiMoodle\ApiMoodleController;
use Illuminate\Http\Request;

class SyncPhonetic extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'moodle:sync-phonetic {--limit= : Limit number of records to process}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync phonetic transcription for terms in mdl_stepbystep_content table';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $this->info('Starting phonetic sync...');
            
            // Get limit from option
            $limit = $this->option('limit') ? (int)$this->option('limit') : null;
            
            // Query rows that need phonetic update from Moodle database
            $query = DB::connection('moodle')->table('stepbystep_content')
                ->where(function($q) {
                    $q->whereNull('phonetic')
                      ->orWhere('phonetic', '');
                })
                ->where('type', '=', 'vocabulary')
                ->whereNotNull('term')
                ->where('term', '!=', '');
            
            if ($limit) {
                $query->limit($limit);
                $this->info("Processing with limit: {$limit}");
            }
            
            $rows = $query->get();
            
            if ($rows->isEmpty()) {
                $this->info('No records found that need phonetic update.');
                return Command::SUCCESS;
            }
            
            $this->info("Found {$rows->count()} records to process.");
            
            $updated = 0;
            $failed = 0;
            $progressBar = $this->output->createProgressBar($rows->count());
            $progressBar->start();
            
            $apiController = new ApiMoodleController();
            
            foreach ($rows as $row) {
                try {
                    // Call syncMoodle method directly instead of HTTP request
                    $request = new Request(['name' => $row->term]);
                    $response = $apiController->syncMoodle($request);
                    
                    // Get response content as array
                    $responseContent = json_decode($response->getContent(), true);
                    
                    // Check if response is successful and has transcription
                    if (isset($responseContent['code']) && $responseContent['code'] == 200) {
                        $moodleVocabulary = $responseContent['data'] ?? null;
                        
                        if ($moodleVocabulary && isset($moodleVocabulary['transcription']) && !empty($moodleVocabulary['transcription'])) {
                            // Update the phonetic field in Moodle database
                            DB::connection('moodle')->table('stepbystep_content')
                                ->where('id', $row->id)
                                ->update([
                                    'phonetic' => $moodleVocabulary['transcription']
                                ]);
                            
                            $updated++;
                            Log::info("SyncPhonetic: Updated {$row->term}: {$moodleVocabulary['transcription']}");
                        } else {
                            $failed++;
                            Log::warning("SyncPhonetic: No transcription found for {$row->term}", ['response' => $responseContent]);
                        }
                    } else {
                        $failed++;
                        Log::warning("SyncPhonetic: Vocabulary not found for {$row->term}", ['response' => $responseContent]);
                    }
                } catch (\Exception $e) {
                    $failed++;
                    Log::error("SyncPhonetic: Exception for {$row->term}: " . $e->getMessage());
                }
                
                $progressBar->advance();
            }
            
            $progressBar->finish();
            $this->newLine(2);
            
            $this->info("Sync completed!");
            $this->info("Updated: {$updated}");
            $this->info("Failed: {$failed}");
            $this->info("Total: {$rows->count()}");
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            Log::error('SyncPhonetic Command Error: ' . $e->getMessage());
            $this->error('Error syncing phonetic: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
