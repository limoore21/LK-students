<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Неверный параметр ?week= не должен ронять страницу:
 * журнал, кабинет и выгрузка показывают текущую неделю.
 */
class WeekParameterTest extends TestCase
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

    private function isCurrentWeek($weekStart): bool
    {
        return $weekStart->toDateString() === now()->startOfWeek()->toDateString();
    }

    public function test_journal_page_falls_back_to_current_week_for_invalid_date(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
            'week' => 'abc',
        ]));

        $response->assertOk();
        $response->assertViewHas('weekStart', fn ($weekStart) => $this->isCurrentWeek($weekStart));
    }

    public function test_journal_page_falls_back_to_current_week_for_array_parameter(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
            'week' => ['abc', 'def'],
        ]));

        $response->assertOk();
        $response->assertViewHas('weekStart', fn ($weekStart) => $this->isCurrentWeek($weekStart));
    }

    public function test_cabinet_falls_back_to_current_week_for_invalid_date(): void
    {
        $this->seed(StatusSeeder::class);
        [, $cadet] = $this->createGroupWithCadet();

        $response = $this->actingAs($cadet)->get(route('journal.cabinet', ['week' => 'abc']));

        $response->assertOk();
        $response->assertViewHas('weekStart', fn ($weekStart) => $this->isCurrentWeek($weekStart));
    }

    public function test_export_falls_back_to_current_week_for_invalid_date(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.export', [
            'group_id' => $group->id,
            'week' => 'abc',
        ]));

        $response->assertOk();
        $this->assertStringContainsString(
            now()->startOfWeek()->format('Y-m-d'),
            (string) $response->headers->get('Content-Disposition')
        );
    }

    public function test_valid_week_is_still_respected(): void
    {
        $this->seed(StatusSeeder::class);
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $nextWeek = now()->startOfWeek()->addWeek()->toDateString();

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
            'week' => $nextWeek,
        ]));

        $response->assertOk();
        $response->assertViewHas('weekStart', fn ($weekStart) => $weekStart->toDateString() === $nextWeek);
    }
}