<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Services\Monitoring\SafeHttpClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class SafeHttpClientTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_successful_response_and_expected_content(): void
    {
        Http::fake([
            '*' => Http::response('service is healthy', 200, ['Content-Type' => 'text/plain']),
        ]);

        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'url' => 'http://93.184.216.34/health',
            'expected_status' => 200,
            'expected_content' => 'healthy',
        ]);

        $outcome = app(SafeHttpClient::class)->check($monitor);

        $this->assertTrue($outcome->successful);
        $this->assertSame(200, $outcome->statusCode);
        $this->assertNotNull($outcome->responseTimeMs);
        $this->assertNull($outcome->errorType);
    }

    public function test_unexpected_status_is_a_failure(): void
    {
        Http::fake(['*' => Http::response('nope', 503)]);

        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'url' => 'http://93.184.216.34/',
        ]);

        $outcome = app(SafeHttpClient::class)->check($monitor);

        $this->assertFalse($outcome->successful);
        $this->assertSame('unexpected_status', $outcome->errorType);
        $this->assertSame(503, $outcome->statusCode);
    }

    public function test_redirects_to_private_addresses_are_blocked(): void
    {
        Http::fake([
            '*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/secret']),
        ]);

        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'url' => 'http://93.184.216.34/',
        ]);

        $outcome = app(SafeHttpClient::class)->check($monitor);

        $this->assertFalse($outcome->successful);
        $this->assertSame('blocked_url', $outcome->errorType);
        $this->assertStringNotContainsString('127.0.0.1', (string) $outcome->errorMessage);
    }

    public function test_redirect_loop_is_capped(): void
    {
        Http::fake([
            '*' => Http::response('', 302, ['Location' => 'https://93.184.216.34/loop']),
        ]);

        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'url' => 'https://93.184.216.34/',
        ]);

        $outcome = app(SafeHttpClient::class)->check($monitor);

        $this->assertFalse($outcome->successful);
        $this->assertSame('too_many_redirects', $outcome->errorType);
    }
}
