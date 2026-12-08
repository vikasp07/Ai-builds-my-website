<?php

namespace App\Services\Ingestion;

use App\Models\Source;
use Illuminate\Support\Facades\Http;
use Throwable;

class LinkFetcher
{
    public function __construct(
        private readonly SsrfGuard $ssrfGuard,
    ) {}

    /**
     * Fetch a public URL safely and return normalized status, text, and metadata.
     *
     * @return array{fetch_status: string, raw_text: string|null, meta: array<string, mixed>}
     */
    public function fetch(string $url, string $sourceType): array
    {
        try {
            $this->ssrfGuard->assertSafeUrl($url);
        } catch (Throwable $e) {
            return [
                'fetch_status' => Source::STATUS_FAILED,
                'raw_text' => null,
                'meta' => ['error' => $e->getMessage(), 'blocked_by_ssrf_guard' => true],
            ];
        }

        try {
            $timeout = (int) config('ai.ingestion.http_timeout', 15);
            $maxBytes = (int) config('ai.ingestion.max_http_bytes', 2097152);
            $userAgent = (string) config('ai.ingestion.user_agent', 'AIBuildsMyWebsiteBot/1.0');

            $response = Http::timeout($timeout)
                ->withHeaders(['User-Agent' => $userAgent, 'Accept' => 'text/html,application/xhtml+xml,text/plain'])
                ->withOptions(['allow_redirects' => false])
                ->get($url);

            $status = $response->status();

            if (in_array($status, [401, 403, 429, 999], true)) {
                return [
                    'fetch_status' => $sourceType === Source::TYPE_GOOGLE_LISTING ? Source::STATUS_PARTIAL : Source::STATUS_BLOCKED,
                    'raw_text' => null,
                    'meta' => ['http_status' => $status, 'reason' => 'Access blocked or rate-limited by remote site.'],
                ];
            }

            if ($status >= 300 && $status < 400) {
                $location = (string) $response->header('Location');
                if ($this->looksLikeLoginWall($location)) {
                    return [
                        'fetch_status' => Source::STATUS_BLOCKED,
                        'raw_text' => null,
                        'meta' => ['http_status' => $status, 'reason' => 'Redirected to login page.'],
                    ];
                }

                return [
                    'fetch_status' => Source::STATUS_PARTIAL,
                    'raw_text' => null,
                    'meta' => ['http_status' => $status, 'redirect_to' => $location],
                ];
            }

            if (! $response->successful()) {
                return [
                    'fetch_status' => Source::STATUS_FAILED,
                    'raw_text' => null,
                    'meta' => ['http_status' => $status, 'reason' => "HTTP error {$status}"],
                ];
            }

            $body = substr($response->body(), 0, $maxBytes);
            $extracted = $this->extractHtmlMetadataAndText($body);

            if ($this->looksLikeLoginWall($extracted['text'], $url) || ($sourceType === Source::TYPE_SOCIAL_LINK && $this->isThinSocialPage($extracted['text'], $url))) {
                return [
                    'fetch_status' => Source::STATUS_BLOCKED,
                    'raw_text' => $extracted['text'] !== '' ? $extracted['text'] : null,
                    'meta' => array_merge($extracted['meta'], ['reason' => 'Social page is login-walled or returned insufficient public text.']),
                ];
            }

            if ($sourceType === Source::TYPE_GOOGLE_LISTING && mb_strlen(trim($extracted['text'])) < 80) {
                return [
                    'fetch_status' => Source::STATUS_PARTIAL,
                    'raw_text' => $extracted['text'] !== '' ? $extracted['text'] : null,
                    'meta' => array_merge($extracted['meta'], ['reason' => 'Google Business listing is only partially readable via HTTP.']),
                ];
            }

            return [
                'fetch_status' => Source::STATUS_OK,
                'raw_text' => $extracted['text'],
                'meta' => $extracted['meta'],
            ];
        } catch (Throwable $e) {
            return [
                'fetch_status' => Source::STATUS_FAILED,
                'raw_text' => null,
                'meta' => ['error' => $e->getMessage()],
            ];
        }
    }

    /**
     * @return array{text: string, meta: array<string, mixed>}
     */
    private function extractHtmlMetadataAndText(string $html): array
    {
        $title = '';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $title = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5);
        }

        $ogTitle = $this->extractMetaContent($html, 'property', 'og:title');
        $ogDesc = $this->extractMetaContent($html, 'property', 'og:description');
        $metaDesc = $this->extractMetaContent($html, 'name', 'description');

        $cleanHtml = preg_replace('/<(script|style|noscript)[^>]*>.*?<\/\1>/is', ' ', $html) ?? $html;
        $bodyText = html_entity_decode(strip_tags($cleanHtml), ENT_QUOTES | ENT_HTML5);
        $bodyText = preg_replace('/\s+/', ' ', trim($bodyText)) ?? '';
        $bodyText = mb_substr($bodyText, 0, 15000);

        $parts = array_filter([
            $ogTitle !== '' ? "Title: {$ogTitle}" : ($title !== '' ? "Title: {$title}" : null),
            $ogDesc !== '' ? "Description: {$ogDesc}" : ($metaDesc !== '' ? "Description: {$metaDesc}" : null),
            $bodyText !== '' ? $bodyText : null,
        ]);

        return [
            'text' => implode("\n", $parts),
            'meta' => array_filter([
                'title' => $title ?: null,
                'og_title' => $ogTitle ?: null,
                'og_description' => $ogDesc ?: null,
            ]),
        ];
    }

    private function extractMetaContent(string $html, string $attr, string $name): string
    {
        $pattern = '/<meta[^>]+'.preg_quote($attr, '/').'=["\']'.preg_quote($name, '/').'["\'][^>]+content=["\']([^"\']*)["\']/i';
        if (preg_match($pattern, $html, $m)) {
            return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5);
        }

        return '';
    }

    private function looksLikeLoginWall(string $text, string $url = ''): bool
    {
        $lower = strtolower($text);
        foreach (['log in to instagram', 'login', 'accounts/login', 'you must log in to continue', 'sign in to continue', 'see instagram photos and videos'] as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (str_contains($host, 'instagram.com') && str_contains($lower, 'followers') && str_contains($lower, 'posts')) {
            // Instagram public shell only exposes follower/post counts without the actual bio/details.
            return true;
        }

        return false;
    }

    private function isThinSocialPage(string $text, string $url): bool
    {
        $trimmed = trim($text);
        if (mb_strlen($trimmed) < 60) {
            return true;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (str_contains($host, 'instagram.com') || str_contains($host, 'facebook.com')) {
            return mb_strlen($trimmed) < 120;
        }

        return false;
    }
}
