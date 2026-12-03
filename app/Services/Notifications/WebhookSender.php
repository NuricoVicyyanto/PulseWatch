<?php

namespace App\Services\Notifications;

use App\Models\NotificationChannel;
use App\Services\Monitoring\UrlValidator;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WebhookSender
{
    public function __construct(private readonly UrlValidator $urlValidator) {}

    /**
     * @param  array<string, string>  $context
     */
    public function send(
        NotificationChannel $channel,
        string $event,
        string $title,
        string $message,
        array $context = [],
        ?string $actionUrl = null,
    ): void {
        $config = $channel->config ?? [];
        $url = (string) ($config['url'] ?? '');

        if ($url === '') {
            throw new RuntimeException('Webhook URL is not configured.');
        }

        $validated = $this->urlValidator->validate($url);

        $text = trim($title."\n".$message.($actionUrl ? "\n".$actionUrl : ''));

        $payload = [
            'event' => $event,
            'title' => $title,
            'message' => $message,
            'text' => $text,
            'content' => $text,
            'context' => $context,
            'url' => $actionUrl,
            'source' => 'PulseWatch',
            'timestamp' => now()->toIso8601String(),
        ];

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $headers = [
            'Content-Type' => 'application/json',
            'User-Agent' => 'PulseWatch/1.0',
        ];

        $secret = (string) ($config['secret'] ?? '');

        if ($secret !== '') {
            $headers['X-PulseWatch-Signature'] = 'sha256='.hash_hmac('sha256', (string) $body, $secret);
        }

        $response = Http::timeout(10)->withHeaders($headers)->withBody((string) $body, 'application/json')->post($validated->url);

        if (! $response->successful()) {
            throw new RuntimeException('Webhook endpoint rejected the alert.');
        }
    }
}
