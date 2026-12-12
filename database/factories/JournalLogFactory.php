<?php

namespace Database\Factories;

use App\Models\EducationalProcess\JournalLog;
use App\Models\EducationalProcess\JournalRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EducationalProcess\JournalLog>
 */
class JournalLogFactory extends Factory
{
    protected $model = JournalLog::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'record_id' => JournalRecord::factory(),
            'action' => fake()->randomElement(['created', 'updated', 'deleted']),
            'old_status' => fake()->optional()->randomElement(['Н', 'Б', 'Р', 'П']),
            'new_status' => fake()->randomElement(['Н', 'Б', 'Р', 'П']),
            'created_at' => now(),
        ];
    }
}
