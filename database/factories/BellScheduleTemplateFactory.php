<?php

namespace Database\Factories;

use App\Models\Bells\BellScheduleTemplate; // ПРАВИЛЬНЫЙ ПУТЬ К МОДЕЛИ
use Illuminate\Database\Eloquent\Factories\Factory;

class BellScheduleTemplateFactory extends Factory
{
    protected $model = BellScheduleTemplate::class;

    public function definition(): array
    {
        return [
            'name' => 'Шаблон звонков ' . fake()->unique()->word(),
            'is_default' => false,
        ];
    }
}