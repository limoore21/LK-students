<?php

namespace Tests\Feature\ExamSchedule\Api;

use App\Models\ExamSchedule\ExamSchedule;
use App\Models\Group;
use App\Models\Room;
use App\Models\Structure\Company;
use App\Models\Structure\Department;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamScheduleApiTest extends TestCase
{
    use RefreshDatabase;

    private array $dict = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->dict = $this->createDictionaries();
    }

    private function createStudyOffice(): User
    {
        return User::factory()->create(['role' => 'study_office']);
    }

    private function createDispatcher(): User
    {
        return User::factory()->create(['role' => 'dispatcher']);
    }

    private function createTeacherUser(): array
    {
        $user = User::factory()->create(['role' => 'teacher']);
        $teacher = Teacher::create([
            'user_id' => $user->id,
            'full_name' => 'Тест Преподаватель ' . uniqid(),
        ]);

        return [$user, $teacher];
    }

    private function createDictionaries(): array
    {
        $dept = Department::create(['name' => 'Отделение-' . uniqid()]);
        $company = Company::create(['department_id' => $dept->id]);
        $group = Group::create(['company_id' => $company->id, 'name' => 'Группа-' . uniqid()]);
        $subject = Subject::create(['name' => 'Предмет-' . uniqid()]);
        $room = Room::create(['number' => 'Каб-' . uniqid()]);
        $teacher = Teacher::create(['full_name' => 'Преподаватель-' . uniqid()]);

        return compact('group', 'subject', 'room', 'teacher');
    }

    private function makeSchedule(array $overrides = []): ExamSchedule
    {
        return ExamSchedule::create(array_merge([
            'type' => 'exam',
            'starts_at' => '2026-12-25 09:00:00',
            'ends_at' => '2026-12-25 09:45:00',
            'format_type' => 'oral',
            'subject_id' => $this->dict['subject']->id,
            'group_id' => $this->dict['group']->id,
            'teacher_id' => $this->dict['teacher']->id,
            'room_id' => $this->dict['room']->id,
            'semester' => 5,
            'is_consultation' => false,
        ], $overrides));
    }

    private function makePayload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'exam',
            'starts_at' => '2026-12-25 09:00',
            'ends_at' => '2026-12-25 09:45',
            'format_type' => 'oral',
            'subject_id' => $this->dict['subject']->id,
            'group_id' => $this->dict['group']->id,
            'teacher_id' => $this->dict['teacher']->id,
            'room_id' => $this->dict['room']->id,
            'semester' => 5,
            'is_consultation' => false,
        ], $overrides);
    }

    public function test_guest_gets_401_on_every_endpoint(): void
    {
        $schedule = $this->makeSchedule();

        $this->getJson('/api/schedules')->assertStatus(401);
        $this->getJson('/api/schedules/meta')->assertStatus(401);
        $this->getJson('/api/schedules/' . $schedule->id)->assertStatus(401);
        $this->postJson('/api/schedules', $this->makePayload())->assertStatus(401);
        $this->putJson('/api/schedules/' . $schedule->id, $this->makePayload())->assertStatus(401);
        $this->patchJson('/api/schedules/' . $schedule->id, $this->makePayload())->assertStatus(401);
        $this->deleteJson('/api/schedules/' . $schedule->id)->assertStatus(401);
    }

    public function test_any_authenticated_role_can_view_list(): void
    {
        $this->makeSchedule();

        foreach (['study_office', 'dispatcher', 'sergeant', 'commander', 'curator'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->getJson('/api/schedules')
                ->assertOk()
                ->assertJsonStructure(['data', 'current_page', 'total', 'per_page']);
        }

        $cadet = User::factory()->create(['role' => 'user']);
        \DB::table('student_profiles')->insert([
            'user_id'  => $cadet->id,
            'group_id' => $this->dict['group']->id,
        ]);
        $this->actingAs($cadet)->getJson('/api/schedules')->assertOk();

        [$teacherUser, $teacher] = $this->createTeacherUser();
        $this->makeSchedule(['teacher_id' => $teacher->id]);
        $this->actingAs($teacherUser)->getJson('/api/schedules')->assertOk();
    }

    public function test_index_returns_formatted_fields(): void
    {
        $this->makeSchedule([
            'type' => 'diff_cert',
            'format_type' => 'written',
        ]);

        $office = $this->createStudyOffice();

        $response = $this->actingAs($office)
            ->getJson('/api/schedules')
            ->assertOk();

        $row = $response->json('data.0');

        $this->assertSame('diff_cert', $row['type']);
        $this->assertSame('Диф. зачёт', $row['type_label']);
        $this->assertSame('written', $row['format_type']);
        $this->assertSame('Письменный', $row['format_label']);
        $this->assertSame('25.12.2026 09:00', $row['starts_at_formatted']);
        $this->assertSame('25.12.2026 09:45', $row['ends_at_formatted']);
        $this->assertSame('Нет', $row['consultation_label']);
        $this->assertFalse($row['is_consultation']);
    }

    public function test_index_returns_consultation_type_label(): void
    {
        $this->makeSchedule([
            'type' => 'exam',
            'is_consultation' => true,
        ]);

        $office = $this->createStudyOffice();

        $response = $this->actingAs($office)
            ->getJson('/api/schedules?is_consultation=1')
            ->assertOk();

        $row = $response->json('data.0');
        $this->assertSame('Консультация', $row['type_label']);
        $this->assertTrue($row['is_consultation']);
    }

    public function test_show_returns_record_with_relations(): void
    {
        $schedule = $this->makeSchedule();
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->getJson('/api/schedules/' . $schedule->id)
            ->assertOk()
            ->assertJsonStructure([
                'id', 'type', 'type_label', 'format_label',
                'starts_at_formatted', 'ends_at_formatted',
                'subject' => ['id', 'name'],
                'group' => ['id', 'name'],
                'teacher' => ['id', 'full_name'],
                'room' => ['id', 'number'],
            ]);
    }

    public function test_show_returns_404_for_missing_record(): void
    {
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->getJson('/api/schedules/999999')
            ->assertStatus(404);
    }

    public function test_meta_returns_dictionaries_and_labels(): void
    {
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->getJson('/api/schedules/meta')
            ->assertOk()
            ->assertJsonStructure([
                'subjects', 'groups', 'teachers', 'rooms',
                'type_labels', 'format_labels',
            ])
            ->assertJsonPath('type_labels.exam', 'Экзамен')
            ->assertJsonPath('type_labels.diff_cert', 'Диф. зачёт')
            ->assertJsonPath('format_labels.oral', 'Устный');
    }

    public function test_study_office_creates_exam(): void
    {
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->postJson('/api/schedules', $this->makePayload())
            ->assertStatus(201)
            ->assertJsonStructure(['message', 'data' => ['id', 'type_label']]);

        $this->assertDatabaseHas('exam_schedules', [
            'type' => 'exam',
            'is_consultation' => 0,
            'semester' => 5,
        ]);
    }

    public function test_dispatcher_creates_exam(): void
    {
        $dispatcher = $this->createDispatcher();

        $this->actingAs($dispatcher)
            ->postJson('/api/schedules', $this->makePayload())
            ->assertStatus(201);

        $this->assertDatabaseHas('exam_schedules', [
            'type' => 'exam',
            'semester' => 5,
        ]);
    }

    public function test_study_office_creates_diff_cert_and_consultation(): void
    {
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->postJson('/api/schedules', $this->makePayload(['type' => 'diff_cert']))
            ->assertStatus(201);

        $this->actingAs($office)
            ->postJson('/api/schedules', $this->makePayload([
                'is_consultation' => true,
                'starts_at' => '2026-12-26 10:00',
                'ends_at' => '2026-12-26 10:45',
            ]))
            ->assertStatus(201);

        $this->assertDatabaseHas('exam_schedules', ['type' => 'diff_cert', 'is_consultation' => 0]);
        $this->assertDatabaseHas('exam_schedules', ['is_consultation' => 1]);
    }

    public function test_teacher_can_create_consultation(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $this->actingAs($teacherUser)
            ->postJson('/api/schedules', $this->makePayload([
                'type' => 'exam',
                'is_consultation' => true,
                'teacher_id' => $this->dict['teacher']->id,
            ]))
            ->assertStatus(201);

        $this->assertDatabaseHas('exam_schedules', [
            'type' => 'exam',
            'is_consultation' => 1,
            'teacher_id' => $teacher->id,
        ]);
    }

    public function test_teacher_can_create_diff_cert_consultation(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $this->actingAs($teacherUser)
            ->postJson('/api/schedules', $this->makePayload([
                'type' => 'diff_cert',
                'is_consultation' => true,
            ]))
            ->assertStatus(201);

        $this->assertDatabaseHas('exam_schedules', [
            'type' => 'diff_cert',
            'is_consultation' => 1,
            'teacher_id' => $teacher->id,
        ]);
    }

    public function test_non_privileged_role_cannot_create(): void
    {
        foreach (['user', 'sergeant', 'curator', 'commander'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->postJson('/api/schedules', $this->makePayload())
                ->assertStatus(403);
        }
    }

    public function test_store_validation_errors(): void
    {
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->postJson('/api/schedules', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'type', 'starts_at', 'ends_at', 'format_type',
                'subject_id', 'group_id', 'teacher_id', 'room_id', 'semester',
            ]);
    }

    public function test_store_rejects_ends_at_before_starts_at(): void
    {
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->postJson('/api/schedules', $this->makePayload([
                'starts_at' => '2026-12-25 10:00',
                'ends_at' => '2026-12-25 09:00',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('ends_at');
    }

    public function test_store_rejects_nonexistent_foreign_keys(): void
    {
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->postJson('/api/schedules', $this->makePayload([
                'subject_id' => 999999,
                'group_id' => 999999,
                'teacher_id' => 999999,
                'room_id' => 999999,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['subject_id', 'group_id', 'teacher_id', 'room_id']);
    }

    public function test_store_rejects_invalid_enums_and_semester(): void
    {
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->postJson('/api/schedules', $this->makePayload([
                'type' => 'invalid',
                'format_type' => 'online',
                'semester' => 99,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type', 'format_type', 'semester']);
    }

    public function test_study_office_can_update_any_record(): void
    {
        $schedule = $this->makeSchedule();
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->putJson('/api/schedules/' . $schedule->id, $this->makePayload([
                'semester' => 6,
                'room_id' => $this->dict['room']->id,
            ]))
            ->assertOk()
            ->assertJsonStructure(['message', 'data']);

        $this->assertDatabaseHas('exam_schedules', [
            'id' => $schedule->id,
            'semester' => 6,
        ]);
    }

    public function test_dispatcher_can_update_any_record(): void
    {
        $schedule = $this->makeSchedule();
        $dispatcher = $this->createDispatcher();

        $this->actingAs($dispatcher)
            ->putJson('/api/schedules/' . $schedule->id, $this->makePayload([
                'semester' => 7,
            ]))
            ->assertOk();

        $this->assertDatabaseHas('exam_schedules', [
            'id' => $schedule->id,
            'semester' => 7,
        ]);
    }

    public function test_teacher_can_update_own_record(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $schedule = $this->makeSchedule([
            'type' => 'exam',
            'teacher_id' => $teacher->id,
            'is_consultation' => true,
        ]);

        $this->actingAs($teacherUser)
            ->putJson('/api/schedules/' . $schedule->id, $this->makePayload([
                'type' => 'exam',
                'teacher_id' => $teacher->id,
                'is_consultation' => true,
                'semester' => 7,
            ]))
            ->assertOk();

        $this->assertDatabaseHas('exam_schedules', [
            'id' => $schedule->id,
            'semester' => 7,
            'type' => 'exam',
            'is_consultation' => 1,
        ]);
    }

    public function test_teacher_can_update_own_non_consultation(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $schedule = $this->makeSchedule([
            'type' => 'exam',
            'teacher_id' => $teacher->id,
            'is_consultation' => false,
        ]);

        $this->actingAs($teacherUser)
            ->putJson('/api/schedules/' . $schedule->id, $this->makePayload([
                'type' => 'exam',
                'teacher_id' => $teacher->id,
                'semester' => 9,
            ]))
            ->assertOk();

        $this->assertDatabaseHas('exam_schedules', [
            'id' => $schedule->id,
            'semester' => 9,
        ]);
    }

    public function test_teacher_can_update_own_diff_cert_consultation(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $schedule = $this->makeSchedule([
            'type' => 'diff_cert',
            'teacher_id' => $teacher->id,
            'is_consultation' => true,
        ]);

        $this->actingAs($teacherUser)
            ->putJson('/api/schedules/' . $schedule->id, $this->makePayload([
                'type' => 'diff_cert',
                'teacher_id' => $teacher->id,
                'is_consultation' => true,
                'semester' => 8,
            ]))
            ->assertOk();

        $this->assertDatabaseHas('exam_schedules', [
            'id' => $schedule->id,
            'semester' => 8,
            'type' => 'diff_cert',
            'is_consultation' => 1,
        ]);
    }

    public function test_teacher_cannot_update_foreign_record(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $foreign = $this->makeSchedule([
            'type' => 'exam',
            'teacher_id' => $this->dict['teacher']->id,
            'is_consultation' => true,
        ]);

        $this->actingAs($teacherUser)
            ->putJson('/api/schedules/' . $foreign->id, $this->makePayload([
                'type' => 'exam',
                'teacher_id' => $this->dict['teacher']->id,
                'is_consultation' => true,
            ]))
            ->assertStatus(403);
    }

    public function test_patch_updates_partial(): void
    {
        $schedule = $this->makeSchedule();
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->patchJson('/api/schedules/' . $schedule->id, $this->makePayload(['semester' => 8]))
            ->assertOk();

        $this->assertDatabaseHas('exam_schedules', [
            'id' => $schedule->id,
            'semester' => 8,
        ]);
    }

    public function test_update_returns_404_for_missing_record(): void
    {
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->putJson('/api/schedules/999999', $this->makePayload())
            ->assertStatus(404);
    }

    public function test_study_office_can_delete_any(): void
    {
        $schedule = $this->makeSchedule();
        $office = $this->createStudyOffice();

        $this->actingAs($office)
            ->deleteJson('/api/schedules/' . $schedule->id)
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseMissing('exam_schedules', ['id' => $schedule->id]);
    }

    public function test_dispatcher_can_delete_any(): void
    {
        $schedule = $this->makeSchedule();
        $dispatcher = $this->createDispatcher();

        $this->actingAs($dispatcher)
            ->deleteJson('/api/schedules/' . $schedule->id)
            ->assertOk();

        $this->assertDatabaseMissing('exam_schedules', ['id' => $schedule->id]);
    }

    public function test_teacher_can_delete_own_consultation(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $own = $this->makeSchedule([
            'type' => 'exam',
            'teacher_id' => $teacher->id,
            'is_consultation' => true,
        ]);

        $this->actingAs($teacherUser)
            ->deleteJson('/api/schedules/' . $own->id)
            ->assertOk();

        $this->assertDatabaseMissing('exam_schedules', ['id' => $own->id]);
    }

    public function test_teacher_cannot_delete_own_exam(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $own = $this->makeSchedule([
            'type' => 'exam',
            'teacher_id' => $teacher->id,
            'is_consultation' => false,
        ]);

        $this->actingAs($teacherUser)
            ->deleteJson('/api/schedules/' . $own->id)
            ->assertStatus(403);

        $this->assertDatabaseHas('exam_schedules', ['id' => $own->id]);
    }

    public function test_teacher_cannot_delete_foreign_consultation(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $foreign = $this->makeSchedule([
            'type' => 'exam',
            'teacher_id' => $this->dict['teacher']->id,
            'is_consultation' => true,
        ]);

        $this->actingAs($teacherUser)
            ->deleteJson('/api/schedules/' . $foreign->id)
            ->assertStatus(403);

        $this->assertDatabaseHas('exam_schedules', ['id' => $foreign->id]);
    }

    public function test_non_privileged_role_cannot_delete(): void
    {
        $schedule = $this->makeSchedule();

        foreach (['user', 'sergeant', 'curator', 'commander', 'teacher'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->deleteJson('/api/schedules/' . $schedule->id)
                ->assertStatus(403);
        }
    }

    public function test_is_consultation_filter(): void
    {
        $office = $this->createStudyOffice();

        $this->makeSchedule(['is_consultation' => false]);
        $this->makeSchedule(['type' => 'diff_cert', 'is_consultation' => false]);
        $this->makeSchedule([
            'is_consultation' => true,
            'starts_at' => '2026-12-26 10:00',
            'ends_at' => '2026-12-26 10:45',
        ]);

        $this->actingAs($office)
            ->getJson('/api/schedules?is_consultation=0')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($office)
            ->getJson('/api/schedules?is_consultation=1')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_tab_consultations_filter(): void
    {
        $office = $this->createStudyOffice();

        $this->makeSchedule(['is_consultation' => false]);
        $this->makeSchedule(['is_consultation' => true]);

        $this->actingAs($office)
            ->getJson('/api/schedules?tab=consultations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_consultation', true);
    }

    public function test_type_filter(): void
    {
        $office = $this->createStudyOffice();

        $this->makeSchedule(['type' => 'exam']);
        $this->makeSchedule(['type' => 'diff_cert']);

        $this->actingAs($office)
            ->getJson('/api/schedules?type=diff_cert')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'diff_cert');
    }

    public function test_semester_filter_and_non_numeric_value(): void
    {
        $office = $this->createStudyOffice();

        $this->makeSchedule(['semester' => 5]);
        $this->makeSchedule(['semester' => 6]);

        $this->actingAs($office)
            ->getJson('/api/schedules?semester=5')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($office)
            ->getJson('/api/schedules?semester=' . urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_per_page_is_clamped(): void
    {
        $office = $this->createStudyOffice();

        for ($i = 0; $i < 3; $i++) {
            $this->makeSchedule([
                'starts_at' => '2026-12-' . (20 + $i) . ' 09:00:00',
                'ends_at' => '2026-12-' . (20 + $i) . ' 09:45:00',
            ]);
        }

        $this->actingAs($office)
            ->getJson('/api/schedules?per_page=2')
            ->assertOk()
            ->assertJsonPath('per_page', 2)
            ->assertJsonCount(2, 'data');

        $this->actingAs($office)
            ->getJson('/api/schedules?per_page=9999')
            ->assertOk()
            ->assertJsonPath('per_page', 100);
    }

    public function test_user_sees_all_groups(): void
    {
        $this->makeSchedule(['group_id' => $this->dict['group']->id]);

        $otherGroup = Group::create([
            'company_id' => $this->dict['group']->company_id,
            'name' => 'Другая-' . uniqid(),
        ]);
        $this->makeSchedule(['group_id' => $otherGroup->id]);

        $cadet = User::factory()->create(['role' => 'user']);
        \DB::table('student_profiles')->insert([
            'user_id' => $cadet->id,
            'group_id' => $this->dict['group']->id,
        ]);

        $response = $this->actingAs($cadet)->getJson('/api/schedules')->assertOk();

        $this->assertSame(2, $response->json('total'));
    }

    public function test_curator_sees_only_own_groups(): void
    {
        $this->makeSchedule(['group_id' => $this->dict['group']->id]);

        $otherGroup = Group::create([
            'company_id' => $this->dict['group']->company_id,
            'name' => 'Другая-' . uniqid(),
        ]);
        $this->makeSchedule(['group_id' => $otherGroup->id]);

        $curator = User::factory()->create(['role' => 'curator']);
        $this->dict['group']->update(['curator_id' => $curator->id]);

        $response = $this->actingAs($curator)->getJson('/api/schedules')->assertOk();

        $this->assertSame(1, $response->json('total'));
        $this->assertSame($this->dict['group']->id, $response->json('data.0.group_id'));
    }

    public function test_teacher_sees_only_own_records(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherUser();

        $this->makeSchedule([
            'teacher_id' => $teacher->id,
            'is_consultation' => false,
            'starts_at' => '2026-12-25 09:00:00',
            'ends_at' => '2026-12-25 09:45:00',
        ]);
        $this->makeSchedule([
            'teacher_id' => $teacher->id,
            'is_consultation' => true,
            'starts_at' => '2026-12-26 09:00:00',
            'ends_at' => '2026-12-26 09:45:00',
        ]);
        $this->makeSchedule([
            'teacher_id' => $this->dict['teacher']->id,
            'is_consultation' => true,
        ]);

        $response = $this->actingAs($teacherUser)->getJson('/api/schedules')->assertOk();

        $this->assertSame(2, $response->json('total'));

        foreach ($response->json('data') as $row) {
            $this->assertSame($teacher->id, (int) $row['teacher_id']);
        }
    }

    public function test_user_can_filter_by_group(): void
    {
        $this->makeSchedule(['group_id' => $this->dict['group']->id]);

        $otherGroup = Group::create([
            'company_id' => $this->dict['group']->company_id,
            'name' => 'Другая-' . uniqid(),
        ]);
        $this->makeSchedule(['group_id' => $otherGroup->id]);

        $cadet = User::factory()->create(['role' => 'user']);
        \DB::table('student_profiles')->insert([
            'user_id' => $cadet->id,
            'group_id' => $this->dict['group']->id,
        ]);

        $response = $this->actingAs($cadet)
            ->getJson('/api/schedules?group_id=' . $otherGroup->id)
            ->assertOk();

        $this->assertSame(1, $response->json('total'));
        $this->assertSame($otherGroup->id, $response->json('data.0.group_id'));
    }

    public function test_sergeant_sees_all_groups(): void
    {
        $this->makeSchedule(['group_id' => $this->dict['group']->id]);

        $otherGroup = Group::create([
            'company_id' => $this->dict['group']->company_id,
            'name' => 'Другая-' . uniqid(),
        ]);
        $this->makeSchedule(['group_id' => $otherGroup->id]);

        $sergeant = User::factory()->create(['role' => 'sergeant']);

        $response = $this->actingAs($sergeant)->getJson('/api/schedules')->assertOk();

        $this->assertSame(2, $response->json('total'));
    }

    public function test_sergeant_can_filter_by_group(): void
    {
        $this->makeSchedule(['group_id' => $this->dict['group']->id]);

        $otherGroup = Group::create([
            'company_id' => $this->dict['group']->company_id,
            'name' => 'Другая-' . uniqid(),
        ]);
        $this->makeSchedule(['group_id' => $otherGroup->id]);

        $sergeant = User::factory()->create(['role' => 'sergeant']);

        $response = $this->actingAs($sergeant)
            ->getJson('/api/schedules?group_id=' . $this->dict['group']->id)
            ->assertOk();

        $this->assertSame(1, $response->json('total'));
        $this->assertSame($this->dict['group']->id, $response->json('data.0.group_id'));
    }

    public function test_semester_filter_rejects_values_above_ten(): void
    {
        $office = $this->createStudyOffice();

        $this->makeSchedule(['semester' => 10]);
        $this->makeSchedule(['semester' => 5]);

        $this->actingAs($office)
            ->getJson('/api/schedules?semester=10')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($office)
            ->getJson('/api/schedules?semester=11')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_store_rejects_room_time_conflict(): void
    {
        $office = $this->createStudyOffice();

        $this->makeSchedule([
            'room_id' => $this->dict['room']->id,
            'starts_at' => '2026-12-25 09:00:00',
            'ends_at' => '2026-12-25 09:45:00',
        ]);

        $this->actingAs($office)
            ->postJson('/api/schedules', $this->makePayload([
                'room_id' => $this->dict['room']->id,
                'starts_at' => '2026-12-25 09:15',
                'ends_at' => '2026-12-25 10:00',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('room_id');
    }

    public function test_store_allows_different_room_or_time(): void
    {
        $office = $this->createStudyOffice();

        $this->makeSchedule([
            'room_id' => $this->dict['room']->id,
            'starts_at' => '2026-12-25 09:00:00',
            'ends_at' => '2026-12-25 09:45:00',
        ]);

        $this->actingAs($office)
            ->postJson('/api/schedules', $this->makePayload([
                'room_id' => $this->dict['room']->id,
                'starts_at' => '2026-12-25 10:00',
                'ends_at' => '2026-12-25 10:45',
            ]))
            ->assertStatus(201);
    }

    public function test_update_allows_same_record_without_conflict(): void
    {
        $office = $this->createStudyOffice();
        $schedule = $this->makeSchedule([
            'room_id' => $this->dict['room']->id,
            'starts_at' => '2026-12-25 09:00:00',
            'ends_at' => '2026-12-25 09:45:00',
        ]);

        $this->actingAs($office)
            ->putJson('/api/schedules/' . $schedule->id, $this->makePayload([
                'room_id' => $this->dict['room']->id,
                'starts_at' => '2026-12-25 09:00',
                'ends_at' => '2026-12-25 09:45',
                'semester' => 7,
            ]))
            ->assertOk();
    }
}
