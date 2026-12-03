<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannelType;
use App\Enums\NotificationEvent;
use App\Jobs\SendEmailAlert;
use App\Jobs\SendTelegramAlert;
use App\Jobs\SendWebhookAlert;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\Workspace;

class NotificationService
{
    /**
     * Queue alert delivery for every eligible recipient and channel.
     *
     * @param  array<string, string>  $context
     */
    public function dispatch(
        Workspace $workspace,
        NotificationEvent $event,
        string $title,
        string $message,
        ?Incident $incident = null,
        ?Monitor $monitor = null,
        array $context = [],
    ): void {
        if (! $workspace->notificationEnabled($event->value)) {
            return;
        }

        $actionUrl = $monitor
            ? route('monitors.show', ['workspace' => $workspace->slug, 'monitor' => $monitor->id])
            : route('dashboard', ['workspace' => $workspace->slug]);

        $members = $workspace->members()
            ->whereNotNull('users.email_verified_at')
            ->get();

        $preferences = NotificationPreference::query()
            ->where('workspace_id', $workspace->id)
            ->where('event', $event->value)
            ->get()
            ->keyBy('user_id');

        foreach ($members as $member) {
            $preference = $preferences->get($member->id);

            if ($preference && ! $preference->email_enabled) {
                continue;
            }

            $log = NotificationLog::create([
                'workspace_id' => $workspace->id,
                'incident_id' => $incident?->id,
                'event' => $event->value,
                'channel_type' => NotificationChannelType::Email->value,
                'recipient' => $member->email,
                'status' => 'pending',
            ]);

            SendEmailAlert::dispatch(
                $log->id,
                $member->email,
                $title,
                $message,
                $actionUrl,
                $context,
            );
        }

        $channels = $workspace->notificationChannels()
            ->whereIn('type', [
                NotificationChannelType::Telegram->value,
                NotificationChannelType::Webhook->value,
            ])
            ->where('is_enabled', true)
            ->get();

        foreach ($channels as $channel) {
            if ($channel->type === NotificationChannelType::Telegram) {
                $this->dispatchTelegram($workspace, $channel, $event, $title, $message, $incident, $actionUrl, $context);
            }

            if ($channel->type === NotificationChannelType::Webhook) {
                $this->dispatchWebhook($workspace, $channel, $event, $title, $message, $incident, $actionUrl, $context);
            }
        }
    }

    /**
     * @param  array<string, string>  $context
     */
    private function dispatchTelegram(
        Workspace $workspace,
        NotificationChannel $channel,
        NotificationEvent $event,
        string $title,
        string $message,
        ?Incident $incident,
        string $actionUrl,
        array $context,
    ): void {
        $log = NotificationLog::create([
            'workspace_id' => $workspace->id,
            'incident_id' => $incident?->id,
            'channel_id' => $channel->id,
            'event' => $event->value,
            'channel_type' => NotificationChannelType::Telegram->value,
            'recipient' => $channel->name,
            'status' => 'pending',
        ]);

        SendTelegramAlert::dispatch(
            $log->id,
            $channel->id,
            $title,
            $message,
            $actionUrl,
            $context,
        );
    }

    /**
     * @param  array<string, string>  $context
     */
    private function dispatchWebhook(
        Workspace $workspace,
        NotificationChannel $channel,
        NotificationEvent $event,
        string $title,
        string $message,
        ?Incident $incident,
        string $actionUrl,
        array $context,
    ): void {
        $log = NotificationLog::create([
            'workspace_id' => $workspace->id,
            'incident_id' => $incident?->id,
            'channel_id' => $channel->id,
            'event' => $event->value,
            'channel_type' => NotificationChannelType::Webhook->value,
            'recipient' => $channel->name,
            'status' => 'pending',
        ]);

        SendWebhookAlert::dispatch(
            $log->id,
            $channel->id,
            $event->value,
            $title,
            $message,
            $actionUrl,
            $context,
        );
    }
}
