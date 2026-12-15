<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\Remark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RemarkCadetTest extends TestCase
{
    use RefreshDatabase;

    private function createGroupWithCadet(string $groupName): array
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

    public function test_remark_cannot_be_created_for_cadet_of_another_group(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet('ИС-21');
        [$otherGroup, $otherCadet] = $this->createGroupWithCadet('ИС-22');
        $sergeant = $this->createSergeant($group);

        $this->actingAs($sergeant)->post(route('journal.remarks.store'), [
            'group_id' => $group->id,
            'user_id' => $otherCadet->id,
            'date' => now()->toDateString(),
            'text' => 'Замечание чужому курсанту',
        ])->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('remarks', 0);
    }

    public function test_remarks_page_sends_cadets_of_every_accessible_group(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet('ИС-21');
        [$otherGroup, $otherCadet] = $this->createGroupWithCadet('ИС-22');
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.remarks.index'));

        $response->assertOk();
        $response->assertViewHas('cadetsByGroup', function (array $cadetsByGroup) use ($group, $cadet, $otherGroup) {
            $ids = collect($cadetsByGroup[$group->id] ?? [])->pluck('id');

            return $ids->contains($cadet->id)
                && ! isset($cadetsByGroup[$otherGroup->id]);
        });
    }

    public function test_staff_without_groups_sees_no_remarks(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet('ИС-21');

        Remark::create([
            'group_id' => $group->id,
            'user_id' => $cadet->id,
            'date' => now()->toDateString(),
            'text' => 'Замечание первой группе',
        ]);

        // Старшина без профиля и без группы
        $sergeant = User::factory()->create(['role' => 'sergeant']);

        $response = $this->actingAs($sergeant)->get(route('journal.remarks.index'));

        $response->assertOk();
        $response->assertViewHas('groups', fn ($groups) => $groups->isEmpty());
        $response->assertViewHas('remarks', fn ($remarks) => $remarks->isEmpty());
        $response->assertSee('Нет доступных групп');
    }
}