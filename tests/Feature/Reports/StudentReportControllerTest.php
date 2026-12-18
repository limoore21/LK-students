<?php

namespace Tests\Feature\Reports;

use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportDocumentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $curator;
    private ReportDocumentType $type;
    private User $commander;

    protected function setUp(): void
    {
        parent::setUp();

        $this->curator = User::factory()->create(['role' => 'curator']);
        $this->student = User::factory()->create(['role' => 'user']);
        $this->commander = User::factory()->create(['role' => 'commander']);
        // departments → companies → study_groups → student_profiles
        $deptId = DB::table('departments')->insertGetId(['name' => 'Тестовое отделение']);
        $compId = DB::table('companies')->insertGetId([
            'department_id' => $deptId,
            'commander_id' => $this->commander->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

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

        $this->type = ReportDocumentType::factory()->create();
    }

    public function test_index_ok(): void
    {
        $this->actingAs($this->student)->get('/student/reports')->assertStatus(200);
    }

    public function test_create_form_ok(): void
    {
        $this->actingAs($this->student)->get('/student/reports/create')->assertStatus(200);
    }

    public function test_can_submit_report(): void
    {
        $this->actingAs($this->student)->post('/student/reports', [
            'report_type_id' => $this->type->id,
            'subject' => 'Тест',
            'body' => 'Текст рапорта',
        ])->assertRedirect();

        $this->assertDatabaseHas('report_submissions', [
            'user_id' => $this->student->id,
            'status' => 'pending_approval',
        ]);
        $this->assertDatabaseHas('report_approvals', [
            'approver_role' => 'curator',
            'status' => 'pending',
        ]);
    }

    public function test_requires_type(): void
    {
        $this->actingAs($this->student)->post('/student/reports', ['subject' => 'x', 'body' => 'y'])
            ->assertSessionHasErrors('report_type_id');
    }

    public function test_requires_subject(): void
    {
        $this->actingAs($this->student)->post('/student/reports', ['report_type_id' => $this->type->id, 'body' => 'y'])
            ->assertSessionHasErrors('subject');
    }

    public function test_can_view_own_report(): void
    {
        $report = ReportSubmission::factory()->create(['user_id' => $this->student->id]);
        $this->actingAs($this->student)->get("/student/reports/{$report->id}")->assertStatus(200);
    }

    public function test_cannot_view_other_report(): void
    {
        $other = User::factory()->create(['role' => 'user']);
        $report = ReportSubmission::factory()->create(['user_id' => $other->id]);
        $this->actingAs($this->student)->get("/student/reports/{$report->id}")->assertStatus(404);
    }

    public function test_store_creates_two_approvals_for_regular_report(): void
{
    $response = $this->actingAs($this->student)->post('/student/reports', [
        'report_type_id' => $this->type->id,
        'subject' => 'Тема',
        'body' => 'Содержание',
    ]);

    $response->assertRedirect();

    $report = ReportSubmission::latest()->first();
    $this->assertNotNull($report);

    // Два согласования: куратору и командиру
    $this->assertDatabaseHas('report_approvals', [
        'report_id' => $report->id,
        'approver_role' => 'curator',
        'status' => 'pending',
    ]);
    $this->assertDatabaseHas('report_approvals', [
        'report_id' => $report->id,
        'approver_role' => 'commander',
        'status' => 'pending',
    ]);
}

public function test_explanatory_creates_one_approval_for_curator(): void
{
    // Создаём тип "Объяснительная записка" с is_explanatory = true
    $type = \App\Models\Reports\ReportDocumentType::factory()->create([
        'name' => 'Объяснительная записка',
        'is_explanatory' => true,
    ]);

    $data = [
        'report_type_id' => $type->id,
        'subject' => 'Опоздание',
        'body' => 'Опоздал на занятия',
        'addressee_type' => 'curator',
    ];

    $this->actingAs($this->student)
        ->post(route('student.reports.store'), $data)
        ->assertRedirect();

    // Проверяем что создано ОДНО согласование у куратора
    $this->assertDatabaseCount('report_approvals', 1);
    $this->assertDatabaseHas('report_approvals', [
        'approver_role' => 'curator',
        'status' => 'pending',
    ]);
}

public function test_explanatory_creates_one_approval_for_commander(): void
{
    $type = \App\Models\Reports\ReportDocumentType::factory()->create([
        'name' => 'Объяснительная записка',
        'is_explanatory' => true,
    ]);

    $data = [
        'report_type_id' => $type->id,
        'subject' => 'Опоздание',
        'body' => 'Опоздал на занятия',
        'addressee_type' => 'commander',
    ];

    $this->actingAs($this->student)
        ->post(route('student.reports.store'), $data)
        ->assertRedirect();

    // Проверяем что создано ОДНО согласование у командира
    $this->assertDatabaseCount('report_approvals', 1);
    $this->assertDatabaseHas('report_approvals', [
        'approver_role' => 'commander',
        'status' => 'pending',
    ]);
}

public function test_regular_report_creates_two_approvals(): void
{
    // Обычный тип рапорта (is_explanatory = false)
    $type = \App\Models\Reports\ReportDocumentType::factory()->create([
        'name' => 'Рапорт на увольнение',
        'is_explanatory' => false,
    ]);

    $data = [
        'report_type_id' => $type->id,
        'subject' => 'Прошу уволить',
        'body' => 'По семейным обстоятельствам',
    ];

    $this->actingAs($this->student)
        ->post(route('student.reports.store'), $data)
        ->assertRedirect();

    // Проверяем что создано ДВА согласования
    $this->assertDatabaseCount('report_approvals', 2);
    $this->assertDatabaseHas('report_approvals', ['approver_role' => 'curator']);
    $this->assertDatabaseHas('report_approvals', ['approver_role' => 'commander']);
}

public function test_explanatory_requires_valid_addressee_type(): void
{
    $type = \App\Models\Reports\ReportDocumentType::factory()->create([
        'name' => 'Объяснительная записка',
        'is_explanatory' => true,
    ]);

    // Невалидный адресат
    $this->actingAs($this->student)
        ->post(route('student.reports.store'), [
            'report_type_id' => $type->id,
            'subject' => 'Тест',
            'body' => 'Тест',
            'addressee_type' => 'invalid',
        ])
        ->assertSessionHasErrors('addressee_type');
}

public function test_can_resubmit_after_clarification(): void
{
    $type = \App\Models\Reports\ReportDocumentType::factory()->create(['is_explanatory' => false]);
    $report = \App\Models\Reports\ReportSubmission::factory()->create([
        'user_id' => $this->student->id,
        'report_type_id' => $type->id,
        'status' => 'needs_clarification',
        'current_attempt' => 1,
    ]);

    $this->actingAs($this->student)
        ->post(route('student.reports.resubmit', $report->id), [
            'report_type_id' => $type->id,
            'subject' => 'Уточнённая тема',
            'body' => 'Уточнённое содержание',
        ])
        ->assertRedirect();

    $new = \App\Models\Reports\ReportSubmission::where('user_id', $this->student->id)->latest('id')->first();
    $this->assertEquals(2, $new->current_attempt);
    $this->assertEquals('pending_approval', $new->status);
}

}