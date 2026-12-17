<?php

namespace Database\Factories\Structure;

use App\Models\Structure\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    protected $model = \App\Models\Structure\Group::class;

    public function definition(): array
    {
        return [
            'name' => 'ИС-' . fake()->unique()->numberBetween(10, 99),
            'course' => fake()->numberBetween(1, 4),
            'curator_id' => null,
        ];
    }
}
