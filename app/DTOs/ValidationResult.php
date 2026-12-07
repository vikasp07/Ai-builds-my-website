<?php

namespace App\DTOs;

class ValidationResult
{
    /**
     * @param  array<int, string>  $violations
     */
    public function __construct(
        public readonly bool $passed,
        public readonly array $violations = [],
    ) {}
}
