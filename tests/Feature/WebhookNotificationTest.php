<?php

namespace Tests\Feature;

use App\Enums\NotificationChannelType;
use App\Enums\NotificationEvent;
use App\Jobs\SendWebhookAlert;
use App\Models\NotificationChannel;
use App\Services\Monitoring\UnsafeUrlException;
use App\Services\Notifications\NotificationService;
use App\Services\Notifications\WebhookSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class WebhookNotificationTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_webhook_alerts_are_queued(): void
    {
        Queue::fake();

        $workspace = $this->makeWorkspace();
        $workspace->notificationChannels()->create([
            'type' => NotificationChannelType::Webhook,
            'name' => 'Slack alerts',
            'config' => ['url' => 'https://93.184.216.34/hooks/slack'],
            'is_enabled' => true,
        ]);

        app(NotificationService::class)->dispatch(
            $workspace->refresh(),
            NotificationEvent::MonitorDown,
            'Monitor down',
            'The API is down.',
        );

        $this->assertDatabaseHas('notification_logs', [
            'workspace_id' => $workspace->id,
            'channel_type' => NotificationChannelType::Webhook->value,
            'event' => NotificationEvent::MonitorDown->value,
        ]);

        Queue::assertPushed(SendWebhookAlert::class, 1);
    }

    public function test_webhook_sender_signs_the_payload(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        $workspace = $this->makeWorkspace();
        $channel = $workspace->notificationChannels()->create([
            'type' => NotificationChannelType::Webhook,
            'name' => 'Slack alerts',
            'config' => [
                'url' => 'https://93.184.216.34/hooks/slack',
                'secret' => 'signing-secret',
            ],
            'is_enabled' => true,
        ]);

        app(WebhookSender::class)->send(
            $channel,
            NotificationEvent::MonitorDown->value,
            'Monitor down',
            'The API is down.',
            ['Monitor' => 'API'],
            'https://example.test/monitors/1',
        );

        Http::assertSent(function ($request): bool {
            $signature = $request->header('X-PulseWatch-Signature')[0] ?? '';
            $expected = 'sha256='.hash_hmac('sha256', $request->body(), 'signing-secret');

            return $request->url() === 'https://93.184.216.34/hooks/slack'
                && $request['event'] === NotificationEvent::MonitorDown->value
                && $signature === $expected;
        });
    }

    public function test_webhook_urls_are_ssrf_checked(): void
    {
        $workspace = $this->makeWorkspace();
        $channel = $workspace->notificationChannels()->create([
            'type' => NotificationChannelType::Webhook,
            'name' => 'Internal',
            'config' => ['url' => 'http://127.0.0.1/hook'],
            'is_enabled' => true,
        ]);

        $this->expectException(UnsafeUrlException::class);

        app(WebhookSender::class)->send(
            $channel,
            NotificationEvent::MonitorDown->value,
            'Monitor down',
            'The API is down.',
        );
    }

    public function test_webhook_channel_secrets_are_encrypted(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)
            ->post("/workspaces/{$workspace->slug}/notifications/channels", [
                'name' => 'Slack alerts',
                'type' => 'webhook',
                'webhook_url' => 'https://93.184.216.34/hooks/slack',
                'webhook_secret' => 'super-secret',
            ])
            ->assertSessionHasNoErrors();

        $channel = NotificationChannel::query()->firstOrFail();

        $this->assertSame('super-secret', $channel->config['secret']);
        $this->assertArrayNotHasKey('config', $channel->toArray());

        $raw = DB::table('notification_channels')->where('id', $channel->id)->value('config');
        $this->assertStringNotContainsString('super-secret', (string) $raw);
    }
}
