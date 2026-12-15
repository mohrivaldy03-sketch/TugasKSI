<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

class PruneActivityLogs extends Command
{
    protected $signature = 'activity-log:prune {--days= : Jumlah hari retensi (default dari config)}';

    protected $description = 'Hapus log aktivitas keamanan yang lebih lama dari masa retensi.';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('activity_log.retention_days', 30));
        $days = max(1, $days);

        $cutoff = now()->subDays($days);
        $deleted = 0;

        ActivityLog::query()
            ->where('created_at', '<', $cutoff)
            ->select('id')
            ->chunkById(500, function ($logs) use (&$deleted) {
                $ids = $logs->pluck('id');

                if ($ids->isNotEmpty()) {
                    $deleted += ActivityLog::whereIn('id', $ids)->delete();
                }
            });

        $this->info("Activity log lebih lama dari {$days} hari dihapus: {$deleted} baris.");

        return self::SUCCESS;
    }
}
