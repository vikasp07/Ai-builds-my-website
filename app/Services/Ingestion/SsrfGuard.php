<?php

namespace App\Services\Ingestion;

use RuntimeException;

class SsrfGuard
{
    /**
     * Assert that a URL is safe to fetch (http/https only, non-private/reserved IP).
     *
     * @throws RuntimeException
     */
    public function assertSafeUrl(string $url): void
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new RuntimeException('Malformed URL.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('Only http and https URLs are allowed.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new RuntimeException('Local or internal hostnames are not allowed.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $this->assertPublicIp($host);

            return;
        }

        $ips = gethostbynamel($host);
        if ($ips === false || $ips === []) {
            throw new RuntimeException("Could not resolve host: {$host}");
        }

        foreach ($ips as $ip) {
            $this->assertPublicIp($ip);
        }
    }

    private function assertPublicIp(string $ip): void
    {
        $valid = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($valid === false) {
            throw new RuntimeException("Blocked private or reserved IP address: {$ip}");
        }
    }
}
