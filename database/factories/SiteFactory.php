<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Site> */
class SiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'slug' => Str::slug(fake()->company()).'-'.Str::lower(Str::random(4)),
            'status' => Site::STATUS_DRAFT,
            'theme' => ['palette' => 'indigo'],
            'is_demo' => false,
            'noindex' => true,
            'published_at' => null,
        ];
    }
}
