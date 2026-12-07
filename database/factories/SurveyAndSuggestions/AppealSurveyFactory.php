<?php

namespace Database\Factories\SurveyAndSuggestions;

use App\Models\Model;
use App\Models\SurveyAndSuggestions\AppealCategory;
use App\Models\SurveyAndSuggestions\Category;
use App\Models\User;
use Database\Seeders\SurveyAndSuggestions\AppealCategorySeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

// Здесь будут наш фабрики для тестов под таблицы в бд

/**
 * @extends Factory<Model>
 */
class AppealSurveyFactory extends Factory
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
            'content' => fake()->text(rand(50, 500)),
            'group_id' => null,
            'appeal_category_id' => AppealCategory::inRandomOrder()->value('id'),
            'is_anonymously' => fake()->boolean(),
            'expired_at' => fake()->dateTimeBetween('now', '+7 days'),
        ];
    }
}
