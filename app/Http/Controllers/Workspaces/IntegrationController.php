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

        return Inertia::render('Integrations/Index', [
            'integrations' => [
                [
                    'key' => 'email',
                    'name' => 'Email',
                    'description' => 'Incident alerts delivered to every verified workspace member.',
                    'status' => 'connected',
                    'detail' => 'Mailer: '.config('mail.default'),
                ],
                [
                    'key' => 'telegram',
                    'name' => 'Telegram',
                    'description' => 'Send alerts to a Telegram chat through a bot token.',
                    'status' => $telegramChannels->where('is_enabled', true)->isNotEmpty() ? 'connected' : 'not_connected',
                    'detail' => $telegramChannels->count().' channel(s) configured',
                ],
                [
                    'key' => 'status_pages',
                    'name' => 'Public status pages',
                    'description' => 'Publish sanitized availability pages for customers.',
                    'status' => $workspace->statusPages()->where('is_public', true)->exists() ? 'connected' : 'not_connected',
                    'detail' => $workspace->statusPages()->count().' status page(s)',
                ],
            ],
            'canManage' => $request->user()->can('manageNotifications', $workspace),
        ]);
    }
}
