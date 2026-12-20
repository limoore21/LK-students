<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Дни недели в журнале и в кабинете курсанта показываются по-русски
 * и не зависят от локали Carbon (translatedFormat('l') отдавал Monday, Tuesday…).
 */
class RussianDayNamesTest extends TestCase
{
    use RefreshDatabase;

    private function createGroup(): Group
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
            'name' => 'ИС-21',
            'company_id' => $companyId,
        ]);
    }

    private function createUserWithGroup(Group $group, string $role): User
    {
        $user = User::factory()->create(['role' => $role]);

        DB::table('student_profiles')->insert([
            'user_id' => $user->id,
            'group_id' => $group->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    public function test_cabinet_shows_russian_day_names(): void
    {
        $group = $this->createGroup();
        $cadet = $this->createUserWithGroup($group, 'user');

        $response = $this->actingAs($cadet)->get(route('journal.cabinet'));

        $response->assertOk();
        $response->assertSee('Понедельник');
        $response->assertSee('Суббота');
        $response->assertDontSee('Monday');
        $response->assertDontSee('Saturday');
    }

    public function test_journal_shows_russian_day_names(): void
    {
        $group = $this->createGroup();
        $sergeant = $this->createUserWithGroup($group, 'sergeant');

        $response = $this->actingAs($sergeant)->get(route('journal.index', ['group_id' => $group->id]));

        $response->assertOk();
        $response->assertSee('Понедельник');
        $response->assertSee('Суббота');
        $response->assertDontSee('Monday');
        $response->assertDontSee('Saturday');
    }
}
