<?php

namespace App\Services\Monitoring;

use App\Models\Monitor;

final class CheckRequest
{
    /**
     * @param  array<string, mixed>  $headers
     */
    public function __construct(
        public readonly string $url,
        public readonly string $method = 'GET',
        public readonly array $headers = [],
        public readonly ?string $body = null,
        public readonly int $expectedStatus = 200,
        public readonly ?string $expectedContent = null,
        public readonly int $timeoutSeconds = 30,
    ) {}

    public static function fromMonitor(Monitor $monitor): self
    {
        return new self(
            url: $monitor->url,
            method: $monitor->method,
            headers: $monitor->headers ?? [],
            body: $monitor->body,
            expectedStatus: $monitor->expected_status,
            expectedContent: $monitor->expected_content,
            timeoutSeconds: $monitor->timeout_seconds,
        );
    }
}
