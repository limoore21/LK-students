<?php

namespace Tests\Feature\JournalGradesAndAttendance;

use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\JournalGradesAndAttendance\Grade;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JournalGradesApiTest extends TestCase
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
        $student = User::factory()->create([
            'role' => 'user',
            'name' => $name,
        ]);

        StudentProfile::create([
            'user_id' => $student->id,
            'group_id' => $group->id,
            'last_name' => 'Иванов',
            'first_name' => 'Иван',
        ]);

        return $student;
    }

    public static function forbiddenRolesProvider(): array
    {
        return [
            'user' => ['user'],
            'teacher' => ['teacher'],
            'sergeant' => ['sergeant'],
            'study_office' => ['study_office'],
        ];
    }

    public function test_unauthenticated_user_gets_401_on_all_api_endpoints(): void
    {
        $this->getJson('/api/journal-grades/journal?group_id=1')->assertUnauthorized();
        $this->postJson('/api/journal-grades/journal/attendance', [])->assertUnauthorized();
        $this->getJson('/api/journal-grades/journal/monthly?group_id=1')->assertUnauthorized();
        $this->getJson('/api/journal-grades/grades')->assertUnauthorized();
        $this->patchJson('/api/journal-grades/grades', [])->assertUnauthorized();
    }

    #[DataProvider('forbiddenRolesProvider')]
    public function test_forbidden_roles_get_403_on_all_api_endpoints(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $group = $this->makeGroup();

        $this->actingAs($user)
            ->getJson("/api/journal-grades/journal?group_id={$group->id}")
            ->assertForbidden();

        $this->actingAs($user)
            ->postJson('/api/journal-grades/journal/attendance', ['group_id' => $group->id])
            ->assertForbidden();

        $this->actingAs($user)
            ->getJson("/api/journal-grades/journal/monthly?group_id={$group->id}")
            ->assertForbidden();

        $this->actingAs($user)
            ->getJson('/api/journal-grades/grades')
            ->assertForbidden();

        $this->actingAs($user)
            ->patchJson('/api/journal-grades/grades', [])
            ->assertForbidden();
    }

    public function test_journal_requires_existing_group_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson('/api/journal-grades/journal')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['group_id']);

        $this->actingAs($admin)
            ->getJson('/api/journal-grades/journal?group_id=999999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['group_id']);
    }

    public function test_journal_returns_403_for_curator_on_foreign_group(): void
    {$curator = User::factory()->create(['role' => 'curator']);
        $otherCurator = User::factory()->create(['role' => 'curator']);
        $this->makeGroup($curator->id);
        $foreignGroup = $this->makeGroup($otherCurator->id);

        $this->actingAs($curator)
            ->getJson("/api/journal-grades/journal?group_id={$foreignGroup->id}")
            ->assertForbidden();
    }

    public function test_journal_returns_week_records_including_saturday_for_curator(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $group = $this->makeGroup($curator->id);
        $student = $this->makeStudentInGroup($group);
        $status = Status::firstOrCreate(['code' => 'НБ'], ['name' => 'Неуважительная', 'is_excused' => false]);

        $tuesday = JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        $saturday = JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-19',
            'lesson_number' => 2,
            'subject_name' => 'Физика',
        ]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-01',
            'lesson_number' => 1,
            'subject_name' => 'История',
        ]);

        $response = $this->actingAs($curator)
            ->getJson("/api/journal-grades/journal?group_id={$group->id}&week=2026-12-15")
            ->assertOk()
            ->assertJson([
                'week_start' => '2026-12-14',
                'week_end' => '2026-12-19',
            ])
            ->assertJsonCount(2, 'records');

        $ids = collect($response->json('records'))->pluck('id')->all();
        $this->assertSame([$tuesday->id, $saturday->id], $ids);
    }

    public function test_can_store_and_delete_attendance_via_api(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $group = $this->makeGroup($curator->id);
        $student = $this->makeStudentInGroup($group);
        $status = Status::firstOrCreate(['code' => 'НБ'], ['name' => 'Неуважительная', 'is_excused' => false]);

        // 1. Создание отметки
        $this->actingAs($curator)->postJson('/api/journal-grades/journal/attendance', [
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('journal_records', [
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'lesson_number' => 1,
        ]);

        // 2. Снятие отметки (status_id = null)
        $this->actingAs($curator)->postJson('/api/journal-grades/journal/attendance', [
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => null,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ])->assertOk()->assertJson(['success' => true, 'deleted' => true]);

        $this->assertDatabaseMissing('journal_records', [
            'group_id' => $group->id,
            'user_id' => $student->id,
            'lesson_number' => 1,
        ]);
    }

    public function test_curator_cannot_store_attendance_in_foreign_group_via_api(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $foreignGroup = $this->makeGroup();
        $student = $this->makeStudentInGroup($foreignGroup);$status = Status::firstOrCreate(['code' => 'НБ'], ['name' => 'Неуважительная', 'is_excused' => false]);

        $this->actingAs($curator)->postJson('/api/journal-grades/journal/attendance', [
            'group_id' => $foreignGroup->id,
            'user_id' => $student->id,
            'status_id' => $status->id,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ])->assertForbidden();
    }

    public function test_attendance_fails_validation_if_student_not_in_group_via_api(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $group1 = $this->makeGroup($curator->id);
        $group2 = $this->makeGroup($curator->id);
        $studentInGroup2 = $this->makeStudentInGroup($group2);

        $this->actingAs($curator)->postJson('/api/journal-grades/journal/attendance', [
            'group_id' => $group1->id,
            'user_id' => $studentInGroup2->id,
            'date' => '2026-12-15',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ])->assertStatus(422)->assertJsonValidationErrors(['user_id']);
    }

    public function test_monthly_validates_group_id_and_month(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $group = $this->makeGroup();

        $this->actingAs($admin)
            ->getJson('/api/journal-grades/journal/monthly')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['group_id']);

        $this->actingAs($admin)
            ->getJson("/api/journal-grades/journal/monthly?group_id={$group->id}&month=13")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['month']);
    }

    public function test_monthly_returns_403_for_curator_on_foreign_group(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $foreignGroup = $this->makeGroup();

        $this->actingAs($curator)
            ->getJson("/api/journal-grades/journal/monthly?group_id={$foreignGroup->id}")
            ->assertForbidden();
    }

    public function test_monthly_counts_excused_and_unexcused_and_ignores_code_n_as_unexcused(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $group = $this->makeGroup($curator->id);
        $student = $this->makeStudentInGroup($group);

        $excused = Status::firstOrCreate(['code' => 'У'], ['name' => 'Уважительная', 'is_excused' => true]);
        $unexcused = Status::firstOrCreate(['code' => 'НБ'], ['name' => 'Неуважительная', 'is_excused' => false]);
        $statusN = Status::firstOrCreate(['code' => 'Н'], ['name' => 'Н', 'is_excused' => false]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $excused->id,
            'date' => '2026-12-10',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $unexcused->id,
            'date' => '2026-12-11',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        JournalRecord::create([
            'group_id' => $group->id,
            'user_id' => $student->id,
            'status_id' => $statusN->id,
            'date' => '2026-12-12',
            'lesson_number' => 1,
            'subject_name' => 'Математика',
        ]);

        $this->actingAs($curator)
            ->getJson("/api/journal-grades/journal/monthly?group_id={$group->id}&month=12&year=2026")
            ->assertOk()
            ->assertJson([
                'month' => 12,
                'year' => 2026,
                'report' => [
                    [
                        'user_id' => $student->id,
                        'user_name' => $student->name,
                        'total_lessons' => 3,'total_missed' => 2,
                        'excused' => 1,
                        'unexcused' => 1,
                    ],
                ],
            ]);
    }

    public function test_grades_returns_only_semester_grades_scoped_for_curator_and_all_for_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $curator = User::factory()->create(['role' => 'curator']);
        $ownGroup = $this->makeGroup($curator->id);
        $foreignGroup = $this->makeGroup();

        $ownStudent = $this->makeStudentInGroup($ownGroup, 'Свой Курсант');
        $foreignStudent = $this->makeStudentInGroup($foreignGroup, 'Чужой Курсант');
        $subject = Subject::factory()->create();

        $ownSemester = Grade::create([
            'student_id' => $ownStudent->id,
            'subject_id' => $subject->id,
            'grade_value' => 5,
            'grade_type' => 'semester',
            'semester' => 1,
            'academic_year' => '2026/2027',
            'entered_by' => $admin->id,
        ]);

        Grade::create([
            'student_id' => $ownStudent->id,
            'subject_id' => $subject->id,
            'grade_value' => 4,
            'grade_type' => 'current',
            'semester' => 1,
            'academic_year' => '2026/2027',
            'entered_by' => $admin->id,
        ]);

        $foreignSemester = Grade::create([
            'student_id' => $foreignStudent->id,
            'subject_id' => $subject->id,
            'grade_value' => 3,
            'grade_type' => 'semester',
            'semester' => 1,
            'academic_year' => '2026/2027',
            'entered_by' => $admin->id,
        ]);

        $curatorResponse = $this->actingAs($curator)
            ->getJson('/api/journal-grades/grades')
            ->assertOk()
            ->assertJsonCount(1, 'grades');

        $this->assertSame([$ownSemester->id], collect($curatorResponse->json('grades'))->pluck('id')->all());

        $adminResponse = $this->actingAs($admin)
            ->getJson('/api/journal-grades/grades')
            ->assertOk()
            ->assertJsonCount(2, 'grades');

        $this->assertSame(
            [$ownSemester->id, $foreignSemester->id],
            collect($adminResponse->json('grades'))->pluck('id')->all()
        );
    }

    public function test_can_update_and_delete_grade_via_api(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $group = $this->makeGroup($curator->id);
        $student = $this->makeStudentInGroup($group);
        $subject = Subject::factory()->create();

        // 1. Выставление оценки
        $this->actingAs($curator)->patchJson('/api/journal-grades/grades', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 5,
        ])->assertOk()->assertJson(['success' => true, 'new_value' => 5]);

        $this->assertDatabaseHas('grades', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 5,
            'grade_type' => 'semester',
        ]);

        // 2. Удаление оценки (grade_value = null)
        $this->actingAs($curator)->patchJson('/api/journal-grades/grades', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => null,
        ])->assertOk()->assertJson(['success' => true, 'deleted' => true]);

        $this->assertDatabaseMissing('grades', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
        ]);
    }

    public function test_curator_cannot_update_grade_for_foreign_student_via_api(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $foreignGroup = $this->makeGroup();
        $student = $this->makeStudentInGroup($foreignGroup);
        $subject = Subject::factory()->create();

        $this->actingAs($curator)->patchJson('/api/journal-grades/grades', ['student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 4,
        ])->assertForbidden();
    }
}