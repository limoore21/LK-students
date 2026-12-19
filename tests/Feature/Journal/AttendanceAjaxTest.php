<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\DaySignature;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Сохранение отметки без перезагрузки страницы:
 * запрос из JavaScript (Accept: application/json) получает итоги в JSON.
 */
class AttendanceAjaxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Среда: сегодняшний день входит в неделю понедельник — суббота
        $this->travelTo(Carbon::parse('2026-12-16 10:00:00'));
    }

    private function createGroupWithCadet(string $groupName = 'ИС-21'): array
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение '.$groupName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $group = Group::create([
            'name' => $groupName,
            'company_id' => $companyId,
        ]);

        $cadet = User::factory()->create(['role' => 'user']);

        DB::table('student_profiles')->insert([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$group, $cadet];
    }

    private function createSergeant(Group $group): User
    {
        $sergeant = User::factory()->create(['role' => 'sergeant']);

        DB::table('student_profiles')->insert([
            'user_id' => $sergeant->id,
            'group_id' => $group->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $sergeant;
    }

    /** Данные одной клетки журнала */
    private function payload(Group $group, User $cadet, string $date, int $lesson, ?int $statusId): array
    {
        return [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => $lesson,
            'subject_name' => 'Занятие '.$lesson,
            'status_id' => $statusId,
        ];
    }

    public function test_mark_is_saved_without_reload_and_returns_totals(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek()->toDateString();
        $today = now()->toDateString();

        // Отметка за понедельник уже стоит: ответ должен учитывать её
        JournalRecord::create([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $monday,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusN->id,
        ]);

        $response = $this->actingAs($sergeant)->postJson(
            route('journal.attendance.store'),
            $this->payload($group, $cadet, $today, 2, $statusP->id)
        );

        $response->assertOk();
        $response->assertJsonPath('message', 'Отметка сохранена.');

        // Итоги курсанта, дня и недели
        $response->assertJsonPath('cadet.id', $cadet->id);
        $response->assertJsonPath('cadet.total', 2);
        $response->assertJsonPath('cadet.excused', 1);
        $response->assertJsonPath('cadet.unexcused', 1);
        $response->assertJsonPath('day.date', $today);
        $response->assertJsonPath('day.total', 1);
        $response->assertJsonPath('day.excused', 0);
        $response->assertJsonPath('day.unexcused', 1);
        $response->assertJsonPath('week.total', 2);
        $response->assertJsonPath('week.excused', 1);
        $response->assertJsonPath('week.unexcused', 1);

        // Сводка по кодам
        $response->assertJsonPath('codes.Н', 1);
        $response->assertJsonPath('codes.Б', 0);
        $response->assertJsonPath('codes.Р', 0);
        $response->assertJsonPath('codes.П', 1);

        // Запись для истории изменений
        $response->assertJsonPath('log.actor', $sergeant->name);
        $response->assertJsonPath('log.cadet', $cadet->name);
        $response->assertJsonPath('log.date', '16.12');
        $response->assertJsonPath('log.lesson', 2);
        $response->assertJsonPath('log.action_text', 'Добавлено: Прогул');

        // Дата в колонке хранится как «ГГГГ-ММ-ДД 00:00:00», поэтому сравниваем через whereDate
        $this->assertTrue(
            DB::table('journal_records')
                ->where('user_id', $cadet->id)
                ->where('group_id', $group->id)
                ->whereDate('date', $today)
                ->where('lesson_number', 2)
                ->where('status_id', $statusP->id)
                ->exists(),
            'В journal_records нет сохранённой отметки за '.$today.' (пара 2).'
        );
        $this->assertDatabaseHas('journal_logs', [
            'action' => 'created',
            'new_status' => 'Прогул',
            'lesson_number' => 2,
        ]);
    }

    public function test_totals_change_when_mark_is_replaced(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $statusB = Status::where('code', 'Б')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();
        $today = now()->toDateString();

        $this->actingAs($sergeant)->postJson(
            route('journal.attendance.store'),
            $this->payload($group, $cadet, $today, 1, $statusP->id)
        )->assertOk();

        $response = $this->actingAs($sergeant)->postJson(
            route('journal.attendance.store'),
            $this->payload($group, $cadet, $today, 1, $statusB->id)
        );

        $response->assertOk();
        $response->assertJsonPath('cadet.total', 1);
        $response->assertJsonPath('cadet.excused', 1);
        $response->assertJsonPath('cadet.unexcused', 0);
        $response->assertJsonPath('day.total', 1);
        $response->assertJsonPath('day.excused', 1);
        $response->assertJsonPath('day.unexcused', 0);
        $response->assertJsonPath('week.total', 1);
        $response->assertJsonPath('codes.П', 0);
        $response->assertJsonPath('codes.Б', 1);
        $response->assertJsonPath('log.action_text', 'Прогул → Болезнь');

        $this->assertDatabaseCount('journal_records', 1);
        $this->assertDatabaseHas('journal_logs', ['action' => 'updated']);
    }

    public function test_removing_mark_returns_zero_totals_and_log_entry(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $statusB = Status::where('code', 'Б')->firstOrFail();
        $today = now()->toDateString();

        $this->actingAs($sergeant)->postJson(
            route('journal.attendance.store'),
            $this->payload($group, $cadet, $today, 1, $statusB->id)
        )->assertOk();

        $response = $this->actingAs($sergeant)->postJson(
            route('journal.attendance.store'),
            $this->payload($group, $cadet, $today, 1, null)
        );

        $response->assertOk();
        $response->assertJsonPath('cadet.total', 0);
        $response->assertJsonPath('cadet.excused', 0);
        $response->assertJsonPath('cadet.unexcused', 0);
        $response->assertJsonPath('day.total', 0);
        $response->assertJsonPath('week.total', 0);
        $response->assertJsonPath('codes.Б', 0);
        $response->assertJsonPath('log.action_text', 'Болезнь → Присутствует');

        $this->assertDatabaseMissing('journal_records', ['user_id' => $cadet->id]);
        $this->assertDatabaseHas('journal_logs', ['action' => 'deleted']);
    }

    public function test_locked_day_returns_json_validation_error(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $commander = User::factory()->create(['role' => 'commander']);
        $statusP = Status::where('code', 'П')->firstOrFail();
        $today = now()->toDateString();

        // Командир подписал день — старшине менять отметки нельзя
        DaySignature::create([
            'group_id' => $group->id,
            'date' => $today,
            'sergeant_id' => $sergeant->id,
            'sergeant_signed_at' => now(),
            'commander_id' => $commander->id,
            'commander_signed_at' => now(),
        ]);

        $response = $this->actingAs($sergeant)->postJson(
            route('journal.attendance.store'),
            $this->payload($group, $cadet, $today, 1, $statusP->id)
        );

        $response->assertStatus(422)->assertJsonValidationErrors(['date']);
        $this->assertDatabaseCount('journal_records', 0);
    }

    public function test_cadet_cannot_save_mark_without_reload(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $statusP = Status::where('code', 'П')->firstOrFail();

        $this->actingAs($cadet)->postJson(
            route('journal.attendance.store'),
            $this->payload($group, $cadet, now()->toDateString(), 1, $statusP->id)
        )->assertForbidden();

        $this->assertDatabaseCount('journal_records', 0);
    }

    public function test_regular_form_post_still_redirects(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusP = Status::where('code', 'П')->firstOrFail();

        $this->actingAs($sergeant)->post(
            route('journal.attendance.store'),
            $this->payload($group, $cadet, now()->toDateString(), 1, $statusP->id)
        )->assertRedirect()->assertSessionHas('status', 'Отметка сохранена.');

        $this->assertDatabaseCount('journal_records', 1);
    }

    public function test_page_marks_cells_for_script(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
        ]));

        $response->assertOk();

        // Клетки помечены для скрипта, запасной вариант без JavaScript — отправка формы
        $response->assertSee('data-attendance-select', false);
        $response->assertSee('onchange="this.form.submit()"', false);
        $response->assertSee('data-attendance-status', false);

        // Итоги помечены true/false-атрибутами
        $response->assertSee('data-has-unexcused="false"', false);
        $response->assertSee('data-has-excused="false"', false);

        // Страница подключает собранный скрипт
        $response->assertSee('js/journal.js', false);
    }
}
