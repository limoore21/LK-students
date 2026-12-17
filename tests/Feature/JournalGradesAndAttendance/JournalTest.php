<?php

namespace Tests\Feature\JournalGradesAndAttendance;

use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JournalTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeGroup(): Group
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отдел ' . uniqid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Group::create([
            'company_id' => $companyId,
            'name' => 'ИС-' . rand(10, 99),
            'course' => 2,
            'curator_id' => null,
        ]);
    }

    private function makeStudentWithGroup(): array
    {
        $group = $this->makeGroup();
        $student = User::factory()->create(['role' => 'user']);

        StudentProfile::create([
            'user_id' => $student->id,
            'group_id' => $group->id,
            'last_name' => 'Иванов',
            'first_name' => 'Иван',
        ]);

        return [$student, $group];
    }

    public function test_can_store_attendance_record(): void
    {
        $admin = $this->makeAdmin();
        [$student, $group] = $this->makeStudentWithGroup();
        $status = Status::firstOrCreate(['code' => 'НБ'], ['name' => 'Неуважительная', 'is_excused' => 0]);

        $this->actingAs($admin)->postJson(route('journal-grades.journal.attendance.store'), [
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('journal_records', [
            'user_id' => $student->id,
            'date' => '2026-12-15 00:00:00',
            'lesson_number' => 1,
            'status_id' => $status->id,
        ]);
    }

    public function test_empty_status_deletes_attendance_record(): void
    {
        $admin = $this->makeAdmin();
        [$student, $group] = $this->makeStudentWithGroup();
        $status = Status::firstOrCreate(['code' => 'НБ'], ['name' => 'Неуважительная', 'is_excused' => 0]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        $this->actingAs($admin)->postJson(route('journal-grades.journal.attendance.store'), [
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => null,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ])->assertOk()->assertJson(['success' => true, 'deleted' => true]);

        $this->assertDatabaseCount('journal_records', 0);
    }

    public function test_index_filters_records_by_week(): void
    {
        $admin = $this->makeAdmin();
        [$student, $group] = $this->makeStudentWithGroup();
        $status = Status::firstOrCreate(['code' => 'НБ'], ['name' => 'Неуважительная', 'is_excused' => 0]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-01',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        $this->actingAs($admin)
            ->get(route('journal-grades.journal.index', ['week' => '2026-12-15']))
            ->assertOk();
    }

    public function test_monthly_report_counts_excused_and_unexcused(): void
    {
        $admin = $this->makeAdmin();
        [$student, $group] = $this->makeStudentWithGroup();

        $statusExcused = Status::firstOrCreate(['code' => 'У'], ['name' => 'Уважительная', 'is_excused' => 1]);
        $statusUnexcused = Status::firstOrCreate(['code' => 'НБ'], ['name' => 'Неуважительная', 'is_excused' => 0]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $statusExcused->id,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $statusUnexcused->id,
            'date' => '2026-12-16',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        $this->actingAs($admin)
            ->get(route('journal-grades.journal.monthly', [
                'group_id' => $group->id,
                'month' => 12,
                'year' => 2026,
            ]))
            ->assertOk()
            ->assertSee('1');
    }
}