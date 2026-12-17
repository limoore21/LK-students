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

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private static int $groupCounter = 1;

    private function makeGroup(?int $curatorId = null): Group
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
            'name' => 'ИС-'.self::$groupCounter++,
            'course' => 2,
            'curator_id' => $curatorId,
        ]);
    }

    private function makeStudentInGroup(Group $group, string $name = 'Иванов Иван'): User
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

    public function test_admin_can_export_monthly_attendance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $group = $this->makeGroup();
        $student = $this->makeStudentInGroup($group);
        $status = Status::firstOrCreate(['code' => 'НБ'], ['name' => 'Неуважительная', 'is_excused' => false]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        $response = $this->actingAs($admin)
            ->get("/journal-grades/journal/monthly/export?group_id={$group->id}&month=12&year=2026");

        $response->assertOk();
        $response->assertDownload();

        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_curator_can_export_monthly_for_own_group(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $group = $this->makeGroup($curator->id);
        $this->makeStudentInGroup($group);

        $response = $this->actingAs($curator)
            ->get("/journal-grades/journal/monthly/export?group_id={$group->id}&month=12&year=2026");

        $response->assertOk();
        $response->assertDownload();
    }

    public function test_curator_gets_403_for_foreign_group_monthly_export(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $foreignGroup = $this->makeGroup();

        $this->actingAs($curator)
            ->get("/journal-grades/journal/monthly/export?group_id={$foreignGroup->id}")
            ->assertForbidden();
    }

    public function test_student_gets_403_on_monthly_export(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $group = $this->makeGroup();

        $this->actingAs($student)
            ->get("/journal-grades/journal/monthly/export?group_id={$group->id}")
            ->assertForbidden();
    }

    public function test_unauthenticated_gets_redirect_on_monthly_export(): void
    {
        $this->get('/journal-grades/journal/monthly/export?group_id=1')
            ->assertRedirect();
    }

    public function test_monthly_export_requires_group_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/journal-grades/journal/monthly/export')->assertStatus(422);
    }

    public function test_monthly_export_validates_group_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/journal-grades/journal/monthly/export?group_id=999999')
            ->assertStatus(422);
    }
}