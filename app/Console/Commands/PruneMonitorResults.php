<?php

namespace App\Console\Commands;

use App\Models\MonitorResult;
use Illuminate\Console\Command;

class PruneMonitorResults extends Command
{
    protected $signature = 'monitors:prune {--days= : Override the retention window}';

    protected $description = 'Delete monitoring results older than the configured retention window.';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('pulsewatch.retention.monitor_results_days', 90));
        $cutoff = now()->subDays($days);
        $deleted = 0;

        do {
            $ids = MonitorResult::query()
                ->where('checked_at', '<', $cutoff)
                ->limit(1000)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $deleted += MonitorResult::query()->whereIn('id', $ids)->delete();
        } while ($ids->isNotEmpty());

        $this->info("Pruned {$deleted} result(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
