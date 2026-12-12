<?php

namespace Database\Factories;

use App\Models\EducationalProcess\Remark;
use App\Models\Structure\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EducationalProcess\Remark>
 */
class RemarkFactory extends Factory
{
    protected $model = Remark::class;

    public function definition(): array
    {
        return [
            'group_id' => fn () => $this->resolveGroupId(),
            'user_id' => User::factory(),
            'date' => fake()->dateTimeBetween('-7 days', 'now')->format('Y-m-d'),
            'text' => fake()->sentence(8),
            'signed_at' => null,
            'commander_id' => null,
        ];
    }

    public function signed(): static
    {
        return $this->state(fn (array $attributes) => [
            'signed_at' => now(),
            'commander_id' => User::factory(),
        ]);
    }

    private function resolveGroupId(): int
    {
        $existingId = Group::query()->value('id');
        if ($existingId) {
            return (int) $existingId;
        }

        $departmentId = DB::table('departments')->value('id')
            ?? DB::table('departments')->insertGetId([
                'name' => 'Тестовое отделение ' . fake()->unique()->numberBetween(1, 999),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $companyId = DB::table('companies')->value('id')
            ?? DB::table('companies')->insertGetId([
                'department_id' => $departmentId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        return (int) DB::table('study_groups')->insertGetId([
            'company_id' => $companyId,
            'name' => 'Группа ' . fake()->unique()->numberBetween(101, 499),
            'course' => fake()->numberBetween(1, 4),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
