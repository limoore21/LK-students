<?php

namespace Tests\Feature\Reports;

use App\Models\User;
use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportApproval;
use App\Models\Reports\ReportDocumentType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CommanderReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private function makeReportForCommander(): array
    {
        $commander = User::create([
            'name' => 'Командир Роты',
            'email' => 'cmd_' . uniqid() . '@test.com',
            'password' => Hash::make('password'),
            'role' => 'commander',
        ]);

        $student = User::create([
            'name' => 'Курсант Тест',
            'email' => 'stu_' . uniqid() . '@test.com',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);

        $curator = User::create([
            'name' => 'Куратор Тест',
            'email' => 'cur_' . uniqid() . '@test.com',
            'password' => Hash::make('password'),
            'role' => 'curator',
        ]);

        // Department нужен для report_document_types
        $deptId = \DB::table('departments')->insertGetId([
            'name' => 'Тестовое отделение',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $typeId = \DB::table('report_document_types')->insertGetId([
            'department_id'   => $deptId,
            'name'            => 'Рапорт на увольнение',
            'code'            => 'LEAVE_' . uniqid(),
            'description'     => 'Тестовый тип',
            'processing_time' => 5,
            'is_active'       => 1,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $type = ReportDocumentType::find($typeId);

        // Компания с командиром
        $companyId = \DB::table('companies')->insertGetId([
            'department_id' => $deptId,
            'commander_id' => $commander->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Группа с куратором и компанией
        $groupId = \DB::table('study_groups')->insertGetId([
            'name' => 'Тест-группа',
            'curator_id' => $curator->id,
            'company_id' => $companyId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \DB::table('student_profiles')->insert([
            'user_id' => $student->id,
            'group_id' => $groupId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $report = ReportSubmission::create([
            'user_id' => $student->id,
            'report_type_id' => $type->id,
            'registration_number' => 'REP-TEST-' . uniqid(),
            'subject' => 'Тестовая тема',
            'body' => 'Тестовое содержание',
            'status' => 'pending_approval',
            'current_attempt' => 1,
        ]);

        // Согласование куратору (уже одобрено) и командиру (pending)
        ReportApproval::create([
            'report_id' => $report->id,
            'approver_id' => $curator->id,
            'approver_role' => 'curator',
            'attempt' => 1,
            'status' => 'approved',
            'decided_at' => now(),
        ]);

        $commanderApproval = ReportApproval::create([
            'report_id' => $report->id,
            'approver_id' => $commander->id,
            'approver_role' => 'commander',
            'attempt' => 1,
            'status' => 'pending',
        ]);

        return compact('commander', 'student', 'report', 'commanderApproval');
    }

    public function test_guest_cannot_open_commander_reports(): void
    {
        $this->get('/commander/reports')->assertRedirect('/login');
    }

    public function test_student_cannot_open_commander_reports(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $this->actingAs($student)->get('/commander/reports')->assertForbidden();
    }

    public function test_commander_sees_own_pending_reports(): void
    {
        $d = $this->makeReportForCommander();
        $this->actingAs($d['commander'])
            ->get('/commander/reports')
            ->assertOk()
            ->assertSee($d['report']->registration_number);
    }

    public function test_commander_does_not_see_other_reports(): void
    {
        $d = $this->makeReportForCommander();

        $other = User::create([
            'name' => 'Другой командир',
            'email' => 'cmd2_' . uniqid() . '@test.com',
            'password' => Hash::make('password'),
            'role' => 'commander',
        ]);
        $this->actingAs($other)
            ->get('/commander/reports')
            ->assertOk()
            ->assertDontSee($d['report']->registration_number);
    }

    public function test_commander_can_open_show_page(): void
    {
        $d = $this->makeReportForCommander();
        $this->actingAs($d['commander'])
            ->get('/commander/reports/' . $d['report']->id)
            ->assertOk()
            ->assertSee($d['report']->subject);
    }

    public function test_commander_approve_moves_to_pending_head_when_curator_approved(): void
    {
        $d = $this->makeReportForCommander();
        $this->actingAs($d['commander'])
            ->post('/commander/reports/' . $d['report']->id . '/approve', [
                'comment' => 'Согласовано командиром',
            ])
            ->assertRedirect('/commander/reports');

        $d['commanderApproval']->refresh();
        $this->assertSame('approved', $d['commanderApproval']->status);

        $d['report']->refresh();
        $this->assertSame('pending_head_approval', $d['report']->status);
    }

    public function test_commander_return_sets_report_returned(): void
    {
        $d = $this->makeReportForCommander();
        $this->actingAs($d['commander'])
            ->post('/commander/reports/' . $d['report']->id . '/return', [
                'comment' => 'Некорректно оформлен',
            ])
            ->assertRedirect('/commander/reports');

        $d['commanderApproval']->refresh();
        $this->assertSame('returned', $d['commanderApproval']->status);

        $d['report']->refresh();
        $this->assertSame('returned', $d['report']->status);
    }

    public function test_return_requires_comment(): void
    {
        $d = $this->makeReportForCommander();
        $this->actingAs($d['commander'])
            ->post('/commander/reports/' . $d['report']->id . '/return', [])
            ->assertSessionHasErrors('comment');
    }

  public function test_commander_approve_explanatory_sets_approved_status(): void
{
    // Создаём department
    $departmentId = \DB::table('departments')->insertGetId([
        'name' => 'Test Department',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Создаём студента и командира
    $student = \App\Models\User::factory()->create(['role' => 'user']);
    $commander = \App\Models\User::factory()->create(['role' => 'commander']);

    // Создаём объяснительную записку
    $type = \App\Models\Reports\ReportDocumentType::factory()->create([
        'is_explanatory' => true,
        'department_id' => $departmentId,
    ]);

    $report = \App\Models\Reports\ReportSubmission::factory()->create([
        'user_id' => $student->id,
        'report_type_id' => $type->id,
        'status' => 'pending_approval',
    ]);

    // Создаём согласование командира
    \App\Models\Reports\ReportApproval::factory()->create([
        'report_id' => $report->id,
        'approver_id' => $commander->id,
        'approver_role' => 'commander',
        'status' => 'pending',
    ]);

    // Командир одобряет
    $this->actingAs($commander)
        ->post("/commander/reports/{$report->id}/approve", ['comment' => 'Ок'])
        ->assertRedirect();

    // Проверяем что статус сразу approved
    $this->assertEquals('approved', $report->fresh()->status);
    
    // Проверяем что согласование одобрено
    $this->assertDatabaseHas('report_approvals', [
        'report_id' => $report->id,
        'status' => 'approved',
    ]);
}

}