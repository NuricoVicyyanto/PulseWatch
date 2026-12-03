<?php

namespace App\Services\Monitoring;

use Throwable;

class SslInspector
{
    /**
     * Inspect the TLS certificate of a validated HTTPS destination.
     *
     * @return array{expires_at: string, issuer: string}|null
     */
    public function inspect(ValidatedUrl $url, int $timeoutSeconds = 10): ?array
    {
        if (! $url->isHttps() || $url->ips === []) {
            return null;
        }

        $context = stream_context_create([
            'ssl' => [
                'peer_name' => $url->host,
                'SNI_enabled' => true,
                'verify_peer' => true,
                'verify_peer_name' => true,
                'capture_peer_cert' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client(
            'ssl://'.(str_contains($url->ips[0], ':') ? '['.$url->ips[0].']' : $url->ips[0]).':'.$url->port,
            $errno,
            $errstr,
            $timeoutSeconds,
            STREAM_CLIENT_CONNECT,
            $context,
        );

        if ($socket === false) {
            return null;
        }

        try {
            $options = stream_context_get_options($socket);
            $certificate = $options['ssl']['peer_certificate'] ?? null;

            if (! $certificate) {
                return null;
            }

            $parsed = openssl_x509_parse($certificate);

            if (! is_array($parsed) || empty($parsed['validTo_time_t'])) {
                return null;
            }

            $issuer = $parsed['issuer']['O']
                ?? $parsed['issuer']['CN']
                ?? implode(', ', $parsed['issuer'] ?? []);

            return [
                'expires_at' => date(DATE_ATOM, (int) $parsed['validTo_time_t']),
                'issuer' => is_array($issuer) ? implode(', ', $issuer) : (string) $issuer,
            ];
        } catch (Throwable) {
            return null;
        } finally {
            fclose($socket);
        }
    }
}
