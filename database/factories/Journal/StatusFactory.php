<?php

namespace Database\Factories\Journal;

use App\Models\Journal\Status;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Journal\Status>
 */
class StatusFactory extends Factory
{
    protected $model = Status::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('??'),
            'name' => fake()->randomElement(['Наряд', 'Болезнь', 'Рапорт', 'Прогул', 'Командировка']),
            'is_excused' => fake()->boolean(),
        ];
    }
}
