<?php
namespace Database\Factories\Reports;

use App\Models\Reports\ReportApproval;
use App\Models\Reports\ReportSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReportApprovalFactory extends Factory
{
    protected $model = ReportApproval::class;
    public function definition(): array
    {
        return [
            'report_id' => ReportSubmission::factory(),
            'approver_id' => User::factory(['role' => 'curator']),
            'approver_role' => 'curator',
            'attempt' => 1,
            'status' => 'pending',
        ];
    }
}