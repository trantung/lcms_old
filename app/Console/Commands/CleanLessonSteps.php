<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LessonStep;

class CleanLessonSteps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lesson-steps:clean 
                            {--course_id= : Clean steps for specific course ID}
                            {--all : Clean all lesson steps}
                            {--status= : Clean by status (pending, processing, completed, failed)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean lesson steps records from database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $courseId = $this->option('course_id');
        $all = $this->option('all');
        $status = $this->option('status');

        if (!$courseId && !$all && !$status) {
            $this->error('Please provide --course_id, --all, or --status option');
            $this->info('Examples:');
            $this->info('  php artisan lesson-steps:clean --course_id=ielts-writing-task-2');
            $this->info('  php artisan lesson-steps:clean --all');
            $this->info('  php artisan lesson-steps:clean --status=failed');
            return 1;
        }

        $query = LessonStep::query();

        if ($courseId) {
            $query->where('course_id', $courseId);
            $this->info("Cleaning lesson steps for course: {$courseId}");
        }

        if ($status) {
            $query->where('status', $status);
            $this->info("Cleaning lesson steps with status: {$status}");
        }

        if ($all) {
            $this->warn('This will delete ALL lesson steps!');
            if (!$this->confirm('Are you sure you want to continue?')) {
                $this->info('Operation cancelled.');
                return 0;
            }
            $this->info('Cleaning ALL lesson steps');
        }

        $count = $query->count();
        
        if ($count === 0) {
            $this->info('No records found to delete.');
            return 0;
        }

        $this->info("Found {$count} record(s) to delete.");

        if (!$this->confirm("Do you want to delete {$count} record(s)?")) {
            $this->info('Operation cancelled.');
            return 0;
        }

        $deleted = $query->delete();

        $this->info("Successfully deleted {$deleted} record(s).");

        return 0;
    }
}
