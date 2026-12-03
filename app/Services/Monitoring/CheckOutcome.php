<?php

namespace App\Services\Monitoring;

use DateTimeImmutable;

final class CheckOutcome
{
    /**
     * @param  array{expires_at: string, issuer: string}|null  $ssl
     */
    public function __construct(
        public readonly bool $successful,
        public readonly ?int $statusCode,
        public readonly ?int $responseTimeMs,
        public readonly ?string $errorType = null,
        public readonly ?string $errorMessage = null,
        public readonly ?array $ssl = null,
    ) {}

    public function sslExpiresAt(): ?DateTimeImmutable
    {
        return isset($this->ssl['expires_at']) ? new DateTimeImmutable($this->ssl['expires_at']) : null;
    }

    public function sslIssuer(): ?string
    {
        return $this->ssl['issuer'] ?? null;
    }
}
