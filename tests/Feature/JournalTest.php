<?php

namespace Tests\Feature;

use App\Models\EducationalProcess\JournalLog;
use App\Models\EducationalProcess\JournalRecord;
use App\Models\Status;
use App\Models\Structure\Group;
use App\Models\User;
use Database\Seeders\StatusSeeder;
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
        $date = now()->startOfWeek()->toDateString();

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
}
