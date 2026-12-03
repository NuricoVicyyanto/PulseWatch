<?php

namespace App\Http\Controllers\Workspaces;

use App\Enums\NotificationChannelType;
use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IntegrationController extends Controller
{
    public function index(Workspace $workspace, Request $request): Response
    {
        $this->authorize('view', $workspace);

        $channels = $workspace->notificationChannels()->get();
        $telegramChannels = $channels->filter(
            fn ($channel): bool => $channel->type === NotificationChannelType::Telegram,
        );
        $webhookChannels = $channels->filter(
            fn ($channel): bool => $channel->type === NotificationChannelType::Webhook,
        );

        return Inertia::render('Integrations/Index', [
            'integrations' => [
                [
                    'key' => 'email',
                    'name' => 'Email',
                    'description' => 'Alerts to verified members.',
                    'status' => 'connected',
                    'detail' => 'Mailer: '.config('mail.default'),
                ],
                [
                    'key' => 'telegram',
                    'name' => 'Telegram',
                    'description' => 'Alerts via bot.',
                    'status' => $telegramChannels->where('is_enabled', true)->isNotEmpty() ? 'connected' : 'not_connected',
                    'detail' => $telegramChannels->count().' channel(s) configured',
                ],
                [
                    'key' => 'webhook',
                    'name' => 'Webhook',
                    'description' => 'Slack, Discord or any HTTP endpoint.',
                    'status' => $webhookChannels->where('is_enabled', true)->isNotEmpty() ? 'connected' : 'not_connected',
                    'detail' => $webhookChannels->count().' channel(s) configured',
                ],
                [
                    'key' => 'status_pages',
                    'name' => 'Public status pages',
                    'description' => 'Share uptime and incidents.',
                    'status' => $workspace->statusPages()->where('is_public', true)->exists() ? 'connected' : 'not_connected',
                    'detail' => $workspace->statusPages()->count().' status page(s)',
                ],
            ],
            'canManage' => $request->user()->can('manageNotifications', $workspace),
        ]);
    }
}
