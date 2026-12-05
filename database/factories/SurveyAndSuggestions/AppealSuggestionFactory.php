<?php

namespace Database\Factories\SurveyAndSuggestions;

use App\Models\Model;
use App\Models\SurveyAndSuggestions\AppealCategories;
use App\Models\SurveyAndSuggestions\AppealCategory;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Models\User;
use Database\Seeders\SurveyAndSuggestions\AppealCategorySeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Model>
 */
class AppealSuggestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::inRandomOrder()->value('id') ?? User::factory(),
            'title' => fake()->title(),
            'content' => fake()->text(rand(50, 400)),
            'group_id' => null,
            'appeal_category_id' => AppealCategory::inRandomOrder()->value('id'),
            'is_anonymously' => fake()->boolean(),
            'status' => fake()->randomElement(['open', 'in_progress', 'reject', 'apply']),
        ];
    }
}
