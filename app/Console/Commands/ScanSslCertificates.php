<?php

namespace App\Console\Commands;

use App\Enums\NotificationEvent;
use App\Models\Monitor;
use App\Services\Notifications\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ScanSslCertificates extends Command
{
    protected $signature = 'monitors:scan-ssl';

    protected $description = 'Send alerts for HTTPS certificates approaching expiration.';

    public function handle(NotificationService $notifications): int
    {
        $warningDays = (int) config('pulsewatch.ssl.warning_days', 14);
        $alerted = 0;

        Monitor::query()
            ->with('workspace')
            ->where('is_enabled', true)
            ->whereNotNull('ssl_expires_at')
            ->where('ssl_expires_at', '<=', now()->addDays($warningDays))
            ->chunkById(100, function ($monitors) use ($notifications, &$alerted): void {
                foreach ($monitors as $monitor) {
                    $lock = Cache::lock("ssl-alert:{$monitor->id}:".now()->toDateString(), 86400);

                    if (! $lock->get()) {
                        continue;
                    }

                    $days = (int) now()->diffInDays($monitor->ssl_expires_at, false);
                    $expired = $days < 0;

                    $notifications->dispatch(
                        $monitor->workspace,
                        NotificationEvent::SslExpiring,
                        $expired ? "SSL certificate expired for {$monitor->name}" : "SSL certificate expires in {$days} days",
                        $expired
                            ? "The TLS certificate for {$monitor->name} has expired."
                            : "The TLS certificate for {$monitor->name} expires on {$monitor->ssl_expires_at->toFormattedDateString()}.",
                        null,
                        $monitor,
                        [
                            'Monitor' => $monitor->name,
                            'Issuer' => (string) $monitor->ssl_issuer,
                            'Expires' => $monitor->ssl_expires_at->toFormattedDateString(),
                        ],
                    );

                    $alerted++;
                }
            });

        $this->info("Queued {$alerted} SSL expiration alert(s).");

        return self::SUCCESS;
    }
}
