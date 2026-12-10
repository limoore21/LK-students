<?php

namespace Database\Factories\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealSurveyAnswer;
use App\Models\SurveyAndSuggestions\AppealSurveyVariation;
use App\Models\SurveyAndSuggestions\SurveyAnswer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurveyAnswer>
 */
class AppealSurveyAnswerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'answer_survey_variant_id' => AppealSurveyVariation::inRandomOrder()->value('id') ?? AppealSurveyVariation::factory(),
            'user_id' => User::inRandomOrder()->value('id') ?? User::factory(),
        ];
    }
}
