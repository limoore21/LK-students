<?php

namespace Database\Factories\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\SurveyAndSuggestions\Survey;
use App\Models\SurveyAndSuggestions\SurveyVariation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppealSurveyVariation>
 */
class AppealSurveyVariationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'appeal_survey_id' => AppealSurvey::inRandomOrder()->value('id') ?? AppealSurvey::factory(),
            'content' => fake()->text(rand(50, 100)),
        ];
    }
}
