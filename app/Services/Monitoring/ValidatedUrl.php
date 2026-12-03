<?php

namespace App\Services\Monitoring;

final class ValidatedUrl
{
    /**
     * @param  array<int, string>  $ips
     */
    public function __construct(
        public readonly string $url,
        public readonly string $scheme,
        public readonly string $host,
        public readonly int $port,
        public readonly array $ips,
    ) {}

    public function isHttps(): bool
    {
        return $this->scheme === 'https';
    }

    /**
     * The host:port pair used for curl's DNS pinning.
     */
    public function curlResolveTarget(): string
    {
        $ip = str_contains($this->ips[0], ':') ? '['.$this->ips[0].']' : $this->ips[0];

        return $this->host.':'.$this->port.':'.$ip;
    }
}
