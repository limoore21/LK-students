<?php

namespace Database\Factories;

use App\Models\Schedule\BellScheduleTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class BellScheduleSlotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'template_id' => BellScheduleTemplate::factory(),
            'pair_number' => fake()->numberBetween(1, 7),
            'start_time' => '08:30:00',
            'end_time' => '10:00:00',
            'break_minutes' => 10,
        ];
    }
}
