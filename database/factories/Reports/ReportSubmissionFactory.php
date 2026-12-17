<?php
namespace Database\Factories\Reports;

use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportDocumentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReportSubmissionFactory extends Factory
{
    protected $model = ReportSubmission::class;
    public function definition(): array
    {
        return [
            'user_id' => User::factory(['role' => 'user']),
            'report_type_id' => ReportDocumentType::factory(),
            'registration_number' => 'REP-' . $this->faker->unique()->numerify('########-###'),
            'subject' => $this->faker->sentence(4),
            'body' => $this->faker->paragraph(2),
            'status' => 'pending_approval',
            'current_attempt' => 1,
        ];
    }
}