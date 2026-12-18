<?php

namespace Database\Factories\Reports;

use App\Models\Reports\ReportDocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReportDocumentTypeFactory extends Factory
{
    protected $model = ReportDocumentType::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(3, true),
            'code' => $this->faker->unique()->lexify('?????'),
            'is_explanatory' => false,
            'department_id' => 1,  // ← вернули 1
        ];
    }

    public function explanatory(): static
    {
        return $this->state(fn () => ['is_explanatory' => true]);
    }
}