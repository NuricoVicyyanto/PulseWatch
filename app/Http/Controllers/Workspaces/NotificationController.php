<?php

namespace App\Http\Controllers\Workspaces;

use App\Enums\NotificationChannelType;
use App\Enums\NotificationEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\NotificationChannelRequest;
use App\Http\Requests\Workspaces\NotificationPreferenceRequest;
use App\Http\Requests\Workspaces\NotificationSettingsRequest;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\Workspace;
use App\Services\Audit\AuditLogger;
use App\Services\Monitoring\UnsafeUrlException;
use App\Services\Monitoring\UrlValidator;
use App\Services\Notifications\TelegramSender;
use App\Services\Notifications\WebhookSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class NotificationController extends Controller
{
    public function index(Workspace $workspace, Request $request): Response
    {
        $this->authorize('view', $workspace);

        $channels = $workspace->notificationChannels()
            ->latest()
            ->get()
            ->map(fn (NotificationChannel $channel): array => [
                'id' => $channel->id,
                'type' => $channel->type->value,
                'name' => $channel->name,
                'is_enabled' => $channel->is_enabled,
                'verified' => $channel->verified_at !== null,
                'created_at' => $channel->created_at?->toIso8601String(),
            ]);

        $preferences = NotificationPreference::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $request->user()->id)
            ->get()
            ->keyBy('event');

        $events = collect(NotificationEvent::all())->map(function (NotificationEvent $event) use ($workspace, $preferences): array {
            $preference = $preferences->get($event->value);

            return [
                'event' => $event->value,
                'label' => $event->label(),
                'description' => $event->description(),
                'workspace_enabled' => $workspace->notificationEnabled($event->value),
                'email_enabled' => $preference?->email_enabled ?? true,
                'telegram_enabled' => $preference?->telegram_enabled ?? true,
            ];
        });

        $logs = NotificationLog::query()
            ->where('workspace_id', $workspace->id)
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (NotificationLog $log): array => [
                'id' => $log->id,
                'event' => $log->event,
                'channel_type' => $log->channel_type,
                'recipient' => $log->recipient,
                'status' => $log->status,
                'sent_at' => $log->sent_at?->toIso8601String(),
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Notifications/Index', [
            'channels' => $channels,
            'events' => $events,
            'logs' => $logs,
            'canManage' => $request->user()->can('manageNotifications', $workspace),
            'mailer' => config('mail.default'),
        ]);
    }

    public function updateSettings(NotificationSettingsRequest $request, Workspace $workspace, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manageNotifications', $workspace);

        $settings = $workspace->settings ?? [];
        $settings['notifications']['events'] = $request->input('events');

        $workspace->update(['settings' => $settings]);

        $audit->log('notifications.settings_updated', $workspace, $workspace);

        return back()->with('success', 'Workspace notification settings updated.');
    }

    public function updatePreferences(NotificationPreferenceRequest $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('view', $workspace);

        foreach ($request->input('preferences') as $preference) {
            NotificationPreference::query()->updateOrCreate(
                [
                    'workspace_id' => $workspace->id,
                    'user_id' => $request->user()->id,
                    'event' => $preference['event'],
                ],
                [
                    'email_enabled' => (bool) $preference['email_enabled'],
                    'telegram_enabled' => (bool) $preference['telegram_enabled'],
                ],
            );
        }

        return back()->with('success', 'Your notification preferences were saved.');
    }

    public function store(NotificationChannelRequest $request, Workspace $workspace, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manageNotifications', $workspace);

        $type = NotificationChannelType::from($request->string('type')->value());

        if ($type === NotificationChannelType::Webhook) {
            try {
                app(UrlValidator::class)->validate($request->string('webhook_url')->value());
            } catch (UnsafeUrlException $exception) {
                throw ValidationException::withMessages(['webhook_url' => $exception->getMessage()]);
            }
        }

        $config = $type === NotificationChannelType::Telegram
            ? [
                'bot_token' => $request->string('bot_token')->value(),
                'chat_id' => $request->string('chat_id')->value(),
            ]
            : [
                'url' => $request->string('webhook_url')->value(),
                'secret' => $request->string('webhook_secret')->value(),
            ];

        $channel = $workspace->notificationChannels()->create([
            'type' => $type,
            'name' => $request->string('name')->value(),
            'config' => $config,
            'is_enabled' => true,
        ]);

        $audit->log('notifications.channel_created', $workspace, $channel, ['type' => $type->value, 'name' => $channel->name]);

        return back()->with('success', 'Notification channel added.');
    }

    public function toggle(Workspace $workspace, NotificationChannel $channel): RedirectResponse
    {
        $this->authorize('manageNotifications', $workspace);
        abort_unless($channel->workspace_id === $workspace->id, 404);

        $channel->update(['is_enabled' => ! $channel->is_enabled]);

        return back()->with('success', $channel->is_enabled ? 'Channel enabled.' : 'Channel disabled.');
    }

    public function destroy(Workspace $workspace, NotificationChannel $channel, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manageNotifications', $workspace);
        abort_unless($channel->workspace_id === $workspace->id, 404);

        $audit->log('notifications.channel_deleted', $workspace, $channel, ['name' => $channel->name]);
        $channel->delete();

        return back()->with('success', 'Channel removed.');
    }

    public function test(Workspace $workspace, NotificationChannel $channel, TelegramSender $telegram, WebhookSender $webhook): RedirectResponse
    {
        $this->authorize('manageNotifications', $workspace);
        abort_unless($channel->workspace_id === $workspace->id, 404);

        try {
            if ($channel->type === NotificationChannelType::Telegram) {
                $telegram->send(
                    $channel,
                    'PulseWatch test alert',
                    'This is a test notification from your PulseWatch workspace.',
                    ['Workspace' => $workspace->name],
                    route('dashboard', ['workspace' => $workspace->slug]),
                );
            } elseif ($channel->type === NotificationChannelType::Webhook) {
                $webhook->send(
                    $channel,
                    'test',
                    'PulseWatch test alert',
                    'This is a test notification from your PulseWatch workspace.',
                    ['Workspace' => $workspace->name],
                    route('dashboard', ['workspace' => $workspace->slug]),
                );
            } else {
                throw ValidationException::withMessages(['channel' => 'This channel cannot be tested.']);
            }

            $channel->update(['verified_at' => now()]);
        } catch (Throwable) {
            return back()->with('error', 'The test message could not be delivered. Check the channel configuration.');
        }

        return back()->with('success', 'Test notification sent.');
    }
}
