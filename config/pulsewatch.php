<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Queues
    |--------------------------------------------------------------------------
    |
    | Monitoring checks and notifications run on dedicated queues so a slow
    | target can never starve user-facing jobs. Queue names are configurable
    | per environment.
    |
    */

    'queues' => [
        'monitoring' => env('PULSEWATCH_MONITORING_QUEUE', 'monitoring'),
        'notifications' => env('PULSEWATCH_NOTIFICATIONS_QUEUE', 'notifications'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Data retention
    |--------------------------------------------------------------------------
    |
    | How many days of raw monitoring results are kept. Aggregates should be
    | rolled up before pruning so analytics remain available.
    |
    */

    'retention' => [
        'monitor_results_days' => (int) env('PULSEWATCH_RETENTION_DAYS', 90),
        'notification_logs_days' => (int) env('PULSEWATCH_NOTIFICATION_LOG_DAYS', 180),
        'audit_logs_days' => (int) env('PULSEWATCH_AUDIT_LOG_DAYS', 365),
    ],

    /*
    |--------------------------------------------------------------------------
    | SSL monitoring
    |--------------------------------------------------------------------------
    */

    'ssl' => [
        'warning_days' => (int) env('PULSEWATCH_SSL_WARNING_DAYS', 14),
    ],

    /*
    |--------------------------------------------------------------------------
    | Registration
    |--------------------------------------------------------------------------
    |
    | Email verification is optional for now. When disabled, new accounts are
    | activated immediately and receive a free workspace on registration.
    |
    */

    'auth' => [
        'require_email_verification' => (bool) env('PULSEWATCH_REQUIRE_EMAIL_VERIFICATION', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Monitoring engine defaults
    |--------------------------------------------------------------------------
    |
    | Hard safety ceilings apply on top of each plan's limits. Per-monitor
    | values are validated against the active plan at write time.
    |
    */

    'monitoring' => [
        'default_timeout_seconds' => 30,
        'max_timeout_seconds' => 60,
        'max_redirects' => 3,
        'max_response_bytes' => 1024 * 1024,
        'default_failure_threshold' => 3,
        'default_recovery_threshold' => 2,
        'job_tries' => 3,
        'job_timeout_seconds' => 90,
    ],

    /*
    |--------------------------------------------------------------------------
    | Subscription plans
    |--------------------------------------------------------------------------
    |
    | These values are the single source of truth for plan limits. They are
    | seeded into the plans table and referenced by subscription enforcement;
    | never duplicate them inside controllers or frontend code.
    |
    */

    'plans' => [
        'free' => [
            'name' => 'Free',
            'max_monitors' => 5,
            'min_interval_minutes' => 5,
            'price_cents' => 0,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | SSRF protection
    |--------------------------------------------------------------------------
    |
    | The safe HTTP client refuses private, loopback, link-local and metadata
    | addresses. Keep this strict in every environment that can reach internal
    | infrastructure.
    |
    */

    'ssrf' => [
        'enabled' => env('PULSEWATCH_SSRF_ENABLED', true),
        'blocked_hosts' => [
            'localhost',
            'localhost.localdomain',
            'metadata.google.internal',
            'metadata.goog',
        ],
        'blocked_cidrs' => [
            '0.0.0.0/8',
            '10.0.0.0/8',
            '100.64.0.0/10',
            '127.0.0.0/8',
            '169.254.0.0/16',
            '172.16.0.0/12',
            '192.0.0.0/24',
            '192.0.2.0/24',
            '192.168.0.0/16',
            '198.18.0.0/15',
            '198.51.100.0/24',
            '203.0.113.0/24',
            '224.0.0.0/4',
            '240.0.0.0/4',
            '255.255.255.255/32',
            '::1/128',
            'fc00::/7',
            'fe80::/10',
            'ff00::/8',
        ],
        'blocked_ports' => [22, 23, 25, 110, 143, 3306, 5432, 6379, 11211, 27017],
        'agent_blocked_cidrs' => [
            '0.0.0.0/8',
            '169.254.0.0/16',
            '100.100.100.200/32',
            '224.0.0.0/4',
            '240.0.0.0/4',
            '255.255.255.255/32',
            '::/128',
            'fd00:ec2::254/128',
            'ff00::/8',
        ],
    ],

];
