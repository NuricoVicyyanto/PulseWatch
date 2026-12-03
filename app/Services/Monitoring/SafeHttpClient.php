<?php

namespace App\Services\Monitoring;

use App\Models\Monitor;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class SafeHttpClient implements MonitoringClient
{
    private const MAX_BODY_BYTES = 1_048_576;

    private const MAX_REDIRECTS = 3;

    private const FORBIDDEN_HEADERS = ['host', 'content-length', 'connection', 'transfer-encoding', 'expect'];

    public function __construct(
        private readonly UrlValidator $validator,
        private readonly SslInspector $sslInspector,
    ) {}

    public function check(Monitor $monitor): CheckOutcome
    {
        return $this->checkRequest(CheckRequest::fromMonitor($monitor));
    }

    public function checkRequest(CheckRequest $request): CheckOutcome
    {
        $startedAt = hrtime(true);
        $currentUrl = $request->url;
        $method = strtoupper($request->method);
        $body = $request->body;
        $headers = $this->sanitizeHeaders($request->headers);
        $originalHost = parse_url($currentUrl, PHP_URL_HOST);
        $redirects = 0;
        $ssl = null;

        try {
            while (true) {
                $validated = $this->validator->validate($currentUrl);

                if ($originalHost !== null && ! $this->sameHost($originalHost, $validated->host)) {
                    $headers = $this->stripSensitiveHeaders($headers);
                }

                $response = $this->send($validated, $method, $headers, $body, $request->timeoutSeconds);

                if ($response->redirect() && $response->header('Location') !== '') {
                    if ($redirects >= self::MAX_REDIRECTS) {
                        return new CheckOutcome(false, $response->status(), $this->elapsed($startedAt), 'too_many_redirects', 'The target exceeded the maximum number of redirects.', $ssl);
                    }

                    $currentUrl = (string) UriResolver::resolve(new Uri($currentUrl), new Uri($response->header('Location')));
                    $redirects++;

                    if (in_array($response->status(), [301, 302, 303], true) && $method !== 'HEAD') {
                        $method = 'GET';
                        $body = null;
                    }

                    continue;
                }

                $responseBody = $this->readBody($response);

                if ($validated->isHttps()) {
                    $ssl = $this->sslInspector->inspect($validated);
                }

                $responseTime = $this->elapsed($startedAt);
                $statusMatches = $response->status() === $request->expectedStatus;

                if (! $statusMatches) {
                    return new CheckOutcome(
                        false,
                        $response->status(),
                        $responseTime,
                        'unexpected_status',
                        "Expected HTTP {$request->expectedStatus}, received {$response->status()}.",
                        $ssl,
                    );
                }

                if (filled($request->expectedContent) && ! $this->contains($responseBody, (string) $request->expectedContent)) {
                    return new CheckOutcome(
                        false,
                        $response->status(),
                        $responseTime,
                        'content_mismatch',
                        'The response body did not contain the expected content.',
                        $ssl,
                    );
                }

                return new CheckOutcome(true, $response->status(), $responseTime, ssl: $ssl);
            }
        } catch (UnsafeUrlException $exception) {
            return new CheckOutcome(false, null, $this->elapsed($startedAt), 'blocked_url', $exception->getMessage());
        } catch (ConnectException $exception) {
            $type = str_contains(strtolower($exception->getMessage()), 'timed out') ? 'timeout' : 'connection_error';

            return new CheckOutcome(false, null, $this->elapsed($startedAt), $type, $this->safeMessage($exception));
        } catch (Throwable $exception) {
            return new CheckOutcome(false, null, $this->elapsed($startedAt), 'request_failed', $this->safeMessage($exception));
        }
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function send(ValidatedUrl $url, string $method, array $headers, ?string $body, int $timeout): Response
    {
        $options = [
            'timeout' => max(1, $timeout),
            'connect_timeout' => min(10, max(1, $timeout)),
            'allow_redirects' => false,
            'http_errors' => false,
            'verify' => true,
            'stream' => true,
            'curl' => [
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_FOLLOWLOCATION => false,
            ],
        ];

        if (filter_var($url->host, FILTER_VALIDATE_IP) === false) {
            $options['curl'][CURLOPT_RESOLVE] = [$url->curlResolveTarget()];
        }

        $request = Http::withHeaders([
            'User-Agent' => 'PulseWatch/1.0 (+https://pulsewatch.app)',
            ...$headers,
        ])->withOptions($options);

        $payload = in_array($method, ['GET', 'HEAD'], true) ? null : $body;

        return $request->send($method, $url->url, [
            'body' => $payload,
        ]);
    }

    private function readBody(Response $response): string
    {
        try {
            $stream = $response->toPsrResponse()->getBody();
            $body = '';

            while (! $stream->eof() && strlen($body) < self::MAX_BODY_BYTES) {
                $chunk = $stream->read(min(8192, self::MAX_BODY_BYTES - strlen($body)));

                if ($chunk === '') {
                    break;
                }

                $body .= $chunk;
            }

            return $body;
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * @param  array<string, mixed>  $headers
     * @return array<string, string>
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sanitized = [];

        foreach ($headers as $name => $value) {
            if (! is_string($name) || ! is_scalar($value)) {
                continue;
            }

            $name = trim($name);
            $lower = strtolower($name);

            if ($name === '' || in_array($lower, self::FORBIDDEN_HEADERS, true)) {
                continue;
            }

            if (! preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/', $name)) {
                continue;
            }

            $stringValue = (string) $value;

            if (str_contains($stringValue, "\r") || str_contains($stringValue, "\n")) {
                continue;
            }

            $sanitized[$name] = $stringValue;
        }

        return $sanitized;
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<string, string>
     */
    private function stripSensitiveHeaders(array $headers): array
    {
        return array_filter(
            $headers,
            fn (string $name): bool => ! in_array(strtolower($name), ['authorization', 'cookie', 'proxy-authorization'], true),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function sameHost(string $a, string $b): bool
    {
        return strtolower(rtrim($a, '.')) === strtolower(rtrim($b, '.'));
    }

    private function contains(string $haystack, string $needle): bool
    {
        return $needle === '' || stripos($haystack, $needle) !== false;
    }

    private function elapsed(int $startedAt): int
    {
        return (int) round((hrtime(true) - $startedAt) / 1_000_000);
    }

    private function safeMessage(Throwable $exception): string
    {
        $message = preg_replace('/https?:\/\/[^\s]+/', '[target]', $exception->getMessage()) ?? 'Request failed.';

        return mb_substr($message, 0, 500);
    }
}
