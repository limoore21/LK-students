<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\JournalLog;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function createGroupWithCadet(string $groupName = 'ИС-21', string $cadetName = 'Курсант Тестов'): array
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение ' . $groupName,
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

        $cadet = User::factory()->create([
            'role' => 'user',
            'name' => $cadetName,
        ]);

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

    /** Поставить или снять отметку за первую пару от имени пользователя */
    private function markLesson(User $actor, Group $group, User $cadet, string $date, ?int $statusId)
    {
        return $this->actingAs($actor)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusId,
        ]);
    }

    public function test_audit_log_cannot_be_updated(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $this->markLesson($sergeant, $group, $cadet, now()->toDateString(), $statusN->id)
            ->assertRedirect();

        $log = JournalLog::query()->firstOrFail();

        try {
            $log->update(['new_status' => 'Подделано']);
            $this->fail('Журнал изменений не должен позволять правку.');
        } catch (LogicException) {
            // ожидаемо: запись аудита менять нельзя
        }

        $this->assertDatabaseHas('journal_logs', [
            'id' => $log->id,
            'new_status' => 'Наряд',
        ]);
    }

    public function test_audit_log_cannot_be_deleted(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $this->markLesson($sergeant, $group, $cadet, now()->toDateString(), $statusN->id)
            ->assertRedirect();

        $log = JournalLog::query()->firstOrFail();

        try {
            $log->delete();
            $this->fail('Журнал изменений не должен позволять удаление.');
        } catch (LogicException) {
            // ожидаемо: запись аудита удалять нельзя
        }

        $this->assertSame(1, JournalLog::query()->count());
    }

    public function test_audit_log_keeps_snapshot_after_mark_is_deleted(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();
        $date = now()->toDateString();

        $this->markLesson($sergeant, $group, $cadet, $date, $statusN->id)->assertRedirect();
        $this->markLesson($sergeant, $group, $cadet, $date, null)->assertRedirect();

        $this->assertSame(0, JournalRecord::query()->count());

        $log = JournalLog::query()->where('action', 'deleted')->firstOrFail();

        $this->assertNull($log->record_id);
        $this->assertSame($group->id, $log->group_id);
        $this->assertSame($cadet->name, $log->cadet_name);
        $this->assertSame($date, $log->record_date->toDateString());
        $this->assertSame(1, $log->lesson_number);
    }

    public function test_history_shows_only_selected_group(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet('ИС-21', 'Курсант Первой Группы');
        [$otherGroup, $otherCadet] = $this->createGroupWithCadet('ИС-22', 'Курсант Второй Группы');
        $sergeant = $this->createSergeant($group);
        $admin = User::factory()->create(['role' => 'admin']);
        $statusN = Status::where('code', 'Н')->firstOrFail();

        // Понедельник текущей недели — этот день всегда есть в сетке журнала
        $date = now()->startOfWeek()->toDateString();

        // В обеих группах поставили и сняли отметку (админ может править любой день)
        $this->markLesson($admin, $group, $cadet, $date, $statusN->id)->assertRedirect();
        $this->markLesson($admin, $group, $cadet, $date, null)->assertRedirect();
        $this->markLesson($admin, $otherGroup, $otherCadet, $date, $statusN->id)->assertRedirect();
        $this->markLesson($admin, $otherGroup, $otherCadet, $date, null)->assertRedirect();

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('logs', function ($logs) use ($group) {
            return $logs->count() === 2
                && $logs->every(fn (JournalLog $log) => $log->group_id === $group->id);
        });
        $response->assertSee($cadet->name);
        $response->assertDontSee($otherCadet->name);
    }
}