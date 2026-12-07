<?php

namespace App\DTOs;

class SearchResult
{
    /**
     * @param  array<int, array{name: string, address: string|null, url: string|null, snippet: string|null}>  $candidates
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly array $candidates,
        public readonly string $rawText,
        public readonly array $meta = [],
    ) {}
}
