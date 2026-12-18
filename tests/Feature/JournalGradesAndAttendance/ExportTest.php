<?php

namespace Tests\Feature\JournalGradesAndAttendance;

use App\Models\Structure\Group;
use App\Models\StudentProfile;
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

        // .xlsx — ZIP-архив: разбираем его штатным XlsxReader (нужно только расширение zip).
        // Пустые строки XlsxReader не возвращает, поэтому индексы идут подряд.
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($tmp, $response->getContent());

        try {
            $rows = XlsxReader::read($tmp);
        } finally {
            @unlink($tmp);
        }

        $this->assertSame('Учет посещаемости', $rows[1][0]);
        $this->assertSame('Группа: '.$group->name, $rows[3][0]);
        $this->assertSame('Иванов Иван', $rows[5][1]);
        $this->assertSame('0', $rows[5][2]); // отметок в месяце нет
        $this->assertSame('Итого', $rows[6][0]);
        $this->assertSame('0', $rows[6][2]);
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

    public function test_curator_gets_403_for_foreign_group_monthly_export(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $foreignGroup = $this->makeGroup();

        $this->actingAs($curator)
            ->get("/journal-grades/journal/monthly/export?group_id={$foreignGroup->id}&month=12&year=2026")
            ->assertForbidden();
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

    public function test_monthly_export_requires_group_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson('/journal-grades/journal/monthly/export')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['group_id']);
    }

    public function test_monthly_export_validates_group_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson('/journal-grades/journal/monthly/export?group_id=999999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['group_id']);
    }
}