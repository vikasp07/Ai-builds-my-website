<?php

namespace Database\Factories;

use App\Models\Site;
use App\Models\SiteSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SiteSection> */
class SiteSectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'type' => 'hero',
            'content' => ['headline' => fake()->company(), 'subheadline' => fake()->sentence()],
            'fact_ids' => [],
            'position' => 1,
            'locked' => false,
            'visible' => true,
        ];
    }
}
