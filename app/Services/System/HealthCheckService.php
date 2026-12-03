<?php

namespace App\Services\System;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthCheckService
{
    /**
     * Run the application's infrastructure health checks.
     *
     * @return array{
     *     status: string,
     *     checks: array<string, array{status: string, message: string, latency_ms: int|null}>
     * }
     */
    public function run(): array
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
        ];

        $healthy = collect($checks)->every(
            fn (array $check): bool => $check['status'] === 'ok',
        );

        return [
            'status' => $healthy ? 'ok' : 'degraded',
            'checks' => $checks,
        ];
    }

    /**
     * @return array{status: string, message: string, latency_ms: int|null}
     */
    private function checkDatabase(): array
    {
        $startedAt = hrtime(true);

        try {
            DB::select('select 1');

            return [
                'status' => 'ok',
                'message' => 'PostgreSQL connection is available.',
                'latency_ms' => $this->elapsedMilliseconds($startedAt),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'status' => 'failed',
                'message' => 'PostgreSQL connection failed.',
                'latency_ms' => $this->elapsedMilliseconds($startedAt),
            ];
        }
    }

    /**
     * @return array{status: string, message: string, latency_ms: int|null}
     */
    private function checkCache(): array
    {
        $startedAt = hrtime(true);

        try {
            $key = 'pulsewatch:health:'.bin2hex(random_bytes(6));

            Cache::put($key, 'ok', 10);

            $value = Cache::get($key);
            Cache::forget($key);

            if ($value !== 'ok') {
                throw new \RuntimeException('Cache round-trip returned an unexpected value.');
            }

            return [
                'status' => 'ok',
                'message' => 'Redis cache is available.',
                'latency_ms' => $this->elapsedMilliseconds($startedAt),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'status' => 'failed',
                'message' => 'Redis cache is unavailable.',
                'latency_ms' => $this->elapsedMilliseconds($startedAt),
            ];
        }
    }

    private function elapsedMilliseconds(int $startedAt): int
    {
        return (int) round((hrtime(true) - $startedAt) / 1_000_000);
    }
}
