<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use App\Notifications\AlertNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendEmailAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    /**
     * @param  array<string, string>  $context
     */
    public function __construct(
        public readonly string $logId,
        public readonly string $email,
        public readonly string $subjectLine,
        public readonly string $message,
        public readonly ?string $actionUrl = null,
        public readonly array $context = [],
    ) {
        $this->onQueue(config('pulsewatch.queues.notifications'));
    }

    public function handle(): void
    {
        $log = NotificationLog::query()->find($this->logId);

        if (! $log) {
            return;
        }

        try {
            Notification::route('mail', $this->email)->notify(
                new AlertNotification($this->subjectLine, $this->message, $this->actionUrl, $this->context),
            );

            $log->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        } catch (Throwable $exception) {
            report($exception);

            $log->update([
                'status' => 'failed',
                'error' => mb_substr($exception->getMessage(), 0, 500),
            ]);

            throw $exception;
        }
    }
}
