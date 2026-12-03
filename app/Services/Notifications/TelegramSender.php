<?php

namespace App\Services\Notifications;

use App\Models\NotificationChannel;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramSender
{
    /**
     * @param  array<string, string>  $context
     */
    public function send(NotificationChannel $channel, string $subject, string $message, array $context = [], ?string $actionUrl = null): void
    {
        $config = $channel->config ?? [];
        $token = (string) ($config['bot_token'] ?? '');
        $chatId = (string) ($config['chat_id'] ?? '');

        if ($token === '' || $chatId === '') {
            throw new RuntimeException('Telegram channel is not configured.');
        }

        $lines = ["<b>{$this->escape($subject)}</b>", $this->escape($message)];

        foreach ($context as $label => $value) {
            $lines[] = $this->escape("{$label}: {$value}");
        }

        if ($actionUrl) {
            $lines[] = '<a href="'.$this->escape($actionUrl).'">Open PulseWatch</a>';
        }

        $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chatId,
            'text' => implode("\n", $lines),
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ]);

        if (! $response->successful()) {
            // Never include the response body: it may echo the bot token.
            throw new RuntimeException('Telegram API rejected the message.');
        }
    }

    public function isConfigured(NotificationChannel $channel): bool
    {
        $config = $channel->config ?? [];

        return filled($config['bot_token'] ?? null) && filled($config['chat_id'] ?? null);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
