<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Room;
use App\Models\Schedule\ScheduleLesson;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Schedule\ScheduleService;
use App\Services\Schedule\ScheduleWriteLockService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StudyScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function makeGroup(string $name = 'ИС-31', ?int $curatorId = null): Group
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение 1',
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
            'curator_id' => $curatorId,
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

    /**
     * Проверка наличия занятия по дате.
     *
     * assertDatabaseHas со строкой 'ГГГГ-ММ-ДД' не работает: в колонке date
     * лежит 'ГГГГ-ММ-ДД 00:00:00'. Поэтому ищем через whereDate.
     */
    private function assertLessonExists(int $groupId, string $date, int $pairNumber): void
    {
        $found = ScheduleLesson::query()
            ->where('group_id', $groupId)
            ->whereDate('date', $date)
            ->where('pair_number', $pairNumber)
            ->exists();

        $this->assertTrue($found, "Не найдено занятие: группа {$groupId}, {$date}, пара {$pairNumber}.");
    }

    private function assertLessonMissing(int $groupId, string $date, int $pairNumber): void
    {
        $found = ScheduleLesson::query()
            ->where('group_id', $groupId)
            ->whereDate('date', $date)
            ->where('pair_number', $pairNumber)
            ->exists();

        $this->assertFalse($found, "Лишнее занятие: группа {$groupId}, {$date}, пара {$pairNumber}.");
    }

    private function csvFile(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('raspisanie.csv', $content);
    }

    /**
     * Вносит конкурентное изменение на границе блокировки, как если бы другой запрос
     * завершился, пока текущий ожидал блокировку. SQLite блокирует запись всей БД,
     * а тест работает с одним соединением, поэтому чередование задаётся детерминированно.
     */
    private function simulateScheduleLockWait(callable $onAcquire): void
    {
        $transactionLevel = DB::connection()->transactionLevel();
        $callback = Closure::fromCallable($onAcquire);
        $writeLock = new class($callback, $transactionLevel) extends ScheduleWriteLockService
        {
            public function __construct(
                private readonly Closure $onAcquire,
                private readonly int $initialTransactionLevel,
            ) {
            }

            public function acquire(): void
            {
                parent::acquire();

                if (DB::connection()->transactionLevel() <= $this->initialTransactionLevel) {
                    throw new \LogicException('Schedule mutation did not open its transaction before locking.');
                }

                ($this->onAcquire)();
            }
        };

        $this->app->instance(ScheduleWriteLockService::class, $writeLock);
    }

    public function test_schedule_group_directory_contains_only_groups_visible_to_user(): void
    {
        $visibleGroup = $this->makeGroup('ИС-31');
        $this->makeGroup('ИС-32');
        $cadet = $this->makeCadet($visibleGroup);

        $groups = app(ScheduleService::class)->groupsVisibleTo($cadet);

        $this->assertSame([$visibleGroup->id], $groups->modelKeys());
    }

    public function test_full_schedule_directory_is_restricted_to_managers(): void
    {
        $group = $this->makeGroup();
        $cadet = $this->makeCadet($group);

        $this->expectException(AuthorizationException::class);

        app(ScheduleService::class)->directory($cadet);
    }

    public function test_cadet_sees_only_today_and_week_views(): void
    {
        $group = $this->makeGroup();
        $cadet = $this->makeCadet($group);

        $response = $this->actingAs($cadet)->get(route('study-schedule.index'));

        $response->assertOk();
        $response->assertSee('На сегодня');
        $response->assertSee('Текущая неделя');
        // Курсанту недоступны режимы «Две недели» и «Отдельный день» —
        // в переключателе остаются только «На сегодня» и «Текущая неделя».
        $response->assertDontSee('view=two-weeks', false);
        $response->assertDontSee('view=day', false);
        $response->assertDontSee('Отдельный день');
        $response->assertDontSee('Панель управления');
    }

    public function test_curator_sees_two_weeks_and_day_views(): void
    {
        $curator = User::factory()->create(['role' => 'curator']);
        $this->makeGroup('ИС-31', $curator->id);

        $response = $this->actingAs($curator)->get(route('study-schedule.index'));

        $response->assertOk();
        $response->assertSee('Две недели');
        $response->assertSee('Отдельный день');
        $response->assertDontSee('Панель управления');
    }

    public function test_cadet_cannot_open_management_panel(): void
    {
        $group = $this->makeGroup();
        $cadet = $this->makeCadet($group);

        $this->actingAs($cadet)
            ->get(route('study-schedule.manage'))
            ->assertForbidden();
    }

    public function test_study_office_can_open_management_panel(): void
    {
        $office = User::factory()->create(['role' => 'study_office']);

        $this->actingAs($office)
            ->get(route('study-schedule.manage'))
            ->assertOk()
            ->assertSee('Импорт расписания');
    }

    public function test_csv_import_creates_lessons_and_reports_summary(): void
    {
        $group = $this->makeGroup('ИС-31');
        $office = User::factory()->create(['role' => 'study_office']);

        $room = Room::create(['number' => '304']);
        $teacherWithRoom = Teacher::create(['full_name' => 'Смирнов А.В.', 'default_room_id' => $room->id]);
        $teacherWithoutRoom = Teacher::create(['full_name' => 'Иванова Е.П.', 'default_room_id' => null]);

        $date = now()->next('Monday')->toDateString();

        $csv = implode("\n", [
            'Дата;Номер пары;Предмет;Преподаватель;Кабинет;Группа',
            "{$date};1;Математика;Смирнов А.В.;;ИС-31",
            "{$date};2;Базы данных;Иванова Е.П.;;ИС-31",
        ]);

        // CSV с точкой с запятой может не распознаться стандартным fgetcsv — используем запятую.
        $csv = str_replace(';', ',', $csv);

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($csv)]);

        $response->assertRedirect(route('study-schedule.manage', ['tab' => 'import']));
        $response->assertSessionHas('import_success');

        $this->assertDatabaseCount('schedule_lessons', 2);
        // Колонка date хранится как «2026-12-14 00:00:00», поэтому сравниваем
        // модель, а не сырую строку в assertDatabaseHas.
        $first = ScheduleLesson::query()
            ->where('group_id', $group->id)
            ->whereDate('date', $date)
            ->where('pair_number', 1)
            ->first();

        $this->assertNotNull($first);
        $this->assertSame($teacherWithRoom->id, $first->teacher_id);
        $this->assertSame($room->id, $first->room_id);

        $second = ScheduleLesson::query()
            ->where('group_id', $group->id)
            ->whereDate('date', $date)
            ->where('pair_number', 2)
            ->first();

        $this->assertNotNull($second);
        $this->assertSame($teacherWithoutRoom->id, $second->teacher_id);
        $this->assertNull($second->room_id);
    }

    public function test_import_reports_row_error_when_group_is_missing(): void
    {
        $this->makeGroup('ИС-31');
        $office = User::factory()->create(['role' => 'study_office']);

        $date = now()->toDateString();

        $csv = implode("\n", [
            'Дата,Номер пары,Предмет,Преподаватель,Кабинет,Группа',
            "{$date},1,Математика,Смирнов А.В.,,",
        ]);

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($csv)]);

        $response->assertSessionHas('import_error');
        $this->assertDatabaseCount('schedule_lessons', 0);

        $errors = session('import_errors');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('№2', $errors[0]);
        $this->assertStringContainsString('Группа', $errors[0]);
    }

    public function test_import_rejects_invalid_date(): void
    {
        $this->makeGroup('ИС-31');
        $office = User::factory()->create(['role' => 'study_office']);

        $csv = implode("\n", [
            'Дата,Номер пары,Предмет,Преподаватель,Кабинет,Группа',
            'не-дата,1,Математика,Смирнов А.В.,,ИС-31',
        ]);

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($csv)]);

        $response->assertSessionHas('import_error');
        $errors = session('import_errors');
        $this->assertStringContainsString('неверный формат даты', $errors[0]);
    }

    public function test_study_office_can_assign_rooms_for_the_day(): void
    {
        $group = $this->makeGroup();
        $office = User::factory()->create(['role' => 'study_office']);

        $room = Room::create(['number' => '215']);
        $teacher = Teacher::create(['full_name' => 'Иванова Е.П.', 'default_room_id' => null]);
        $subject = Subject::create(['name' => 'Базы данных']);

        $lesson = ScheduleLesson::create([
            'group_id' => $group->id,
            'date' => now()->toDateString(),
            'pair_number' => 2,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'room_id' => null,
            'source' => 'manual',
        ]);

        $response = $this->actingAs($office)->post(route('study-schedule.rooms.assign'), [
            'date' => now()->toDateString(),
            'rooms' => [$lesson->id => $room->id],
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('schedule_lessons', [
            'id' => $lesson->id,
            'room_id' => $room->id,
        ]);
        $this->assertDatabaseHas('schedule_change_logs', [
            'lesson_id' => $lesson->id,
            'changed_by' => $office->id,
        ]);
    }

    public function test_room_assignment_rejects_duplicate_room_slots_in_one_batch(): void
    {
        $firstGroup = $this->makeGroup('ИС-31');
        $secondGroup = $this->makeGroup('ИС-32');
        $office = User::factory()->create(['role' => 'study_office']);
        $room = Room::create(['number' => '215']);
        $subject = Subject::create(['name' => 'Базы данных']);
        $date = now()->next('Monday')->toDateString();

        $firstLesson = ScheduleLesson::create([
            'group_id' => $firstGroup->id,
            'date' => $date,
            'pair_number' => 2,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);
        $secondLesson = ScheduleLesson::create([
            'group_id' => $secondGroup->id,
            'date' => $date,
            'pair_number' => 2,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.rooms.assign'), [
                'date' => $date,
                'rooms' => [
                    $firstLesson->id => $room->id,
                    $secondLesson->id => $room->id,
                ],
            ])
            ->assertSessionHasErrors('rooms');

        $this->assertDatabaseHas('schedule_lessons', [
            'id' => $firstLesson->id,
            'room_id' => null,
        ]);
        $this->assertDatabaseHas('schedule_lessons', [
            'id' => $secondLesson->id,
            'room_id' => null,
        ]);
    }

    public function test_room_assignment_rejects_duplicate_existing_slots_in_one_batch(): void
    {
        $firstGroup = $this->makeGroup('ИС-31');
        $secondGroup = $this->makeGroup('ИС-32');
        $office = User::factory()->create(['role' => 'study_office']);
        $room = Room::create(['number' => '216']);
        $subject = Subject::create(['name' => 'Базы данных']);
        $date = now()->next('Monday')->toDateString();

        $firstLesson = ScheduleLesson::create([
            'group_id' => $firstGroup->id,
            'date' => $date,
            'pair_number' => 2,
            'subject_id' => $subject->id,
            'room_id' => $room->id,
            'source' => 'manual',
        ]);
        $secondLesson = ScheduleLesson::create([
            'group_id' => $secondGroup->id,
            'date' => $date,
            'pair_number' => 2,
            'subject_id' => $subject->id,
            'room_id' => $room->id,
            'source' => 'manual',
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.rooms.assign'), [
                'date' => $date,
                'rooms' => [
                    $firstLesson->id => $room->id,
                    $secondLesson->id => $room->id,
                ],
            ])
            ->assertSessionHasErrors('rooms');

        $this->assertDatabaseHas('schedule_lessons', [
            'id' => $firstLesson->id,
            'room_id' => $room->id,
        ]);
        $this->assertDatabaseHas('schedule_lessons', [
            'id' => $secondLesson->id,
            'room_id' => $room->id,
        ]);
    }

    public function test_room_batch_stays_atomic_when_conflict_appears_after_lock_wait(): void
    {
        $firstGroup = $this->makeGroup('ИС-31');
        $secondGroup = $this->makeGroup('ИС-32');
        $occupiedGroup = $this->makeGroup('ИС-33');
        $office = User::factory()->create(['role' => 'study_office']);
        $room = Room::create(['number' => '217']);
        $subject = Subject::create(['name' => 'Базы данных']);
        $date = now()->addWeek()->toDateString();

        $firstLesson = ScheduleLesson::create([
            'group_id' => $firstGroup->id,
            'date' => $date,
            'pair_number' => 1,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);
        $secondLesson = ScheduleLesson::create([
            'group_id' => $secondGroup->id,
            'date' => $date,
            'pair_number' => 2,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $this->simulateScheduleLockWait(function () use ($occupiedGroup, $room, $subject, $date): void {
            ScheduleLesson::create([
                'group_id' => $occupiedGroup->id,
                'date' => $date,
                'pair_number' => 2,
                'subject_id' => $subject->id,
                'room_id' => $room->id,
                'source' => 'manual',
            ]);
        });

        $exception = null;

        try {
            app(ScheduleService::class)->assignRooms($office, [
                $firstLesson->id => $room->id,
                $secondLesson->id => $room->id,
            ]);
        } catch (ValidationException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception, 'Пакет должен повторно проверить занятость перед записью.');
        $this->assertArrayHasKey('room_id', $exception->errors());
        $this->assertDatabaseHas('schedule_lessons', [
            'id' => $firstLesson->id,
            'room_id' => null,
        ]);
        $this->assertDatabaseHas('schedule_lessons', [
            'id' => $secondLesson->id,
            'room_id' => null,
        ]);
        $this->assertDatabaseCount('schedule_change_logs', 0);
    }

    public function test_cadet_sees_assigned_room_in_today_view(): void
    {
        $group = $this->makeGroup();
        $cadet = $this->makeCadet($group);

        $room = Room::create(['number' => '215']);
        $teacher = Teacher::create(['full_name' => 'Иванова Е.П.', 'default_room_id' => null]);
        $subject = Subject::create(['name' => 'Базы данных']);

        ScheduleLesson::create([
            'group_id' => $group->id,
            'date' => now()->toDateString(),
            'pair_number' => 2,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'room_id' => $room->id,
            'source' => 'manual',
        ]);

        $this->actingAs($cadet)
            ->get(route('study-schedule.index'))
            ->assertOk()
            ->assertSee('Базы данных')
            ->assertSee('Каб. 215')
            ->assertSee('назначен на сегодня');
    }

    public function test_manual_lesson_creation_validates_conflicts(): void
    {
        $group = $this->makeGroup();
        $office = User::factory()->create(['role' => 'study_office']);
        $subject = Subject::create(['name' => 'Математика']);

        $payload = [
            'group_id' => $group->id,
            'subgroup' => 0,
            'date' => now()->toDateString(),
            'pair_number' => 1,
            'subject_id' => $subject->id,
        ];

        $this->actingAs($office)->post(route('study-schedule.lessons.store'), $payload)
            ->assertRedirect();

        // Повторная пара у той же группы на ту же дату — ошибка валидации.
        $this->actingAs($office)->post(route('study-schedule.lessons.store'), $payload)
            ->assertSessionHasErrors('pair_number');

        $this->assertDatabaseCount('schedule_lessons', 1);
    }

    public function test_manual_create_rechecks_teacher_availability_after_lock_wait(): void
    {
        $targetGroup = $this->makeGroup('ИС-31');
        $occupiedGroup = $this->makeGroup('ИС-32');
        $office = User::factory()->create(['role' => 'study_office']);
        $teacher = Teacher::create(['full_name' => 'Преподаватель гонки']);
        $subject = Subject::create(['name' => 'Предмет гонки']);
        $date = now()->addWeek()->toDateString();

        // Имитируем изменение, которое стало видимым, пока запрос ожидал общей блокировки.
        $this->simulateScheduleLockWait(function () use ($occupiedGroup, $subject, $teacher, $date): void {
            ScheduleLesson::create([
                'group_id' => $occupiedGroup->id,
                'date' => $date,
                'pair_number' => 1,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'source' => 'manual',
            ]);
        });

        $exception = null;

        try {
            app(ScheduleService::class)->createLesson($office, [
                'group_id' => $targetGroup->id,
                'date' => $date,
                'pair_number' => 1,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
            ]);
        } catch (ValidationException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception, 'Создание должно повторно проверить занятость после получения блокировки.');
        $this->assertArrayHasKey('teacher_id', $exception->errors());
        $this->assertLessonMissing($targetGroup->id, $date, 1);
    }

    public function test_update_rechecks_teacher_availability_after_lock_wait(): void
    {
        $targetGroup = $this->makeGroup('ИС-31');
        $occupiedGroup = $this->makeGroup('ИС-32');
        $office = User::factory()->create(['role' => 'study_office']);
        $teacher = Teacher::create(['full_name' => 'Преподаватель гонки']);
        $subject = Subject::create(['name' => 'Предмет гонки']);
        $date = now()->addWeek()->toDateString();
        $lesson = ScheduleLesson::create([
            'group_id' => $targetGroup->id,
            'date' => $date,
            'pair_number' => 1,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $this->simulateScheduleLockWait(function () use ($occupiedGroup, $subject, $teacher, $date): void {
            ScheduleLesson::create([
                'group_id' => $occupiedGroup->id,
                'date' => $date,
                'pair_number' => 1,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'source' => 'manual',
            ]);
        });

        $exception = null;

        try {
            app(ScheduleService::class)->updateLesson($office, $lesson, ['teacher_id' => $teacher->id]);
        } catch (ValidationException $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception, 'Обновление должно повторно проверить занятость после получения блокировки.');
        $this->assertArrayHasKey('teacher_id', $exception->errors());
        $this->assertDatabaseHas('schedule_lessons', [
            'id' => $lesson->id,
            'teacher_id' => null,
        ]);
    }

    public function test_delete_uses_latest_lesson_state_after_lock_wait(): void
    {
        $group = $this->makeGroup();
        $office = User::factory()->create(['role' => 'study_office']);
        $subject = Subject::create(['name' => 'Предмет гонки']);
        $lesson = ScheduleLesson::create([
            'group_id' => $group->id,
            'date' => now()->addWeek()->toDateString(),
            'pair_number' => 3,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);
        $latestDate = now()->addWeeks(2)->startOfDay();

        $this->simulateScheduleLockWait(function () use ($lesson, $latestDate): void {
            ScheduleLesson::query()->whereKey($lesson->id)->update(['date' => $latestDate]);
        });

        app(ScheduleService::class)->deleteLesson($office, $lesson);

        $this->assertDatabaseMissing('schedule_lessons', ['id' => $lesson->id]);
        $change = DB::table('schedule_change_logs')->where('group_id', $group->id)->first();
        $this->assertNotNull($change);
        $this->assertStringContainsString($latestDate->format('d.m.Y'), $change->change_summary);
    }

    public function test_study_office_can_delete_lesson(): void
    {
        $group = $this->makeGroup();
        $office = User::factory()->create(['role' => 'study_office']);
        $subject = Subject::create(['name' => 'Математика']);

        $lesson = ScheduleLesson::create([
            'group_id' => $group->id,
            'date' => now()->toDateString(),
            'pair_number' => 3,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $this->actingAs($office)
            ->delete(route('study-schedule.lessons.destroy', $lesson))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('schedule_lessons', ['id' => $lesson->id]);
    }

    /**
     * Файл-«сетка»: дни по строкам, группы по столбцам — как в реальных файлах учебной части.
     */
    public function test_grid_file_is_detected_and_imported(): void
    {
        $group = $this->makeGroup('21 ИСП');
        $office = User::factory()->create(['role' => 'study_office']);

        $monday = now()->startOfWeek()->format('d.m.y');
        $tuesday = now()->startOfWeek()->addDay()->format('d.m.y');

        // В ячейке — «Предмет Вид Кабинет Фамилия И. О.», как пишет учебная часть.
        // Вторая пара продолжает понедельник: день и урок не повторяются —
        // так выглядит реальная сетка из Excel.
        $grid = implode("\n", [
            'День;Урок;21 ИСП',
            "Пн {$monday};1 пара;Математика Лекции Б/К Долгая А. А.",
            ";2 пара;Элементы высшей математики Практичес Б/К Долгая А. А.",
            "Вт {$tuesday};1 пара;История Лекции №315Б Шеин А. Н.",
        ]);

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid)]);

        $response->assertSessionHas('import_success');
        $this->assertDatabaseCount('schedule_lessons', 3);

        $this->assertLessonExists($group->id, now()->startOfWeek()->toDateString(), 1);
        $this->assertLessonExists($group->id, now()->startOfWeek()->toDateString(), 2);
        $this->assertLessonExists($group->id, now()->startOfWeek()->addDay()->toDateString(), 1);

        // «Б/К» — это отсутствие кабинета, а не кабинет с названием «Б/К».
        $first = ScheduleLesson::query()
            ->where('group_id', $group->id)
            ->whereDate('date', now()->startOfWeek()->toDateString())
            ->where('pair_number', 1)
            ->first();

        $this->assertNull($first->room_id);

        // Кабинет «№315Б» разобран как 315Б.
        $history = ScheduleLesson::query()
            ->where('group_id', $group->id)
            ->whereDate('date', now()->startOfWeek()->addDay()->toDateString())
            ->where('pair_number', 1)
            ->first();

        $this->assertNotNull($history->room_id);
    }

    /**
     * Два занятия в одной ячейке через перевод строки — это подгруппы 1 и 2.
     */
    public function test_grid_cell_with_two_entries_becomes_subgroups(): void
    {
        $group = $this->makeGroup('21 ИСП');
        $office = User::factory()->create(['role' => 'study_office']);

        $monday = now()->startOfWeek()->format('d.m.y');

        // Ячейка с переводом строки обязана быть в кавычках — иначе CSV
        // разорвёт её на две строки. В файлах учебной части так и есть.
        $grid = implode("\n", [
            'День;Урок;21 ИСП',
            "Пн {$monday};1 пара;\"Иностранный язык Практичес №223И Соловьева А. А.\n"
                ."Иностранный язык Практичес б/к7 Ермагамбетова А. С.\"",
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid)])
            ->assertSessionHas('import_success');

        $lessons = ScheduleLesson::query()->where('group_id', $group->id)->orderBy('subgroup')->get();

        $this->assertCount(2, $lessons);
        $this->assertSame([1, 2], $lessons->pluck('subgroup')->all());
        $this->assertNotNull($lessons[0]->room_id);
        $this->assertNull($lessons[1]->room_id);
    }

    /**
     * Импорт с заменой удаляет занятия, которых в файле нет.
     */
    public function test_import_replaces_stale_lessons_on_the_same_dates(): void
    {
        $group = $this->makeGroup('21 ИСП');
        $office = User::factory()->create(['role' => 'study_office']);

        $subject = Subject::create(['name' => 'Старый предмет']);

        $date = now()->startOfWeek();

        // Занятие, которого не будет в файле.
        ScheduleLesson::create([
            'group_id' => $group->id,
            'date' => $date->toDateString(),
            'pair_number' => 4,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $csv = implode("\n", [
            'Дата;Номер пары;Предмет;Преподаватель;Кабинет;Группа',
            $date->format('d.m.Y').';1;Математика;Смирнов А. В.;;21 ИСП',
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($csv), 'replace' => '1'])
            ->assertSessionHas('import_success');

        // Четвёртая пара исчезла, первая появилась.
        $this->assertLessonMissing($group->id, $date->toDateString(), 4);
        $this->assertLessonExists($group->id, $date->toDateString(), 1);
    }

    /**
     * Без галочки «заменить» старое занятие остаётся.
     */
    public function test_import_without_replace_keeps_stale_lessons(): void
    {
        $group = $this->makeGroup('21 ИСП');
        $office = User::factory()->create(['role' => 'study_office']);

        $subject = Subject::create(['name' => 'Старый предмет']);
        $date = now()->startOfWeek();

        ScheduleLesson::create([
            'group_id' => $group->id,
            'date' => $date->toDateString(),
            'pair_number' => 4,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $csv = implode("\n", [
            'Дата;Номер пары;Предмет;Преподаватель;Кабинет;Группа',
            $date->format('d.m.Y').';1;Математика;Смирнов А. В.;;21 ИСП',
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($csv), 'replace' => '0'])
            ->assertSessionHas('import_success');

        $this->assertDatabaseHas('schedule_lessons', [
            'group_id' => $group->id,
            'pair_number' => 4,
        ]);
    }

    /**
     * Замена не должна трогать группы, которых нет в файле.
     */
    public function test_import_does_not_remove_lessons_of_other_groups(): void
    {
        $group = $this->makeGroup('21 ИСП');
        $other = $this->makeGroup('22 ММ');
        $office = User::factory()->create(['role' => 'study_office']);

        $subject = Subject::create(['name' => 'Математика']);
        $date = now()->startOfWeek();

        $foreign = ScheduleLesson::create([
            'group_id' => $other->id,
            'date' => $date->toDateString(),
            'pair_number' => 3,
            'subject_id' => $subject->id,
            'source' => 'manual',
        ]);

        $csv = implode("\n", [
            'Дата;Номер пары;Предмет;Преподаватель;Кабинет;Группа',
            $date->format('d.m.Y').';1;Математика;Смирнов А. В.;;21 ИСП',
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($csv), 'replace' => '1'])
            ->assertSessionHas('import_success');

        $this->assertDatabaseHas('schedule_lessons', ['id' => $foreign->id]);
    }

    /**
     * Группа из файла, которой нет в системе, — понятная ошибка, а не тихий пропуск.
     */
    public function test_grid_reports_missing_groups_by_name(): void
    {
        $this->makeGroup('21 ИСП');
        $office = User::factory()->create(['role' => 'study_office']);

        $monday = now()->startOfWeek()->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;21 ИСП;99 ХХ',
            "Пн {$monday};1 пара;Математика Лекции Б/К Долгая А. А.;История Лекции Б/К Шеин А. Н.",
        ]);

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid)]);

        $response->assertSessionHas('import_error');

        $errors = session('import_errors');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('99 ХХ', $errors[0]);

        $this->assertDatabaseCount('schedule_lessons', 0);
    }

    /**
     * Без галочки «создать группы» импорт честно отказывает и перечисляет их.
     */
    public function test_missing_groups_are_reported_without_creating(): void
    {
        $office = User::factory()->create(['role' => 'study_office']);
        $monday = now()->startOfWeek()->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;11 ММ;21 ИСП',
            "Пн {$monday};1 пара;Математика Лекции Б/К Долгая А. А.;История Лекции Б/К Шеин А. Н.",
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid)])
            ->assertSessionHas('import_error');

        $this->assertSame(0, Group::query()->count());
    }

    /**
     * С галочкой группы создаются, курс считается из названия, импорт проходит.
     */
    public function test_missing_groups_are_created_on_request(): void
    {
        $office = User::factory()->create(['role' => 'study_office']);
        $monday = now()->startOfWeek()->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;11 ММ;21 ИСП',
            "Пн {$monday};1 пара;Математика Лекции Б/К Долгая А. А.;История Лекции Б/К Шеин А. Н.",
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), [
                'file' => $this->csvFile($grid),
                'create_missing_groups' => '1',
            ])
            ->assertSessionHas('import_success');

        $first = Group::query()->where('name', '11 ММ')->first();
        $second = Group::query()->where('name', '21 ИСП')->first();

        $this->assertNotNull($first);
        $this->assertNotNull($second);

        // Курс берётся из названия: 11 -> 1, 21 -> 2.
        $this->assertSame(1, $first->course);
        $this->assertSame(2, $second->course);

        // Отделение обязательно — оно создано автоматически.
        $this->assertNotNull($first->company_id);

        $this->assertDatabaseCount('schedule_lessons', 2);
    }

    /**
     * Повторный импорт не создаёт группы-дубли.
     */
    public function test_repeated_import_does_not_duplicate_groups(): void
    {
        $office = User::factory()->create(['role' => 'study_office']);
        $monday = now()->startOfWeek()->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;11 ММ',
            "Пн {$monday};1 пара;Математика Лекции Б/К Долгая А. А.",
        ]);

        foreach ([1, 2] as $attempt) {
            $this->actingAs($office)
                ->post(route('study-schedule.import'), [
                    'file' => $this->csvFile($grid),
                    'create_missing_groups' => '1',
                ])
                ->assertSessionHas('import_success');
        }

        $this->assertSame(1, Group::query()->where('name', '11 ММ')->count());
    }

    /**
     * Две группы в одном кабинете в одну пару — предупреждение, импорт проходит.
     */
    public function test_room_overlap_in_file_is_a_warning_not_an_error(): void
    {
        $this->makeGroup('11 ММ');
        $this->makeGroup('13 СВ');
        $office = User::factory()->create(['role' => 'study_office']);

        $monday = now()->startOfWeek()->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;11 ММ;13 СВ',
            "Пн {$monday};1 пара;Математика Лекции №130 Долгая А. А.;История Лекции №130 Шеин А. Н.",
        ]);

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid)]);

        $response->assertSessionHas('import_success');
        $response->assertSessionHas('import_warnings');
        $this->assertCount(1, session('import_warnings'));
        $this->assertStringContainsString('130', session('import_warnings')[0]);
        $this->assertDatabaseCount('schedule_lessons', 2);
    }

    /**
     * Повторная загрузка того же файла не конфликтует сама с собой.
     */
    public function test_reimport_of_same_file_does_not_conflict_with_itself(): void
    {
        $this->makeGroup('11 ММ');
        $this->makeGroup('13 СВ');
        $office = User::factory()->create(['role' => 'study_office']);

        $monday = now()->startOfWeek()->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;11 ММ;13 СВ',
            "Пн {$monday};1 пара;Математика Лекции №130 Долгая А. А.;История Лекции №130 Шеин А. Н.",
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid)])
            ->assertSessionHas('import_success');

        // Вторая загрузка того же файла с заменой — должна пройти.
        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid), 'replace' => '1'])
            ->assertSessionHas('import_success');

        $this->assertDatabaseCount('schedule_lessons', 2);
    }

    /**
     * Занятость преподавателя в другой группе по-прежнему блокирует импорт.
     */
    public function test_teacher_conflict_with_existing_lesson_still_blocks_import(): void
    {
        $first = $this->makeGroup('11 ММ');
        $this->makeGroup('13 СВ');
        $office = User::factory()->create(['role' => 'study_office']);

        $teacher = Teacher::create(['full_name' => 'Долгая А. А.']);
        $subject = Subject::create(['name' => 'Математика']);
        $date = now()->startOfWeek();

        ScheduleLesson::create([
            'group_id' => $first->id,
            'date' => $date->toDateString(),
            'pair_number' => 1,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'source' => 'manual',
        ]);

        $monday = $date->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;13 СВ',
            "Пн {$monday};1 пара;Математика Лекции №130 Долгая А. А.",
        ]);

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid)]);

        $response->assertSessionHas('import_error');

        $errors = session('import_errors');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('преподаватель', $errors[0]);
        $this->assertDatabaseCount('schedule_lessons', 1);
    }

    public function test_import_rechecks_conflicts_after_waiting_for_schedule_lock(): void
    {
        $targetGroup = $this->makeGroup('11 ММ');
        $occupiedGroup = $this->makeGroup('13 СВ');
        $office = User::factory()->create(['role' => 'study_office']);
        $teacher = Teacher::create(['full_name' => 'Преподаватель гонки']);
        $subject = Subject::create(['name' => 'Предмет для конкурентного занятия']);
        $date = now()->addWeek()->toDateString();

        // Имитируем занятие, добавленное другим запросом, пока импорт ожидал блокировку.
        $this->simulateScheduleLockWait(function () use ($occupiedGroup, $subject, $teacher, $date): void {
            ScheduleLesson::create([
                'group_id' => $occupiedGroup->id,
                'date' => $date,
                'pair_number' => 1,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'source' => 'manual',
            ]);
        });

        $csv = implode("\n", [
            'Дата;Номер пары;Предмет;Преподаватель;Кабинет;Группа',
            $date.';1;Новый предмет;Преподаватель гонки;;11 ММ',
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($csv)])
            ->assertSessionHas('import_error');

        $this->assertDatabaseCount('schedule_lessons', 1);
        $this->assertDatabaseMissing('subjects', ['name' => 'Новый предмет']);
        $this->assertDatabaseHas('schedule_imports', ['status' => 'error']);
    }

    public function test_grid_import_rejects_teacher_double_booking_within_file(): void
    {
        $this->makeGroup('11 ММ');
        $this->makeGroup('13 СВ');
        $office = User::factory()->create(['role' => 'study_office']);
        $monday = now()->startOfWeek()->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;11 ММ;13 СВ',
            "Пн {$monday};1 пара;Математика Лекции №130 Долгая А. А.;История Лекции №131 Долгая А. А.",
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid)])
            ->assertSessionHas('import_error');

        $errors = session('import_errors');
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('преподаватель', $errors[0]);
        $this->assertDatabaseCount('schedule_lessons', 0);
        $this->assertDatabaseCount('teachers', 0);
    }

    public function test_invalid_grid_does_not_create_missing_groups(): void
    {
        $this->makeGroup('11 ММ');
        $office = User::factory()->create(['role' => 'study_office']);
        $monday = now()->startOfWeek()->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;11 ММ;21 ИСП',
            "Пн {$monday};1 пара;Неразбираемая запись;История Лекции Б/К Шеин А. Н.",
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), [
                'file' => $this->csvFile($grid),
                'create_missing_groups' => '1',
            ])
            ->assertSessionHas('import_error');

        $this->assertSame(1, Group::query()->count());
        $this->assertDatabaseMissing('study_groups', ['name' => '21 ИСП']);
        $this->assertDatabaseCount('schedule_lessons', 0);
    }

    public function test_conflicting_grid_import_rolls_back_new_groups(): void
    {
        $existingGroup = $this->makeGroup('11 ММ');
        $office = User::factory()->create(['role' => 'study_office']);
        $teacher = Teacher::create(['full_name' => 'Долгая А. А.']);
        $subject = Subject::create(['name' => 'Математика']);
        $date = now()->startOfWeek();

        ScheduleLesson::create([
            'group_id' => $existingGroup->id,
            'date' => $date->toDateString(),
            'pair_number' => 1,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'source' => 'manual',
        ]);

        $grid = implode("\n", [
            'День;Урок;21 ИСП',
            'Пн '.$date->format('d.m.y').';1 пара;Математика Лекции №130 Долгая А. А.',
        ]);

        $this->actingAs($office)
            ->post(route('study-schedule.import'), [
                'file' => $this->csvFile($grid),
                'create_missing_groups' => '1',
            ])
            ->assertSessionHas('import_error');

        $this->assertSame(1, Group::query()->count());
        $this->assertDatabaseMissing('study_groups', ['name' => '21 ИСП']);
        $this->assertDatabaseCount('schedule_lessons', 1);
        $this->assertDatabaseHas('schedule_imports', ['status' => 'error']);
    }

    /**
     * Файл-список: одинаковый кабинет в двух строках — предупреждение, не ошибка.
     */
    public function test_flat_csv_room_duplicate_is_a_warning(): void
    {
        $this->makeGroup('11 ММ');
        $this->makeGroup('13 СВ');
        $office = User::factory()->create(['role' => 'study_office']);

        $date = now()->toDateString();

        $csv = implode("\n", [
            'Дата,Номер пары,Предмет,Преподаватель,Кабинет,Группа',
            "{$date},1,Математика,Долгая А. А.,130,11 ММ",
            "{$date},1,История,Шеин А. Н.,130,13 СВ",
        ]);

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($csv)]);

        $response->assertSessionHas('import_success');
        $response->assertSessionHas('import_warnings');
        $this->assertNotEmpty(session('import_warnings'));
        $this->assertDatabaseCount('schedule_lessons', 2);
    }

    /**
     * Импорт .xlsx: файл читается без PhpSpreadsheet (ZIP + XML).
     */
    public function test_xlsx_file_is_imported_without_external_library(): void
    {
        $group = $this->makeGroup('21 ИСП');
        $office = User::factory()->create(['role' => 'study_office']);

        $date = now()->startOfWeek();

        $nextDay = $date->copy()->addDay();

        // Плоский список: дата в каждой строке, пустых дат быть не может.
        $rows = [
            ['Дата', 'Номер пары', 'Предмет', 'Преподаватель', 'Кабинет', 'Группа'],
            [$date->format('d.m.Y'), '1', 'Математика', 'Долгая А. А.', 'Б/К', '21 ИСП'],
            [$nextDay->format('d.m.Y'), '2', 'История', 'Шеин А. Н.', '315Б', '21 ИСП'],
        ];

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->xlsxFile($rows)]);

        $response->assertSessionHas('import_success');

        $this->assertLessonExists($group->id, $date->toDateString(), 1);
        $this->assertLessonExists($group->id, $nextDay->toDateString(), 2);
    }

    /**
     * Excel хранит даты числом. 46345 — это 19.11.2026.
     */
    public function test_xlsx_numeric_date_is_understood(): void
    {
        $group = $this->makeGroup('21 ИСП');
        $office = User::factory()->create(['role' => 'study_office']);

        $rows = [
            ['Дата', 'Номер пары', 'Предмет', 'Преподаватель', 'Кабинет', 'Группа'],
            [46345, 1, 'Математика', 'Долгая А. А.', 'Б/К', '21 ИСП'],
        ];

        $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->xlsxFile($rows)])
            ->assertSessionHas('import_success');

        $this->assertLessonExists($group->id, '2026-11-19', 1);
    }

    /**
     * Собрать .xlsx «на лету»: это ZIP с XML внутри.
     *
     * @param  array<int, array<int, string|int>>  $rows
     */
    private function xlsxFile(array $rows): UploadedFile
    {
        $strings = [];
        $index = [];

        foreach ($rows as $row) {
            foreach ($row as $cell) {
                $text = (string) $cell;

                if ($text !== '' && ! isset($index[$text])) {
                    $index[$text] = count($strings);
                    $strings[] = $text;
                }
            }
        }

        $shared = '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        foreach ($strings as $text) {
            $shared .= '<si><t>'.htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8').'</t></si>';
        }

        $shared .= '</sst>';

        $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $sheet .= '<row r="'.$rowNumber.'">';

            foreach ($row as $columnIndex => $cell) {
                if ($cell === '') {
                    continue;
                }

                $ref = $this->columnLetter($columnIndex).$rowNumber;

                if ($rowNumber > 1 && is_int($cell)) {
                    $sheet .= '<c r="'.$ref.'"><v>'.$cell.'</v></c>';
                } else {
                    $sheet .= '<c r="'.$ref.'" t="s"><v>'.$index[(string) $cell].'</v></c>';
                }
            }

            $sheet .= '</row>';
        }

        $sheet .= '</sheetData></worksheet>';

        $path = tempnam(sys_get_temp_dir(), 'xlsx');

        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/sharedStrings.xml', $shared);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        return new UploadedFile($path, 'raspisanie.xlsx', null, null, true);
    }

    private function columnLetter(int $index): string
    {
        $letters = '';

        do {
            $letters = chr(ord('A') + $index % 26).$letters;
            $index = intdiv($index, 26) - 1;
        } while ($index >= 0);

        return $letters;
    }
}
