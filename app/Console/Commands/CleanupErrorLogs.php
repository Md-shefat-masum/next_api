<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanupErrorLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'error-logs:cleanup {--days=30 : Number of days to keep error logs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cleanup old error logs from database (default: keep last 30 days)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = (int) $this->option('days');
        $cutoffDate = now()->subDays($days);

        $this->info("Cleaning up error logs older than {$days} days (before {$cutoffDate->toDateString()})...");

        // Cleanup database error logs
        $deleted = \App\Models\ErrorLog::where('occurred_at', '<', $cutoffDate)->delete();
        $this->info("Deleted {$deleted} error log(s) from database.");

        // Cleanup log files older than 7 days
        $logPath = storage_path('logs');
        $filesDeleted = 0;
        
        if (is_dir($logPath)) {
            $files = glob($logPath . '/*.log');
            
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < now()->subDays(7)->timestamp) {
                    unlink($file);
                    $filesDeleted++;
                }
            }
            
            // Also cleanup daily rotated logs
            $dailyFiles = glob($logPath . '/laravel-*.log');
            foreach ($dailyFiles as $file) {
                if (is_file($file) && filemtime($file) < now()->subDays(7)->timestamp) {
                    unlink($file);
                    $filesDeleted++;
                }
            }
        }

        $this->info("Deleted {$filesDeleted} log file(s) older than 7 days.");

        return Command::SUCCESS;
    }
}
