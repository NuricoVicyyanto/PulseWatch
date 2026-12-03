<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Str;

class UrlValidator
{
    public function __construct(private readonly array $config) {}

    public static function make(): self
    {
        return new self(config('pulsewatch.ssrf'));
    }

    /**
     * Validator used by agents inside a private network. Private and loopback
     * ranges are allowed; cloud metadata and reserved ranges stay blocked.
     */
    public static function forAgent(): self
    {
        $config = config('pulsewatch.ssrf');
        $config['blocked_cidrs'] = $config['agent_blocked_cidrs'] ?? $config['blocked_cidrs'];

        return new self($config);
    }

    /**
     * @throws UnsafeUrlException
     */
    public function validate(string $url): ValidatedUrl
    {
        $parts = parse_url(trim($url));

        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new UnsafeUrlException('The URL is malformed.');
        }

        $scheme = strtolower($parts['scheme']);

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new UnsafeUrlException('Only HTTP and HTTPS URLs can be monitored.');
        }

        if (! empty($parts['user']) || ! empty($parts['pass'])) {
            throw new UnsafeUrlException('URLs with embedded credentials are not allowed.');
        }

        $host = strtolower(rtrim(trim($parts['host'], '[]'), '.'));

        if ($host === '') {
            throw new UnsafeUrlException('The URL host is missing.');
        }

        if ($this->isBlockedHost($host)) {
            throw new UnsafeUrlException('The URL points to a blocked host.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $ips = $this->resolve($host);

            if ($ips === []) {
                throw new UnsafeUrlException('The URL host could not be resolved.');
            }
        }

        if (($this->config['enabled'] ?? true) === true) {
            foreach ($ips as $ip) {
                if ($this->isBlockedIp($ip)) {
                    throw new UnsafeUrlException('The URL resolves to a private or reserved address.');
                }
            }
        }

        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));

        if ($port < 1 || $port > 65535) {
            throw new UnsafeUrlException('The URL port is invalid.');
        }

        if (in_array($port, $this->config['blocked_ports'] ?? [], true)) {
            throw new UnsafeUrlException('The URL uses a blocked port.');
        }

        return new ValidatedUrl(
            url: $this->normalize($parts, $host),
            scheme: $scheme,
            host: $host,
            port: $port,
            ips: $ips,
        );
    }

    public function isBlockedIp(string $ip): bool
    {
        $packed = @inet_pton($ip);

        if ($packed === false) {
            return true;
        }

        // IPv4-mapped IPv6 (::ffff:127.0.0.1) must be checked as IPv4.
        if (strlen($packed) === 16 && str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            $ip = inet_ntop(substr($packed, 12));
            $packed = inet_pton($ip);
        }

        $isIpv4 = strlen($packed) === 4;

        foreach ($this->config['blocked_cidrs'] ?? [] as $cidr) {
            [$network, $bits] = array_pad(explode('/', $cidr, 2), 2, null);
            $networkPacked = @inet_pton($network);

            if ($networkPacked === false || strlen($networkPacked) !== strlen($packed)) {
                continue;
            }

            if ($this->inCidr($packed, $networkPacked, (int) $bits)) {
                return true;
            }
        }

        // IPv6 unique-local and link-local ranges when configured as v4 only.
        if (! $isIpv4) {
            $first = ord($packed[0]);

            if (($first & 0xFE) === 0xFC || ($first === 0xFE && (ord($packed[1]) & 0xC0) === 0x80)) {
                return true;
            }
        }

        return false;
    }

    private function inCidr(string $ip, string $network, int $bits): bool
    {
        if ($bits < 0 || $bits > strlen($ip) * 8) {
            return false;
        }

        $bytes = intdiv($bits, 8);
        $remainder = $bits % 8;

        if ($bytes > 0 && substr($ip, 0, $bytes) !== substr($network, 0, $bytes)) {
            return false;
        }

        if ($remainder === 0) {
            return true;
        }

        $mask = 0xFF << (8 - $remainder) & 0xFF;

        return (ord($ip[$bytes]) & $mask) === (ord($network[$bytes]) & $mask);
    }

    private function isBlockedHost(string $host): bool
    {
        foreach ($this->config['blocked_hosts'] ?? [] as $blocked) {
            $blocked = strtolower($blocked);

            if ($host === $blocked || str_ends_with($host, '.'.$blocked)) {
                return true;
            }
        }

        // Single-label hosts are almost always internal.
        return ! str_contains($host, '.') && filter_var($host, FILTER_VALIDATE_IP) === false;
    }

    /**
     * @return array<int, string>
     */
    private function resolve(string $host): array
    {
        $ips = [];

        $ipv4 = @gethostbynamel($host);

        if (is_array($ipv4)) {
            $ips = array_merge($ips, $ipv4);
        }

        $records = @dns_get_record($host, DNS_AAAA);

        if (is_array($records)) {
            foreach ($records as $record) {
                if (! empty($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        return array_values(array_unique(array_filter($ips, fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP) !== false)));
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private function normalize(array $parts, string $host): string
    {
        $scheme = strtolower($parts['scheme']);
        $urlHost = str_contains($host, ':') ? '['.$host.']' : $host;
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#'.$parts['fragment'] : '';

        if ($path === '') {
            $path = '/';
        }

        return Str::lower($scheme).'://'.$urlHost.$port.$path.$query.$fragment;
    }
}
