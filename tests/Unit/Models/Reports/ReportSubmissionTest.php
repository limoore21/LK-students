<?php

namespace Tests\Unit\Models\Reports;

use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportApproval;
use App\Models\Reports\ReportDocumentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Создаём department с id=1, чтобы FK работал
        DB::table('departments')->insert(['id' => 1, 'name' => 'Тестовое отделение']);
    }

    public function test_can_create_report(): void
    {
        $report = ReportSubmission::factory()->create();
        $this->assertDatabaseHas('report_submissions', ['id' => $report->id]);
    }

    public function test_belongs_to_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $report = ReportSubmission::factory()->create(['user_id' => $user->id]);
        $this->assertEquals($user->id, $report->user->id);
    }

    public function test_belongs_to_document_type(): void
    {
        $type = ReportDocumentType::factory()->create();
        $report = ReportSubmission::factory()->create(['report_type_id' => $type->id]);
        $this->assertEquals($type->id, $report->reportType->id);
    }

   public function test_has_many_approvals(): void
{
    $report = ReportSubmission::factory()->create();

    // Создаём 2 согласования с разными ролями 
    ReportApproval::factory()->create([
        'report_id' => $report->id,
        'approver_role' => 'curator',
        'attempt' => 1,
    ]);
    ReportApproval::factory()->create([
        'report_id' => $report->id,
        'approver_role' => 'commander',
        'attempt' => 1,
    ]);

    $this->assertCount(2, $report->approvals);
}

    public function test_status_can_be_updated(): void
    {
        $report = ReportSubmission::factory()->create(['status' => 'pending_approval']);
        $report->update(['status' => 'approved']);
        $this->assertEquals('approved', $report->fresh()->status);
    }
}