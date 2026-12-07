<?php

namespace Database\Factories;

use App\Models\Site;
use App\Models\SiteVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SiteVersion> */
class SiteVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'snapshot' => ['sections' => []],
            'reason' => 'Initial generation',
        ];
    }
}
