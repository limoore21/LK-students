<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Отметку можно поставить только курсанту выбранной группы.
 */
class AttendanceGroupTest extends TestCase
{
    use RefreshDatabase;

    private function createGroup(string $name): Group
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение '.$name,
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
        ]);
    }

    private function createCadet(Group $group, string $name): User
    {
        $cadet = User::factory()->create([
            'role' => 'user',
            'name' => $name,
        ]);

        DB::table('student_profiles')->insert([
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $cadet;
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

    private function payload(Group $group, User $cadet, int $statusId): array
    {
        return [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            // Старшина может менять отметки только за сегодняшний день
            'date' => now()->toDateString(),
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusId,
        ];
    }

    public function test_mark_for_cadet_of_own_group_is_saved(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $this->actingAs($sergeant)
            ->post(route('journal.attendance.store'), $this->payload($group, $cadet, $statusN->id))
            ->assertRedirect();

        $this->assertDatabaseCount('journal_records', 1);
    }

    public function test_cannot_set_mark_for_cadet_of_another_group(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $otherCadet = $this->createCadet($otherGroup, 'Курсант Чужой Группы');
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $response = $this->actingAs($sergeant)->post(
            route('journal.attendance.store'),
            $this->payload($group, $otherCadet, $statusN->id)
        );

        $response->assertSessionHasErrors(['user_id']);
        $this->assertDatabaseCount('journal_records', 0);
    }

    public function test_cannot_set_mark_for_user_without_group(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $sergeant = $this->createSergeant($group);
        $stranger = User::factory()->create(['role' => 'user']);
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $response = $this->actingAs($sergeant)->post(
            route('journal.attendance.store'),
            $this->payload($group, $stranger, $statusN->id)
        );

        $response->assertSessionHasErrors(['user_id']);
        $this->assertDatabaseCount('journal_records', 0);
    }
}