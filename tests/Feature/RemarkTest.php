<?php

namespace Tests\Feature;

use App\Models\EducationalProcess\Remark;
use App\Models\Structure\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RemarkTest extends TestCase
{
    use RefreshDatabase;

    private function createGroupWithCadet(string $groupName = 'ИС-21'): array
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

    public function test_sergeant_can_create_group_remark(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $this->actingAs($sergeant)->post(route('journal.remarks.store'), [
            'group_id' => $group->id,
            'user_id' => null,
            'date' => now()->toDateString(),
            'text' => 'Нарушение дисциплины на построении',
        ])->assertRedirect();

        $this->assertDatabaseHas('remarks', [
            'group_id' => $group->id,
            'user_id' => null,
            'text' => 'Нарушение дисциплины на построении',
            'commander_id' => $sergeant->id,
        ]);
    }

    public function test_sergeant_can_create_personal_remark(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $this->actingAs($sergeant)->post(route('journal.remarks.store'), [
            'group_id' => $group->id,
            'user_id' => $cadet->id,
            'date' => now()->toDateString(),
            'text' => 'Опоздал на занятие',
        ])->assertRedirect();

        $this->assertDatabaseHas('remarks', [
            'group_id' => $group->id,
            'user_id' => $cadet->id,
            'text' => 'Опоздал на занятие',
            'commander_id' => $sergeant->id,
        ]);
    }

    public function test_cadet_cannot_create_remark(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();

        $this->actingAs($cadet)->post(route('journal.remarks.store'), [
            'group_id' => $group->id,
            'user_id' => $cadet->id,
            'date' => now()->toDateString(),
            'text' => 'Сам себе замечание',
        ])->assertForbidden();

        $this->assertDatabaseCount('remarks', 0);
    }

    public function test_remark_requires_text_and_date(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $this->actingAs($sergeant)->post(route('journal.remarks.store'), [
            'group_id' => $group->id,
        ])->assertSessionHasErrors(['text', 'date']);

        $this->assertDatabaseCount('remarks', 0);
    }

    public function test_remarks_are_filtered_by_group(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet('ИС-21');
        [$otherGroup, $otherCadet] = $this->createGroupWithCadet('ИС-22');
        $sergeant = $this->createSergeant($group);

        Remark::create([
            'group_id' => $group->id,
            'user_id' => $cadet->id,
            'date' => now()->toDateString(),
            'text' => 'Замечание первой группе',
        ]);

        Remark::create([
            'group_id' => $otherGroup->id,
            'user_id' => $otherCadet->id,
            'date' => now()->toDateString(),
            'text' => 'Замечание второй группе',
        ]);

        $response = $this->actingAs($sergeant)->get(route('journal.remarks.index', [
            'group_id' => $group->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('remarks', function ($remarks) use ($group) {
            return $remarks->count() === 1
                && $remarks->first()->group_id === $group->id;
        });
    }

    public function test_remarks_are_filtered_by_cadet(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $secondCadet = User::factory()->create(['role' => 'user']);
        DB::table('student_profiles')->insert([
            'user_id' => $secondCadet->id,
            'group_id' => $group->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sergeant = $this->createSergeant($group);

        Remark::create([
            'group_id' => $group->id,
            'user_id' => $cadet->id,
            'date' => now()->toDateString(),
            'text' => 'Замечание первому курсанту',
        ]);

        Remark::create([
            'group_id' => $group->id,
            'user_id' => $secondCadet->id,
            'date' => now()->toDateString(),
            'text' => 'Замечание второму курсанту',
        ]);

        $response = $this->actingAs($sergeant)->get(route('journal.remarks.index', [
            'group_id' => $group->id,
            'user_id' => $cadet->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('remarks', function ($remarks) use ($cadet) {
            return $remarks->count() === 1
                && $remarks->first()->user_id === $cadet->id;
        });
    }

    public function test_cadet_cannot_open_remarks_page(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();

        $this->actingAs($cadet)
            ->get(route('journal.remarks.index'))
            ->assertForbidden();
    }
}
