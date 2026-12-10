<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Room;
use App\Models\ScheduleLesson;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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

    private function csvFile(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('raspisanie.csv', $content);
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
        $this->assertDatabaseHas('schedule_lessons', [
            'group_id' => $group->id,
            'date' => $date,
            'pair_number' => 1,
            'teacher_id' => $teacherWithRoom->id,
            'room_id' => $room->id,
        ]);
        $this->assertDatabaseHas('schedule_lessons', [
            'group_id' => $group->id,
            'date' => $date,
            'pair_number' => 2,
            'teacher_id' => $teacherWithoutRoom->id,
            'room_id' => null,
        ]);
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
        $grid = implode("\n", [
            'День;Урок;22 ММ;21 ИСП',
            "Пн {$monday};1 пара;Математика Лекции Б/К Долгая А. А.;Операционные системы и среды Лекции №395 Шишманова И. В.",
            ";;2 пара;Элементы высшей математики Практичес Б/К Долгая А. А.",
            "Вт {$tuesday};1 пара;История Лекции №315Б Шеин А. Н.;",
        ]);

        $response = $this->actingAs($office)
            ->post(route('study-schedule.import'), ['file' => $this->csvFile($grid)]);

        $response->assertSessionHas('import_success');
        $this->assertDatabaseCount('schedule_lessons', 3);

        $this->assertDatabaseHas('schedule_lessons', [
            'group_id' => $group->id,
            'date' => now()->startOfWeek()->toDateString(),
            'pair_number' => 1,
        ]);
        $this->assertDatabaseHas('schedule_lessons', [
            'group_id' => $group->id,
            'date' => now()->startOfWeek()->addDay()->toDateString(),
            'pair_number' => 2,
        ]);

        // «Б/К» — это отсутствие кабинета, а не кабинет с названием «Б/К».
        $lesson = ScheduleLesson::query()
            ->where('group_id', $group->id)
            ->where('pair_number', 1)
            ->first();

        $this->assertNull($lesson->room_id);
    }

    /**
     * Два занятия в одной ячейке через перевод строки — это подгруппы 1 и 2.
     */
    public function test_grid_cell_with_two_entries_becomes_subgroups(): void
    {
        $group = $this->makeGroup('21 ИСП');
        $office = User::factory()->create(['role' => 'study_office']);

        $monday = now()->startOfWeek()->format('d.m.y');

        $grid = implode("\n", [
            'День;Урок;21 ИСП',
            "Пн {$monday};1 пара;Иностранный язык Практичес №223И Соловьева А. А.\nИностранный язык Практичес б/к7 Ермагамбетова А. С.",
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
        $this->assertDatabaseMissing('schedule_lessons', [
            'group_id' => $group->id,
            'date' => $date->toDateString(),
            'pair_number' => 4,
        ]);
        $this->assertDatabaseHas('schedule_lessons', [
            'group_id' => $group->id,
            'date' => $date->toDateString(),
            'pair_number' => 1,
        ]);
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
}
