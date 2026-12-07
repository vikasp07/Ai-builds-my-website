<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Fact> */
class FactFactory extends Factory
{
    public function definition(): array
    {
        $phone = fake()->phoneNumber();

        return [
            'business_id' => Business::factory(),
            'key' => 'phone',
            'value' => ['value' => $phone],
            'source_id' => Source::factory(),
            'snippet' => "Call us at {$phone}",
            'confidence' => 0.95,
            'status' => Fact::STATUS_PENDING,
        ];
    }
}
