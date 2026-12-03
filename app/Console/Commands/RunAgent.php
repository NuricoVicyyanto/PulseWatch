<?php

namespace App\Console\Commands;

use App\Services\Monitoring\CheckRequest;
use App\Services\Monitoring\SafeHttpClient;
use App\Services\Monitoring\SslInspector;
use App\Services\Monitoring\UrlValidator;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

class RunAgent extends Command
{
    protected $signature = 'agent:run
                            {--server= : PulseWatch base URL}
                            {--token= : Agent token}
                            {--interval=10 : Seconds between polls}
                            {--once : Claim and process one batch, then exit}';

    protected $description = 'Poll PulseWatch for private-network checks and submit results.';

    public function handle(): int
    {
        $server = rtrim((string) ($this->option('server') ?: config('app.url')), '/');
        $token = (string) ($this->option('token') ?: env('PULSEWATCH_AGENT_TOKEN', ''));

        if ($token === '') {
            $this->error('An agent token is required. Use --token or PULSEWATCH_AGENT_TOKEN.');

            return self::FAILURE;
        }

        $client = $this->client($server, $token);
        $checker = new SafeHttpClient(UrlValidator::forAgent(), new SslInspector);
        $interval = max(2, (int) $this->option('interval'));

        do {
            try {
                $client->post('/api/agent/heartbeat')->throw();

                $response = $client->get('/api/agent/jobs')->throw();
                $jobs = $response->json('jobs', []);

                foreach ($jobs as $job) {
                    $this->line("Checking {$job['name']}");

                    $outcome = $checker->checkRequest(new CheckRequest(
                        url: $job['url'],
                        method: $job['method'],
                        headers: $job['headers'] ?? [],
                        body: $job['body'] ?? null,
                        expectedStatus: (int) $job['expected_status'],
                        expectedContent: $job['expected_content'] ?? null,
                        timeoutSeconds: (int) $job['timeout_seconds'],
                    ));

                    $client->post("/api/agent/jobs/{$job['id']}/result", [
                        'successful' => $outcome->successful,
                        'status_code' => $outcome->statusCode,
                        'response_time_ms' => $outcome->responseTimeMs,
                        'error_type' => $outcome->errorType,
                        'error_message' => $outcome->errorMessage,
                        'ssl' => $outcome->ssl,
                    ])->throw();
                }
            } catch (Throwable $exception) {
                $this->error('Agent error: '.$exception->getMessage());
            }

            if ($this->option('once')) {
                break;
            }

            sleep($interval);
        } while (true);

        return self::SUCCESS;
    }

    private function client(string $server, string $token): PendingRequest
    {
        return Http::baseUrl($server)
            ->withToken($token)
            ->acceptJson()
            ->timeout(20);
    }
}
