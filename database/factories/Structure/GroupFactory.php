<?php

namespace Database\Factories\Structure;

use App\Models\Structure\Group;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    protected $model = Group::class;

    public function definition(): array
    {
        // Создаём отдел и компанию, чтобы был валидный company_id (NOT NULL + FK)
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отдел ' . fake()->unique()->numberBetween(1, 9999),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'company_id' => $companyId,
            'name' => 'ИС-' . fake()->unique()->numberBetween(10, 99),
            'course' => fake()->numberBetween(1, 4),
            'curator_id' => null,
        ];
    }
}