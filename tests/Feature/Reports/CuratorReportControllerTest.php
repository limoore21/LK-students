<?php

namespace Tests\Feature\Reports;

use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportApproval;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CuratorReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $curator;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->curator = User::factory()->create(['role' => 'curator']);
        $this->student = User::factory()->create(['role' => 'user']);

        $deptId = DB::table('departments')->insertGetId(['name' => 'Тестовое отделение']);
        $compId = DB::table('companies')->insertGetId(['department_id' => $deptId]);
        DB::table('study_groups')->insert([
            'id' => 1,
            'name' => 'ИС-31',
            'company_id' => $compId,
            'curator_id' => $this->curator->id,
        ]);
        DB::table('student_profiles')->insert([
            'user_id' => $this->student->id,
            'group_id' => 1,
            'last_name' => 'Иванов',
            'first_name' => 'Иван',
        ]);
    }

    public function test_index_ok(): void
    {
        $this->actingAs($this->curator)->get('/curator/reports')->assertStatus(200);
    }

    public function test_sees_pending(): void
    {
        $report = ReportSubmission::factory()->create(['user_id' => $this->student->id]);
        ReportApproval::factory()->create([
            'report_id' => $report->id, 'approver_id' => $this->curator->id,
            'approver_role' => 'curator', 'status' => 'pending',
        ]);
        $this->actingAs($this->curator)->get('/curator/reports')->assertSee($report->registration_number);
    }

    public function test_not_sees_approved(): void
    {
        $report = ReportSubmission::factory()->create(['user_id' => $this->student->id]);
        ReportApproval::factory()->create([
            'report_id' => $report->id, 'approver_id' => $this->curator->id,
            'approver_role' => 'curator', 'status' => 'approved',
        ]);
        $this->actingAs($this->curator)->get('/curator/reports')->assertDontSee($report->registration_number);
    }

   public function test_can_approve(): void
{
    $report = ReportSubmission::factory()->create(['user_id' => $this->student->id]);

    // Создаём согласование куратора (pending)
    ReportApproval::factory()->create([
        'report_id' => $report->id,
        'approver_id' => $this->curator->id,
        'approver_role' => 'curator',
        'status' => 'pending',
    ]);

    // Создаём согласование командира (уже approved)
    $commander = User::factory()->create(['role' => 'commander']);
    ReportApproval::factory()->create([
        'report_id' => $report->id,
        'approver_id' => $commander->id,
        'approver_role' => 'commander',
        'status' => 'approved',
    ]);

    // Куратор одобряет
    $this->actingAs($this->curator)
        ->post("/curator/reports/{$report->id}/approve", ['comment' => 'Ок'])
        ->assertRedirect();

    // Проверяем что согласование куратора стало approved
    $this->assertDatabaseHas('report_approvals', [
        'report_id' => $report->id,
        'status' => 'approved',
    ]);

    // Проверяем что рапорт ушёл к зав. отделением
    $this->assertEquals('pending_head_approval', $report->fresh()->status);
}

    public function test_can_return(): void
    {
        $report = ReportSubmission::factory()->create(['user_id' => $this->student->id, 'status' => 'pending_approval']);
        ReportApproval::factory()->create([
            'report_id' => $report->id, 'approver_id' => $this->curator->id,
            'approver_role' => 'curator', 'status' => 'pending',
        ]);
        $this->actingAs($this->curator)->post("/curator/reports/{$report->id}/return", ['comment' => 'Доработать'])->assertRedirect();
        $this->assertDatabaseHas('report_approvals', ['report_id' => $report->id, 'status' => 'returned']);
        $this->assertEquals('returned', $report->fresh()->status);
    }

    public function test_return_requires_comment(): void
    {
        $report = ReportSubmission::factory()->create(['user_id' => $this->student->id]);
        ReportApproval::factory()->create([
            'report_id' => $report->id, 'approver_id' => $this->curator->id,
            'approver_role' => 'curator', 'status' => 'pending',
        ]);
        $this->actingAs($this->curator)->post("/curator/reports/{$report->id}/return", ['comment' => ''])
            ->assertSessionHasErrors('comment');
    }

    public function test_student_cannot_open_curator(): void
    {
        $this->actingAs($this->student)->get('/curator/reports')->assertStatus(403);
    }

    public function test_curator_approve_explanatory_sets_approved_status(): void
{
    // Создаём объяснительную записку
    $type = \App\Models\Reports\ReportDocumentType::factory()->create([
        'is_explanatory' => true,
    ]);

    $report = \App\Models\Reports\ReportSubmission::factory()->create([
        'user_id' => $this->student->id,
        'report_type_id' => $type->id,
        'status' => 'pending_approval',
    ]);

    // Создаём согласование куратора
    \App\Models\Reports\ReportApproval::factory()->create([
        'report_id' => $report->id,
        'approver_id' => $this->curator->id,
        'approver_role' => 'curator',
        'status' => 'pending',
    ]);

    // Куратор одобряет
    $this->actingAs($this->curator)
        ->post("/curator/reports/{$report->id}/approve", ['comment' => 'Ок'])
        ->assertRedirect();

    // Проверяем что статус сразу approved (не pending_head_approval)
    $this->assertEquals('approved', $report->fresh()->status);
    
    // Проверяем что согласование одобрено
    $this->assertDatabaseHas('report_approvals', [
        'report_id' => $report->id,
        'status' => 'approved',
    ]);
}

}