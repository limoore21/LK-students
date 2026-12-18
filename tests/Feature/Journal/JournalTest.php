<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\JournalLog;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use App\Services\Journal\JournalService;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JournalTest extends TestCase
{
    use RefreshDatabase;

    private function createGroupWithCadet(): array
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

        $group = Group::create([
            'name' => 'ИС-21',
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

    private function createCommander(Group $group): User
    {
        $commander = User::factory()->create(['role' => 'commander']);

        DB::table('companies')
            ->where('id', $group->company_id)
            ->update(['commander_id' => $commander->id]);

        return $commander;
    }

    private function createCurator(Group $group): User
    {
        $curator = User::factory()->create(['role' => 'curator']);

        $group->update(['curator_id' => $curator->id]);

        return $curator;
    }

    public function test_authenticated_user_can_view_journal_page(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
        ]));

        $response->assertOk();
        $response->assertSee($cadet->name);
    }

    public function test_attendance_lifecycle_writes_audit_logs_and_preserves_them_on_delete(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();
        // Старшина может править отметки только за сегодняшний день
        $date = now()->toDateString();

        // 1. Создание отметки (Н)
        $this->actingAs($sergeant)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusN->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('journal_records', [
            'user_id' => $cadet->id,
            'status_id' => $statusN->id,
        ]);

        $this->assertDatabaseHas('journal_logs', [
            'action' => 'created',
            'old_status' => 'Присутствует',
            'new_status' => 'Наряд',
        ]);

        // 2. Обновление отметки (Н -> П)
        $this->actingAs($sergeant)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusP->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('journal_logs', [
            'action' => 'updated',
            'old_status' => 'Наряд',
            'new_status' => 'Прогул',
        ]);

        // 3. Снятие отметки (присутствует) — запись удаляется, а лог остаётся
        $this->actingAs($sergeant)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => null,
        ])->assertRedirect();

        $this->assertSame(0, JournalRecord::count());
        $this->assertSame(3, JournalLog::count());
        $this->assertDatabaseHas('journal_logs', [
            'action' => 'deleted',
            'old_status' => 'Прогул',
            'new_status' => 'Присутствует',
            'record_id' => null,
        ]);
    }

    public function test_sergeant_cannot_edit_marks_of_another_day(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();

        // Вчерашний день
        $this->actingAs($sergeant)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => now()->subDay()->toDateString(),
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusN->id,
        ])->assertSessionHasErrors('date');

        // Завтрашний день
        $this->actingAs($sergeant)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => now()->addDay()->toDateString(),
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusN->id,
        ])->assertSessionHasErrors('date');

        $this->assertDatabaseCount('journal_records', 0);
        $this->assertDatabaseCount('journal_logs', 0);
    }

    public function test_sergeant_cannot_edit_marks_after_commander_signature(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $commander = $this->createCommander($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();
        $date = now()->toDateString();

        // До подписи старшина ставит отметку
        $this->actingAs($sergeant)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusN->id,
        ])->assertRedirect();

        // Командир подписывает день
        $this->actingAs($commander)->post(route('journal.day-signatures.store'), [
            'group_id' => $group->id,
            'date' => $date,
        ])->assertRedirect();

        // После подписи старшина не может ни изменить, ни снять отметку
        $this->actingAs($sergeant)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusP->id,
        ])->assertSessionHasErrors('date');

        $this->actingAs($sergeant)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => null,
        ])->assertSessionHasErrors('date');

        $this->assertDatabaseHas('journal_records', [
            'user_id' => $cadet->id,
            'status_id' => $statusN->id,
        ]);
        $this->assertSame(1, JournalLog::count());
    }

    public function test_admin_can_edit_marks_of_another_day_after_commander_signature(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $admin = User::factory()->create(['role' => 'admin']);
        $commander = $this->createCommander($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $date = now()->subDay()->toDateString();

        $this->actingAs($commander)->post(route('journal.day-signatures.store'), [
            'group_id' => $group->id,
            'date' => $date,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusN->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('journal_records', [
            'user_id' => $cadet->id,
            'status_id' => $statusN->id,
        ]);
    }

    public function test_edit_lock_does_not_restrict_curator_and_admin(): void
    {
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $curator = $this->createCurator($group);
        $admin = User::factory()->create(['role' => 'admin']);

        $service = app(JournalService::class);
        $yesterday = now()->subDay()->toDateString();

        $this->assertNull($service->editLockReason($curator, $group->id, $yesterday));
        $this->assertNull($service->editLockReason($admin, $group->id, $yesterday));
        $this->assertNotNull($service->editLockReason($sergeant, $group->id, $yesterday));
        $this->assertNull($service->editLockReason($sergeant, $group->id, now()->toDateString()));
    }

    public function test_journal_page_locks_other_days_for_sergeant(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('lockedDays', function (array $lockedDays) {
            $today = now()->toDateString();

            $expected = collect(range(0, 5))
                ->map(fn (int $offset) => now()->startOfWeek()->addDays($offset)->toDateString())
                ->reject(fn (string $date) => $date === $today)
                ->sort()
                ->values()
                ->all();

            $actual = collect(array_keys($lockedDays))->sort()->values()->all();

            return $actual === $expected;
        });

        $response = $this->actingAs($admin)->get(route('journal.index', [
            'group_id' => $group->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('lockedDays', fn (array $lockedDays) => $lockedDays === []);
    }
}