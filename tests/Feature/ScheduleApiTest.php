<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Room;
use App\Models\Schedule\ScheduleLesson;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScheduleApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeGroup(string $name): Group
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение API',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Group::create([
            'name' => $name,
            'company_id' => $companyId,
            'course' => 3,
        ]);
    }

    private function makeCadet(Group $group): User
    {
        $cadet = User::factory()->create(['role' => 'user']);

        StudentProfile::create([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'subgroup' => 0,
        ]);

        return $cadet;
    }

    public function test_schedule_api_requires_an_authenticated_session(): void
    {
        $this->get('/api/v1/schedule')
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_curator_api_defaults_to_an_allowed_view(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);

        $this->actingAs($curator)
            ->getJson('/api/v1/schedule')
            ->assertOk()
            ->assertJsonPath('meta.view', 'two-weeks');

        $this->actingAs($curator)
            ->getJson('/api/v1/schedule?view=today')
            ->assertForbidden();
    }

    public function test_cadet_api_response_contains_only_the_cadets_group(): void
    {
        $ownGroup = $this->makeGroup('ИС-31');
        $otherGroup = $this->makeGroup('ИС-32');
        $cadet = $this->makeCadet($ownGroup);
        $subject = Subject::create(['name' => 'Базы данных']);
        $date = now()->toDateString();

        $ownLesson = ScheduleLesson::create([
            'group_id' => $ownGroup->id,
            'date' => $date,
            'pair_number' => 1,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);
        ScheduleLesson::create([
            'group_id' => $otherGroup->id,
            'date' => $date,
            'pair_number' => 2,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $this->actingAs($cadet)
            ->getJson('/api/v1/schedule?view=today')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownLesson->id)
            ->assertJsonPath('data.0.group.id', $ownGroup->id)
            ->assertJsonPath('meta.view', 'today');
    }

    public function test_cadet_cannot_request_another_group_or_an_unavailable_view(): void
    {
        $ownGroup = $this->makeGroup('ИС-31');
        $otherGroup = $this->makeGroup('ИС-32');
        $cadet = $this->makeCadet($ownGroup);

        $this->actingAs($cadet)
            ->getJson('/api/v1/schedule?group_id='.$otherGroup->id)
            ->assertForbidden();

        $this->actingAs($cadet)
            ->getJson('/api/v1/schedule?view=two-weeks')
            ->assertForbidden();
    }

    public function test_manager_can_create_update_and_delete_a_lesson_through_the_api(): void
    {
        $group = $this->makeGroup('ИС-31');
        $office = User::factory()->create(['role' => 'study_office']);
        $subject = Subject::create(['name' => 'Алгебра']);
        $date = now()->addWeek()->toDateString();

        $created = $this->actingAs($office)
            ->postJson('/api/v1/schedule/lessons', [
                'group_id' => $group->id,
                'date' => $date,
                'pair_number' => 1,
                'subject_id' => $subject->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.group.id', $group->id)
            ->assertJsonPath('data.subject.name', 'Алгебра');

        $lessonId = $created->json('data.id');

        $this->actingAs($office)
            ->getJson('/api/v1/schedule/lessons/'.$lessonId)
            ->assertOk()
            ->assertJsonPath('data.id', $lessonId);

        $this->actingAs($office)
            ->patchJson('/api/v1/schedule/lessons/'.$lessonId, ['pair_number' => 2])
            ->assertOk()
            ->assertJsonPath('data.pair_number', 2);

        $this->actingAs($office)
            ->deleteJson('/api/v1/schedule/lessons/'.$lessonId)
            ->assertNoContent();

        $this->assertDatabaseMissing('schedule_lessons', ['id' => $lessonId]);
    }

    public function test_cadets_cannot_read_management_directory_or_lesson_list(): void
    {
        $group = $this->makeGroup('ИС-31');
        $cadet = $this->makeCadet($group);

        $this->actingAs($cadet)
            ->getJson('/api/v1/schedule/directory')
            ->assertForbidden();

        $this->actingAs($cadet)
            ->getJson('/api/v1/schedule/lessons')
            ->assertForbidden();
    }

    public function test_study_office_can_read_directory_and_management_lesson_list(): void
    {
        $group = $this->makeGroup('ИС-31');
        $office = User::factory()->create(['role' => 'study_office']);
        $subject = Subject::create(['name' => 'Физика']);
        $lesson = ScheduleLesson::create([
            'group_id' => $group->id,
            'date' => now()->toDateString(),
            'pair_number' => 1,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $this->actingAs($office)
            ->getJson('/api/v1/schedule/directory')
            ->assertOk()
            ->assertJsonPath('data.groups.0.id', $group->id)
            ->assertJsonPath('data.subjects.0.name', 'Физика');

        $this->actingAs($office)
            ->getJson('/api/v1/schedule/lessons?date='.now()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $lesson->id)
            ->assertJsonPath('meta.unassigned_count', 1);
    }

    public function test_manager_can_assign_a_room_through_the_api(): void
    {
        $group = $this->makeGroup('ИС-31');
        $office = User::factory()->create(['role' => 'study_office']);
        $room = Room::create(['number' => '215']);
        $subject = Subject::create(['name' => 'Базы данных']);
        $lesson = ScheduleLesson::create([
            'group_id' => $group->id,
            'date' => now()->toDateString(),
            'pair_number' => 1,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $this->actingAs($office)
            ->postJson('/api/v1/schedule/rooms/assign', [
                'rooms' => [$lesson->id => $room->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.updated_lessons', 1);

        $this->assertDatabaseHas('schedule_lessons', [
            'id' => $lesson->id,
            'room_id' => $room->id,
        ]);
    }

    public function test_import_api_returns_a_json_summary(): void
    {
        $this->makeGroup('ИС-31');
        $office = User::factory()->create(['role' => 'study_office']);
        $date = now()->addWeek()->toDateString();
        $csv = implode("\n", [
            'Дата,Номер пары,Предмет,Преподаватель,Кабинет,Группа',
            "{$date},1,Математика,Смирнов А.В.,,ИС-31",
        ]);

        $this->actingAs($office)
            ->withHeader('Accept', 'application/json')
            ->post('/api/v1/schedule/import', [
                'file' => UploadedFile::fake()->createWithContent('schedule.csv', $csv),
                'replace' => '1',
            ])
            ->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.created', 1);

        $this->assertDatabaseCount('schedule_lessons', 1);
    }

    public function test_schedule_api_returns_json_validation_errors_for_conflicts(): void
    {
        $groupOne = $this->makeGroup('ИС-31');
        $groupTwo = $this->makeGroup('ИС-32');
        $office = User::factory()->create(['role' => 'study_office']);
        $subject = Subject::create(['name' => 'Физика']);
        $teacher = Teacher::create(['full_name' => 'Иванов И.И.']);
        $date = now()->addWeek()->toDateString();

        ScheduleLesson::create([
            'group_id' => $groupOne->id,
            'date' => $date,
            'pair_number' => 1,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'source' => 'manual',
        ]);

        $this->actingAs($office)
            ->postJson('/api/v1/schedule/lessons', [
                'group_id' => $groupTwo->id,
                'date' => $date,
                'pair_number' => 1,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('teacher_id');

        $this->assertDatabaseCount('schedule_lessons', 1);
    }
}
