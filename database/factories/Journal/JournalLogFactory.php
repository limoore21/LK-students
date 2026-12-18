<?php

namespace Database\Factories\Journal;

use App\Models\Journal\JournalLog;
use App\Models\Journal\JournalRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Journal\JournalLog>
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
