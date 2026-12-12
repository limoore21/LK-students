<?php

namespace Database\Factories;

use App\Models\EducationalProcess\ScheduleLesson;
use App\Models\EducationalProcess\Subject;
use App\Models\EducationalProcess\Teacher;
use App\Models\Structure\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleLesson>
 */
class ScheduleLessonFactory extends Factory
{
    protected $model = ScheduleLesson::class;

    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'subgroup' => 0,
            'date' => now()->toDateString(),
            'pair_number' => fake()->numberBetween(1, 6),
            'subject_id' => Subject::factory(),
            'teacher_id' => Teacher::factory(),
            'room_id' => null,
            'source' => 'manual',
            'updated_by' => null,
        ];
    }

    public function forGroup(Group $group): static
    {
        return $this->state(fn () => ['group_id' => $group->id]);
    }

    public function onDate(string $date, int $pair = 1): static
    {
        return $this->state(fn () => [
            'date' => $date,
            'pair_number' => $pair,
        ]);
    }
}
