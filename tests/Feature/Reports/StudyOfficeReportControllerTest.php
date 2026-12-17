<?php

namespace Tests\Feature\Reports;

use App\Models\User;
use App\Models\Reports\ReportSubmission;
use App\Models\Reports\ReportDocumentType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudyOfficeReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private function makeReportForHead(): array
    {
        $admin = User::create([
            'name' => 'Зав. отделением',
            'email' => 'head_' . uniqid() . '@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $student = User::create([
            'name' => 'Курсант',
            'email' => 'stu_' . uniqid() . '@test.com',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);

        // Department нужен для report_document_types
        $deptId = \DB::table('departments')->insertGetId([
            'name' => 'Тестовое отделение',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $typeId = \DB::table('report_document_types')->insertGetId([
            'department_id'   => $deptId,
            'name'            => 'Рапорт о пересдаче',
            'code'            => 'RETAKE_' . uniqid(),
            'description'     => 'Тест',
            'processing_time' => 3,
            'is_active'       => 1,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $type = ReportDocumentType::find($typeId);

        $report = ReportSubmission::create([
            'user_id' => $student->id,
            'report_type_id' => $type->id,
            'registration_number' => 'REP-HEAD-' . uniqid(),
            'subject' => 'Пересдача',
            'body' => 'Прошу пересдачу',
            'status' => 'pending_head_approval',
            'current_attempt' => 1,
        ]);

        return compact('admin', 'report');
    }

    public function test_student_cannot_open_head_panel(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $this->actingAs($student)->get('/study-office/reports')->assertForbidden();
    }

    public function test_admin_sees_pending_head_reports(): void
    {
        $d = $this->makeReportForHead();
        $this->actingAs($d['admin'])
            ->get('/study-office/reports')
            ->assertOk()
            ->assertSee($d['report']->registration_number);
    }

    public function test_admin_does_not_see_already_decided(): void
    {
        $d = $this->makeReportForHead();
        $d['report']->update(['status' => 'approved']);

        $this->actingAs($d['admin'])
            ->get('/study-office/reports')
            ->assertOk()
            ->assertDontSee($d['report']->registration_number);
    }

    public function test_decide_creates_resolution_and_changes_status(): void
    {
        $d = $this->makeReportForHead();

        $this->actingAs($d['admin'])
            ->post('/study-office/reports/' . $d['report']->id . '/decide', [
                'resolution_type' => 'approved',
                'resolution_text' => 'Одобрено',
            ])
            ->assertRedirect('/study-office/reports');

        $this->assertDatabaseHas('report_resolutions', [
            'report_id' => $d['report']->id,
            'resolution_type' => 'approved',
            'resolution_text' => 'Одобрено',
            'resolved_by' => $d['admin']->id,
        ]);

        $d['report']->refresh();
        $this->assertNotSame('pending_head_approval', $d['report']->status);
    }

    public function test_decide_reject(): void
    {
        $d = $this->makeReportForHead();

        $this->actingAs($d['admin'])
            ->post('/study-office/reports/' . $d['report']->id . '/decide', [
                'resolution_type' => 'rejected',
                'resolution_text' => 'Отказано',
            ])
            ->assertRedirect('/study-office/reports');

        $this->assertDatabaseHas('report_resolutions', [
            'report_id' => $d['report']->id,
            'resolution_type' => 'rejected',
        ]);
    }

    public function test_decide_requires_text(): void
    {
        $d = $this->makeReportForHead();

        $this->actingAs($d['admin'])
            ->post('/study-office/reports/' . $d['report']->id . '/decide', [
                'resolution_type' => 'approved',
            ])
            ->assertSessionHasErrors('resolution_text');
    }
}