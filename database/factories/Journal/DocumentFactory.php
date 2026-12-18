<?php

namespace Database\Factories\Journal;

use App\Models\Journal\Document;
use App\Models\Journal\Status;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Journal\Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        $dateFrom = fake()->dateTimeBetween('-10 days', 'now');
        $dateTo = (clone $dateFrom)->modify('+' . fake()->numberBetween(1, 5) . ' days');

        return [
            'user_id' => User::factory(),
            'status_id' => Status::factory(),
            'date_from' => $dateFrom->format('Y-m-d'),
            'date_to' => $dateTo->format('Y-m-d'),
            'file_path' => 'documents/' . fake()->uuid() . '.pdf',
            'validation_status' => fake()->randomElement(['pending', 'approved', 'rejected']),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'validation_status' => 'approved',
        ]);
    }
}
