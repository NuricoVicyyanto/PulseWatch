<?php

namespace Tests\Feature;

use App\Enums\NotificationChannelType;
use App\Enums\NotificationEvent;
use App\Jobs\SendEmailAlert;
use App\Models\NotificationLog;
use App\Services\Notifications\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_telegram_credentials_are_encrypted_and_hidden(): void
    {
        $workspace = $this->makeWorkspace();

        $channel = $workspace->notificationChannels()->create([
            'type' => NotificationChannelType::Telegram,
            'name' => 'Ops',
            'config' => [
                'bot_token' => '123456:super-secret-token',
                'chat_id' => '-100123',
            ],
            'is_enabled' => true,
        ]);

        $this->assertSame('123456:super-secret-token', $channel->fresh()->config['bot_token']);
        $this->assertArrayNotHasKey('config', $channel->toArray());

        $raw = DB::table('notification_channels')->where('id', $channel->id)->value('config');
        $this->assertStringNotContainsString('super-secret-token', (string) $raw);
    }

    public function test_alert_dispatch_queues_email_and_records_a_log(): void
    {
        Queue::fake();

        $workspace = $this->makeWorkspace();

        app(NotificationService::class)->dispatch(
            $workspace->refresh(),
            NotificationEvent::MonitorDown,
            'Monitor down',
            'The API is down.',
        );

        $this->assertSame(1, NotificationLog::query()->where('workspace_id', $workspace->id)->count());
        $this->assertDatabaseHas('notification_logs', [
            'workspace_id' => $workspace->id,
            'event' => NotificationEvent::MonitorDown->value,
            'status' => 'pending',
        ]);

        Queue::assertPushed(SendEmailAlert::class, 1);
    }

    public function test_disabled_workspace_events_do_not_queue_alerts(): void
    {
        Queue::fake();

        $workspace = $this->makeWorkspace();
        $workspace->update([
            'settings' => [
                'notifications' => [
                    'events' => [NotificationEvent::MonitorDown->value => false],
                ],
            ],
        ]);

        app(NotificationService::class)->dispatch(
            $workspace->refresh(),
            NotificationEvent::MonitorDown,
            'Monitor down',
            'The API is down.',
        );

        $this->assertSame(0, NotificationLog::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_telegram_channel_config_is_not_returned_to_the_frontend(): void
    {
        $workspace = $this->makeWorkspace();

        $workspace->notificationChannels()->create([
            'type' => NotificationChannelType::Telegram,
            'name' => 'Private bot',
            'config' => ['bot_token' => 'secret-token', 'chat_id' => '-1'],
        ]);

        $this->actingAs($workspace->owner)
            ->get("/workspaces/{$workspace->slug}/notifications")
            ->assertOk()
            ->assertDontSee('secret-token', false);
    }
}
