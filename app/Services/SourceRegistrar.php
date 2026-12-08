<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Source;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class SourceRegistrar
{
    /**
     * Register links, notes, and uploaded files as Source records for a business.
     *
     * @param  array<int, string|null>  $links
     * @param  array<int, UploadedFile>  $files
     * @return array<int, Source>
     */
    public function register(
        Business $business,
        ?string $notes = null,
        ?string $googleListingUrl = null,
        array $links = [],
        array $files = [],
    ): array {
        $created = [];

        if (filled($notes)) {
            $created[] = $business->sources()->create([
                'type' => Source::TYPE_USER_INPUT,
                'fetch_status' => Source::STATUS_OK,
                'raw_text' => trim($notes),
                'meta' => ['label' => 'Owner notes'],
                'fetched_at' => now(),
            ]);
        }

        if (filled($googleListingUrl)) {
            $created[] = $business->sources()->create([
                'type' => Source::TYPE_GOOGLE_LISTING,
                'url' => trim($googleListingUrl),
                'fetch_status' => Source::STATUS_PENDING,
                'meta' => ['label' => 'Google Business listing'],
            ]);
        }

        foreach ($links as $link) {
            $trimmed = trim((string) $link);
            if ($trimmed === '') {
                continue;
            }

            $created[] = $business->sources()->create([
                'type' => $this->classifyUrl($trimmed),
                'url' => $trimmed,
                'fetch_status' => Source::STATUS_PENDING,
                'meta' => ['host' => parse_url($trimmed, PHP_URL_HOST)],
            ]);
        }

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
            $filename = Str::random(32).'.'.$extension;
            $storedPath = $file->storeAs("businesses/{$business->id}/uploads", $filename, 'public');

            $created[] = $business->sources()->create([
                'type' => Source::TYPE_FILE,
                'path' => $storedPath,
                'fetch_status' => Source::STATUS_PENDING,
                'meta' => [
                    'original_name' => Str::limit($file->getClientOriginalName(), 120, ''),
                    'mime_type' => $file->getMimeType(),
                    'extension' => $extension,
                    'size' => $file->getSize(),
                ],
            ]);
        }

        return $created;
    }

    public function classifyUrl(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        $socialHosts = [
            'instagram.com',
            'facebook.com',
            'fb.com',
            'm.facebook.com',
            'youtube.com',
            'm.youtube.com',
            'youtu.be',
            'linkedin.com',
            'twitter.com',
            'x.com',
            'tiktok.com',
            'yelp.com',
        ];

        if (in_array($host, $socialHosts, true)) {
            return Source::TYPE_SOCIAL_LINK;
        }

        $googleHosts = ['g.page', 'maps.app.goo.gl', 'business.google.com'];
        if (in_array($host, $googleHosts, true) || ($host === 'google.com' && str_contains($url, '/maps'))) {
            return Source::TYPE_GOOGLE_LISTING;
        }

        return Source::TYPE_WEB_LINK;
    }
}
