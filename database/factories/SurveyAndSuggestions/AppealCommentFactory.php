<?php

namespace Database\Factories\SurveyAndSuggestions;

use App\Models\Model;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Models\SurveyAndSuggestions\Suggestion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Model>
 */
class AppealCommentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'appeal_suggestion_id' => AppealSuggestion::inRandomOrder()->value('id') ?? AppealSuggestion::factory(),
            'user_id' => User::inRandomOrder()->value('id') ?? User::factory(),
            'content' => fake()->text(rand(50, 400)),
        ];
    }
}
