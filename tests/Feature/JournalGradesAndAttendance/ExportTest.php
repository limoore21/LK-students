<?php

namespace Tests\Feature\JournalGradesAndAttendance;

use App\Models\Schedule\ScheduleLesson;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Support\XlsxReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private function makeGroup(?User $curator = null): Group
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отдел '.uniqid(),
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
            'name' => 'ИС-'.rand(10, 99),
            'course' => 2,
            'curator_id' => $curator?->id,
        ]);
    }

    private function makeStudent(Group $group, string $name = 'Иванов Иван'): User
    {
        $student = User::factory()->create(['role' => 'user', 'name' => $name]);

        StudentProfile::create([
            'user_id' => $student->id,
            'group_id' => $group->id,
            'last_name' => 'Иванов',
            'first_name' => 'Иван',
        ]);

        return $student;
    }

    private function makeTeacherForGroup(Group $group): User
    {
        $teacherUser = User::factory()->create(['role' => 'teacher']);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'full_name' => 'Преподаватель Тест',
        ]);

        $subject = Subject::factory()->create();

        ScheduleLesson::create([
            'group_id' => $group->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'date' => '2026-12-15',
            'pair_number' => 1,
        ]);

        return $teacherUser;
    }

    public function test_admin_can_export_monthly_attendance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $group = $this->makeGroup();
        $student = $this->makeStudent($group);

        $response = $this->actingAs($admin)
            ->get("/journal-grades/journal/monthly/export?group_id={$group->id}&month=12&year=2026");

        $response->assertOk();
        $response->assertDownload();
        $this->assertStringStartsWith('PK', $response->getContent());

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($tmp, $response->getContent());

        try {
            $rows = XlsxReader::read($tmp);
        } finally {
            @unlink($tmp);
        }

        $flat = collect($rows)->flatten()->filter()->values()->all();

        $has = fn (string $needle) => collect($flat)->contains(
            fn ($v) => is_string($v) && str_contains($v, $needle)
        );

        $this->assertTrue($has('Учет посещаемости'));
        $this->assertTrue($has('Группа: '.$group->name));
        $this->assertTrue($has('Иванов Иван'));
        $this->assertTrue($has('Итого'));
        $this->assertTrue($has('Классный руководитель группы'));
        $this->assertTrue($has('Заведующий отделением'));
    }

    public function test_curator_can_export_monthly_for_own_group(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $group = $this->makeGroup($curator);
        $this->makeStudent($group);

        $response = $this->actingAs($curator)
            ->get("/journal-grades/journal/monthly/export?group_id={$group->id}&month=12&year=2026");

        $response->assertOk();
        $response->assertDownload();
    }

    public function test_curator_gets_error_redirect_for_foreign_group_monthly_export(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $foreignGroup = $this->makeGroup();

        $this->actingAs($curator)
            ->get("/journal-grades/journal/monthly/export?group_id={$foreignGroup->id}&month=12&year=2026")
            ->assertRedirect()
            ->assertSessionHas('error', 'Групп нет');
    }

    public function test_study_office_can_export_any_group(): void
    {
        $studyOffice = User::factory()->create(['role' => 'study_office']);
        $group = $this->makeGroup();
        $this->makeStudent($group);

        $response = $this->actingAs($studyOffice)
            ->get("/journal-grades/journal/monthly/export?group_id={$group->id}&month=12&year=2026");

        $response->assertOk();
        $response->assertDownload();
    }

    public function test_teacher_can_export_own_group(): void
    {
        $group = $this->makeGroup();
        $this->makeStudent($group);
        $teacherUser = $this->makeTeacherForGroup($group);

        $response = $this->actingAs($teacherUser)
            ->get("/journal-grades/journal/monthly/export?group_id={$group->id}&month=12&year=2026");

        $response->assertOk();
        $response->assertDownload();
    }

    public function test_teacher_gets_error_redirect_for_foreign_group(): void
    {
        $group = $this->makeGroup();
        $teacherUser = $this->makeTeacherForGroup($group);

        $foreignGroup = $this->makeGroup();

        $this->actingAs($teacherUser)
            ->get("/journal-grades/journal/monthly/export?group_id={$foreignGroup->id}&month=12&year=2026")
            ->assertRedirect()
            ->assertSessionHas('error', 'Групп нет');
    }

    public function test_student_gets_403_on_monthly_export(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $group = $this->makeGroup();

        $this->actingAs($student)
            ->get("/journal-grades/journal/monthly/export?group_id={$group->id}&month=12&year=2026")
            ->assertForbidden();
    }

    public function test_unauthenticated_gets_redirect_on_monthly_export(): void
    {
        $group = $this->makeGroup();

        $this->get("/journal-grades/journal/monthly/export?group_id={$group->id}&month=12&year=2026")
            ->assertRedirect(route('login'));
    }

    public function test_monthly_export_without_group_id_exports_first_accessible_group(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $group = $this->makeGroup();
        $this->makeStudent($group);

        $response = $this->actingAs($admin)
            ->get('/journal-grades/journal/monthly/export?month=12&year=2026');

        $response->assertOk();
        $response->assertDownload();
    }

    public function test_monthly_export_with_invalid_group_id_redirects_with_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/journal-grades/journal/monthly/export?group_id=999999')
            ->assertRedirect()
            ->assertSessionHas('error', 'Групп нет');
    }
}