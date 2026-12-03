<?php

namespace Tests\Unit;

use App\Services\Monitoring\UnsafeUrlException;
use App\Services\Monitoring\UrlValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SsrfProtectionTest extends TestCase
{
    private UrlValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = UrlValidator::make();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unsafeUrls(): array
    {
        return [
            'loopback ipv4' => ['http://127.0.0.1/'],
            'loopback name' => ['http://localhost/'],
            'private 10/8' => ['http://10.1.2.3/'],
            'private 192.168' => ['http://192.168.1.20/'],
            'private 172.16' => ['http://172.16.0.9/'],
            'link local metadata' => ['http://169.254.169.254/latest/meta-data/'],
            'ipv6 loopback' => ['http://[::1]/'],
            'ipv4 mapped ipv6' => ['http://[::ffff:127.0.0.1]/'],
            'unique local ipv6' => ['http://[fd00::1]/'],
            'non http scheme' => ['ftp://example.com/file'],
            'embedded credentials' => ['https://user:pass@example.com/'],
            'blocked redis port' => ['http://93.184.216.34:6379/'],
        ];
    }

    #[DataProvider('unsafeUrls')]
    public function test_unsafe_urls_are_rejected(string $url): void
    {
        $this->expectException(UnsafeUrlException::class);

        $this->validator->validate($url);
    }

    public function test_public_ips_are_allowed_without_dns(): void
    {
        $validated = $this->validator->validate('https://93.184.216.34/health?full=1');

        $this->assertSame('https', $validated->scheme);
        $this->assertSame(443, $validated->port);
        $this->assertSame(['93.184.216.34'], $validated->ips);
        $this->assertStringContainsString('93.184.216.34', $validated->url);
    }

    public function test_ipv4_mapped_private_address_is_detected(): void
    {
        $this->assertTrue($this->validator->isBlockedIp('::ffff:10.0.0.1'));
        $this->assertFalse($this->validator->isBlockedIp('93.184.216.34'));
    }

    public function test_public_ipv6_literals_are_allowed(): void
    {
        $validated = $this->validator->validate('https://[2606:4700:4700::1111]/dns-query');

        $this->assertSame('2606:4700:4700::1111', $validated->host);
        $this->assertSame(443, $validated->port);
        $this->assertStringContainsString('[2606:4700:4700::1111]', $validated->url);
    }
}
