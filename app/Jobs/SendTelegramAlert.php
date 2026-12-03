<?php

namespace App\Jobs;

use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Services\Notifications\TelegramSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendTelegramAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    /**
     * @param  array<string, string>  $context
     */
    public function __construct(
        public readonly string $logId,
        public readonly string $channelId,
        public readonly string $subjectLine,
        public readonly string $message,
        public readonly ?string $actionUrl = null,
        public readonly array $context = [],
    ) {
        $this->onQueue(config('pulsewatch.queues.notifications'));
    }

    public function handle(TelegramSender $sender): void
    {
        $log = NotificationLog::query()->find($this->logId);
        $channel = NotificationChannel::query()->find($this->channelId);

        if (! $log || ! $channel) {
            return;
        }

        try {
            $sender->send($channel, $this->subjectLine, $this->message, $this->context, $this->actionUrl);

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
