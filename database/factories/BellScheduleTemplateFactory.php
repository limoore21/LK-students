<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BellScheduleTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Шаблон звонков ' . fake()->unique()->word(),
            'is_default' => false,
        ];
    }
}