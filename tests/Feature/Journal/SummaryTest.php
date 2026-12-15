<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SummaryTest extends TestCase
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

    /** Отметка напрямую в базу, без аудита — для проверки сводки */
    private function mark(Group $group, User $cadet, Status $status, string $date, int $lesson): JournalRecord
    {
        return JournalRecord::create([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => $lesson,
            'subject_name' => 'Занятие ' . $lesson,
            'status_id' => $status->id,
        ]);
    }

    public function test_summary_counts_marks_by_day_and_for_the_week(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();
        $statusB = Status::where('code', 'Б')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();
        $wednesday = $monday->copy()->addDays(2);

        $this->mark($group, $cadet, $statusN, $monday->toDateString(), 1);
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 2);
        $this->mark($group, $cadet, $statusB, $tuesday->toDateString(), 1);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('dailySummary', function (array $dailySummary) use ($monday, $tuesday, $wednesday) {
            return $dailySummary[$monday->toDateString()] === ['total' => 2, 'excused' => 1, 'unexcused' => 1]
                && $dailySummary[$tuesday->toDateString()] === ['total' => 1, 'excused' => 1, 'unexcused' => 0]
                && $dailySummary[$wednesday->toDateString()] === ['total' => 0, 'excused' => 0, 'unexcused' => 0];
        });
        $response->assertViewHas('weekTotals', ['total' => 3, 'excused' => 2, 'unexcused' => 1]);
    }

    public function test_unexcused_marks_are_highlighted(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek();
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 1);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertSee('Итого за день');
        $response->assertSee('bg-red-100 text-red-700');
    }

    public function test_summary_is_empty_without_marks(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('weekTotals', ['total' => 0, 'excused' => 0, 'unexcused' => 0]);
        $response->assertSee('Итого за день');
        $response->assertDontSee('bg-red-100 text-red-700');
    }
}