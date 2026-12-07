<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Question> */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'type' => Question::TYPE_MISSING,
            'payload' => ['key' => 'phone', 'prompt' => 'What is your business phone number?'],
            'status' => Question::STATUS_OPEN,
            'answer' => null,
        ];
    }
}
