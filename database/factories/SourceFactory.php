<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Source> */
class SourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'type' => Source::TYPE_USER_INPUT,
            'url' => null,
            'path' => null,
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => fake()->paragraph(),
            'meta' => [],
            'fetched_at' => now(),
        ];
    }
}
