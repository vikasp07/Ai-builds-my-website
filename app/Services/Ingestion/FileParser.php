<?php

namespace App\Services\Ingestion;

use App\Contracts\AiClient;
use App\Models\Source;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Throwable;

class FileParser
{
    public function __construct(
        private readonly AiClient $aiClient,
    ) {}

    /**
     * Parse an uploaded file on the public disk into raw text + metadata.
     *
     * @return array{fetch_status: string, raw_text: string|null, meta: array<string, mixed>}
     */
    public function parse(Source $source): array
    {
        $path = (string) $source->path;
        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            return [
                'fetch_status' => Source::STATUS_FAILED,
                'raw_text' => null,
                'meta' => ['error' => 'Uploaded file not found on storage disk.'],
            ];
        }

        $extension = strtolower((string) ($source->meta['extension'] ?? pathinfo($path, PATHINFO_EXTENSION)));

        return match (true) {
            in_array($extension, ['txt', 'csv'], true) => $this->parsePlainText($path),
            $extension === 'pdf' => $this->parsePdf($path),
            in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) => $this->parseImage($path, $extension),
            default => [
                'fetch_status' => Source::STATUS_FAILED,
                'raw_text' => null,
                'meta' => ['error' => "Unsupported file extension: {$extension}"],
            ],
        };
    }

    /**
     * Batch-process multiple pending image sources in a single Gemini call to save tokens and RPM.
     *
     * @param  Collection<int, Source>  $imageSources
     */
    public function parseImageBatch(Collection $imageSources): void
    {
        if ($imageSources->isEmpty()) {
            return;
        }

        if ($imageSources->count() === 1) {
            $single = $imageSources->first();
            $result = $this->parse($single);
            $single->update([
                'fetch_status' => $result['fetch_status'],
                'raw_text' => $result['raw_text'],
                'meta' => array_merge($single->meta ?? [], $result['meta']),
                'fetched_at' => now(),
            ]);

            return;
        }

        foreach ($imageSources->chunk(6) as $chunk) {
            $attachments = [];
            $idList = [];

            foreach ($chunk as $source) {
                $path = (string) $source->path;
                if ($path === '' || ! Storage::disk('public')->exists($path)) {
                    $source->update([
                        'fetch_status' => Source::STATUS_FAILED,
                        'meta' => array_merge($source->meta ?? [], ['error' => 'Uploaded image not found on disk.']),
                        'fetched_at' => now(),
                    ]);
                    continue;
                }

                $ext = strtolower((string) ($source->meta['extension'] ?? pathinfo($path, PATHINFO_EXTENSION)));
                $attachments[] = $this->encodeImageForAi((string) Storage::disk('public')->get($path), $ext);
                $idList[] = $source->id;
            }

            if ($attachments === []) {
                continue;
            }

            try {
                $idsText = implode(', ', $idList);
                $response = $this->aiClient->generateJson(
                    systemPrompt: 'For each attached image in order (matching source_id: '.$idsText.'), return short alt_text and ONLY clearly visible text in visible_text (empty string if none). Never invent facts.',
                    userPrompt: 'Analyze these '.count($attachments).' images in exact order for source_id: ['.$idsText.'].',
                    responseSchema: [
                        'type' => 'OBJECT',
                        'properties' => [
                            'images' => [
                                'type' => 'ARRAY',
                                'items' => [
                                    'type' => 'OBJECT',
                                    'properties' => [
                                        'source_id' => ['type' => 'INTEGER'],
                                        'alt_text' => ['type' => 'STRING'],
                                        'visible_text' => ['type' => 'STRING'],
                                    ],
                                    'required' => ['source_id', 'alt_text', 'visible_text'],
                                ],
                            ],
                        ],
                        'required' => ['images'],
                    ],
                    attachments: $attachments,
                );

                $byId = collect($response['images'] ?? [])->keyBy('source_id');

                foreach ($chunk as $idx => $source) {
                    if ($source->fetch_status === Source::STATUS_FAILED) {
                        continue;
                    }

                    $item = $byId->get($source->id) ?? ($response['images'][$idx] ?? null);
                    $altText = trim((string) ($item['alt_text'] ?? ''));
                    $visibleText = trim((string) ($item['visible_text'] ?? ''));

                    $source->update([
                        'fetch_status' => Source::STATUS_OK,
                        'raw_text' => $visibleText !== '' ? $visibleText : null,
                        'meta' => array_merge($source->meta ?? [], [
                            'parser' => 'gemini_vision_batch',
                            'alt_text' => $altText !== '' ? $altText : ($source->meta['original_name'] ?? 'Business photo'),
                        ]),
                        'fetched_at' => now(),
                    ]);
                }
            } catch (Throwable $e) {
                foreach ($chunk as $source) {
                    $source->update([
                        'fetch_status' => Source::STATUS_FAILED,
                        'raw_text' => null,
                        'meta' => array_merge($source->meta ?? [], [
                            'parser' => 'gemini_vision_batch',
                            'error' => 'Image analysis failed: '.$e->getMessage(),
                        ]),
                        'fetched_at' => now(),
                    ]);
                }
            }
        }
    }

    private function parsePlainText(string $path): array
    {
        $content = Storage::disk('public')->get($path);
        $text = mb_substr(trim((string) $content), 0, 12000);

        return [
            'fetch_status' => $text !== '' ? Source::STATUS_OK : Source::STATUS_PARTIAL,
            'raw_text' => $text !== '' ? $text : null,
            'meta' => ['parser' => 'plain_text'],
        ];
    }

    private function parsePdf(string $path): array
    {
        $bytes = (string) Storage::disk('public')->get($path);

        try {
            $parser = new Parser();
            $pdf = $parser->parseContent($bytes);
            $text = trim(preg_replace('/\s+/', ' ', $pdf->getText()) ?? '');

            if ($text !== '') {
                return [
                    'fetch_status' => Source::STATUS_OK,
                    'raw_text' => mb_substr($text, 0, 12000),
                    'meta' => ['parser' => 'smalot_pdfparser'],
                ];
            }
        } catch (Throwable) {
            // Fall through to Gemini multimodal OCR if PDF text extraction fails or is scanned.
        }

        try {
            $result = $this->aiClient->generateJson(
                systemPrompt: 'Extract readable text verbatim from this PDF. Do not invent anything.',
                userPrompt: 'Transcribe the visible text in this PDF.',
                responseSchema: [
                    'type' => 'OBJECT',
                    'properties' => [
                        'extracted_text' => ['type' => 'STRING'],
                    ],
                    'required' => ['extracted_text'],
                ],
                attachments: [[
                    'mime_type' => 'application/pdf',
                    'data' => base64_encode($bytes),
                ]],
            );

            $ocrText = trim((string) ($result['extracted_text'] ?? ''));

            return [
                'fetch_status' => $ocrText !== '' ? Source::STATUS_OK : Source::STATUS_PARTIAL,
                'raw_text' => $ocrText !== '' ? $ocrText : null,
                'meta' => ['parser' => 'gemini_multimodal_pdf'],
            ];
        } catch (Throwable $e) {
            return [
                'fetch_status' => Source::STATUS_FAILED,
                'raw_text' => null,
                'meta' => ['parser' => 'gemini_multimodal_pdf', 'error' => $e->getMessage()],
            ];
        }
    }

    private function parseImage(string $path, string $extension): array
    {
        $bytes = (string) Storage::disk('public')->get($path);

        try {
            $attachment = $this->encodeImageForAi($bytes, $extension);
            $result = $this->aiClient->generateJson(
                systemPrompt: 'Return concise alt_text for this photo, and ONLY clearly visible text in visible_text (empty string if none). Never invent facts.',
                userPrompt: 'Return alt_text and visible_text.',
                responseSchema: [
                    'type' => 'OBJECT',
                    'properties' => [
                        'alt_text' => ['type' => 'STRING'],
                        'visible_text' => ['type' => 'STRING'],
                    ],
                    'required' => ['alt_text', 'visible_text'],
                ],
                attachments: [$attachment],
            );

            $visibleText = trim((string) ($result['visible_text'] ?? ''));
            $altText = trim((string) ($result['alt_text'] ?? ''));

            return [
                'fetch_status' => Source::STATUS_OK,
                'raw_text' => $visibleText !== '' ? $visibleText : null,
                'meta' => [
                    'parser' => 'gemini_vision',
                    'alt_text' => $altText,
                ],
            ];
        } catch (Throwable $e) {
            return [
                'fetch_status' => Source::STATUS_FAILED,
                'raw_text' => null,
                'meta' => [
                    'parser' => 'gemini_vision',
                    'error' => 'Image analysis failed: '.$e->getMessage(),
                ],
            ];
        }
    }

    /**
     * Downscale large images via GD (max 768px, JPEG 75%) to minimize Gemini token & payload usage.
     *
     * @return array{mime_type: string, data: string}
     */
    private function encodeImageForAi(string $bytes, string $extension): array
    {
        $fallbackMime = match ($extension) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };

        if (! function_exists('imagecreatefromstring')) {
            return ['mime_type' => $fallbackMime, 'data' => base64_encode($bytes)];
        }

        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return ['mime_type' => $fallbackMime, 'data' => base64_encode($bytes)];
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $maxDim = 768;

        if ($w > $maxDim || $h > $maxDim) {
            $scale = min($maxDim / $w, $maxDim / $h);
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $resized = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
        }

        ob_start();
        imagejpeg($img, null, 75);
        $jpegBytes = ob_get_clean();
        imagedestroy($img);

        if (! is_string($jpegBytes) || $jpegBytes === '') {
            return ['mime_type' => $fallbackMime, 'data' => base64_encode($bytes)];
        }

        return ['mime_type' => 'image/jpeg', 'data' => base64_encode($jpegBytes)];
    }
}
