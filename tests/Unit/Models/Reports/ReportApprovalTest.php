<?php

namespace Tests\Unit\Models\Reports;

use App\Models\Reports\ReportApproval;
use App\Models\Reports\ReportSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('departments')->insert(['id' => 1, 'name' => 'Тестовое отделение']);
    }

    public function test_can_create_approval(): void
    {
        $a = ReportApproval::factory()->create();
        $this->assertDatabaseHas('report_approvals', ['id' => $a->id, 'status' => 'pending']);
    }

    public function test_belongs_to_report(): void
    {
        $r = ReportSubmission::factory()->create();
        $a = ReportApproval::factory()->create(['report_id' => $r->id]);
        $this->assertEquals($r->id, $a->report->id);
    }

    public function test_belongs_to_approver(): void
    {
        $u = User::factory()->create(['role' => 'curator']);
        $a = ReportApproval::factory()->create(['approver_id' => $u->id]);
        $this->assertEquals($u->id, $a->approver->id);
    }
}