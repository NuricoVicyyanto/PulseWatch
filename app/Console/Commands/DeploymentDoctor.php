<?php

namespace App\Console\Commands;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class DeploymentDoctor extends Command
{
    protected $signature = 'pulsewatch:doctor';

    protected $description = 'Check production configuration, services and required data.';

    public function handle(): int
    {
        $checks = [];
        $failed = false;

        $add = function (string $name, string $status, string $detail) use (&$checks, &$failed): void {
            if ($status === 'FAIL') {
                $failed = true;
            }

            $checks[] = [$name, $status, $detail];
        };

        $add('APP_KEY', filled(config('app.key')) ? 'PASS' : 'FAIL', filled(config('app.key')) ? 'Encryption key configured.' : 'Generate an application key.');
        $add('APP_ENV', app()->isProduction() ? 'PASS' : 'WARN', 'Current: '.app()->environment());
        $add('APP_DEBUG', config('app.debug') ? 'FAIL' : 'PASS', config('app.debug') ? 'Debug is enabled.' : 'Debug is disabled.');
        $add('APP_URL', str_starts_with((string) config('app.url'), 'https://') ? 'PASS' : 'WARN', 'Current: '.config('app.url'));
        $add('Force HTTPS', config('app.force_https') ? 'PASS' : 'WARN', config('app.force_https') ? 'Enabled.' : 'Set APP_FORCE_HTTPS=true behind a proxy.');
        $add('Trusted proxies', filled(env('TRUSTED_PROXIES')) ? 'PASS' : 'WARN', filled(env('TRUSTED_PROXIES')) ? 'Configured.' : 'Set TRUSTED_PROXIES behind a proxy.');
        $add('Email verification', config('pulsewatch.auth.require_email_verification') ? 'PASS' : 'WARN', config('pulsewatch.auth.require_email_verification') ? 'Enabled.' : 'Enable it for public registration.');

        try {
            DB::select('select 1');
            $add('PostgreSQL', 'PASS', 'Connection works.');
        } catch (Throwable $exception) {
            $add('PostgreSQL', 'FAIL', 'Connection failed: '.$exception->getMessage());
        }

        try {
            $key = 'pulsewatch:doctor:'.bin2hex(random_bytes(4));
            Cache::put($key, 'ok', 5);
            $ok = Cache::get($key) === 'ok';
            Cache::forget($key);
            $add('Redis cache', $ok ? 'PASS' : 'FAIL', $ok ? 'Cache round-trip works.' : 'Unexpected cache value.');
        } catch (Throwable $exception) {
            $add('Redis cache', 'FAIL', 'Connection failed: '.$exception->getMessage());
        }

        $queueIsRedis = config('queue.default') === 'redis';
        $sessionIsRedis = config('session.driver') === 'redis';
        $hasPlan = Plan::query()->whereKey('free')->exists();
        $hasAdmin = User::query()->where('is_admin', true)->exists();
        $storageWritable = is_writable(storage_path('framework'));

        $add('Queue', $queueIsRedis ? 'PASS' : 'WARN', 'Connection: '.config('queue.default'));
        $add('Session', $sessionIsRedis ? 'PASS' : 'WARN', 'Driver: '.config('session.driver'));
        $add('Plans', $hasPlan ? 'PASS' : 'FAIL', $hasPlan ? 'Free plan exists.' : 'Run the PlanSeeder.');
        $add('Administrator', $hasAdmin ? 'PASS' : 'WARN', $hasAdmin ? 'Administrator exists.' : 'Promote one with users:promote.');
        $add('Storage', $storageWritable ? 'PASS' : 'FAIL', $storageWritable ? 'storage/framework is writable.' : 'storage/framework is not writable.');

        $this->table(['Check', 'Status', 'Detail'], $checks);

        if ($failed) {
            $this->newLine();
            $this->error('Deployment checks failed. Fix FAIL items before going live.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('No blocking issues. Review WARN items and run queue workers plus the scheduler.');

        return self::SUCCESS;
    }
}
