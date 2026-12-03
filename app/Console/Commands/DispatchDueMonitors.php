<?php

namespace App\Console\Commands;

use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class DispatchDueMonitors extends Command
{
    protected $signature = 'monitors:dispatch';

    protected $description = 'Dispatch monitoring jobs for every monitor whose interval has elapsed.';

    public function handle(): int
    {
        $dispatched = 0;

        Monitor::query()
            ->where('is_enabled', true)
            ->whereNull('agent_id')
            ->where(function ($query): void {
                $query->whereNull('next_check_at')
                    ->orWhere('next_check_at', '<=', now());
            })
            ->orderBy('next_check_at')
            ->chunkById(200, function ($monitors) use (&$dispatched): void {
                foreach ($monitors as $monitor) {
                    $lock = Cache::lock("monitor:dispatch:{$monitor->id}", 120);

                    if (! $lock->get()) {
                        continue;
                    }

                    try {
                        // Atomic claim: only one scheduler process may reschedule this monitor.
                        $claimed = Monitor::query()
                            ->whereKey($monitor->id)
                            ->where('is_enabled', true)
                            ->whereNull('agent_id')
                            ->where(function ($query): void {
                                $query->whereNull('next_check_at')
                                    ->orWhere('next_check_at', '<=', now());
                            })
                            ->update([
                                'next_check_at' => now()->addMinutes($monitor->interval_minutes),
                            ]);

                        if ($claimed === 1) {
                            CheckMonitor::dispatch($monitor->id);
                            $dispatched++;
                        }
                    } finally {
                        $lock->release();
                    }
                }
            });

        $this->info("Dispatched {$dispatched} monitor check(s).");

        return self::SUCCESS;
    }
}
