<?php

namespace App\Services\Ingestion;

use App\Contracts\AiClient;
use App\Models\Source;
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
            in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) => $this->parseImage($path, $extension),
            default => [
                'fetch_status' => Source::STATUS_FAILED,
                'raw_text' => null,
                'meta' => ['error' => "Unsupported file extension: {$extension}"],
            ],
        };
    }

    private function parsePlainText(string $path): array
    {
        $content = Storage::disk('public')->get($path);
        $text = mb_substr(trim((string) $content), 0, 50000);

        return [
            'fetch_status' => $text !== '' ? Source::STATUS_OK : Source::STATUS_PARTIAL,
            'raw_text' => $text !== '' ? $text : null,
            'meta' => ['parser' => 'plain_text'],
        ];
    }

    private function parsePdf(string $path): array
    {
        $bytes = Storage::disk('public')->get($path);

        try {
            $parser = new Parser();
            $pdf = $parser->parseContent($bytes);
            $text = trim(preg_replace('/\s+/', ' ', $pdf->getText()) ?? '');

            if ($text !== '') {
                return [
                    'fetch_status' => Source::STATUS_OK,
                    'raw_text' => mb_substr($text, 0, 50000),
                    'meta' => ['parser' => 'smalot_pdfparser'],
                ];
            }
        } catch (Throwable) {
            // Fall through to Gemini multimodal OCR if PDF text extraction fails or is scanned.
        }

        try {
            $result = $this->aiClient->generateJson(
                systemPrompt: 'Extract all readable text verbatim from this scanned PDF. Do not invent or extrapolate anything.',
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
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        $bytes = Storage::disk('public')->get($path);

        try {
            $result = $this->aiClient->generateJson(
                systemPrompt: 'Inspect this image. Provide concise alt_text describing the photo, and separately transcribe ONLY clearly visible text (e.g. signs, menus, price boards) into visible_text. If no text is clearly visible, return an empty string for visible_text. Never invent facts.',
                userPrompt: 'Return alt_text and visible_text.',
                responseSchema: [
                    'type' => 'OBJECT',
                    'properties' => [
                        'alt_text' => ['type' => 'STRING'],
                        'visible_text' => ['type' => 'STRING'],
                    ],
                    'required' => ['alt_text', 'visible_text'],
                ],
                attachments: [[
                    'mime_type' => $mime,
                    'data' => base64_encode($bytes),
                ]],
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
}
