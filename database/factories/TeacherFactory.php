<?php

namespace Database\Factories;

use App\Models\EducationalProcess\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    protected $model = Teacher::class;

    public function definition(): array
    {
        return [
            'user_id' => null,
            'full_name' => fake()->lastName() . ' ' . fake()->firstName() . ' ' . fake()->middleName(),
            'default_room_id' => null,
        ];
    }
}
