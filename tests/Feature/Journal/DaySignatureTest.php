<?php

namespace Tests\Feature\Journal;

use App\Models\Journal\DaySignature;
use App\Models\Group;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DaySignatureTest extends TestCase
{
    use RefreshDatabase;

        public function test_sergeant_cannot_sign_day_of_another_group(): void
    {
        $group = $this->createGroup();
        $otherGroup = $this->createGroup();
        $sergeant = $this->createSergeant($group);

        $this->actingAs($sergeant)->post(route('journal.day-signatures.store'), [
            'group_id' => $otherGroup->id,
            'date' => now()->startOfWeek()->toDateString(),
        ])->assertForbidden();

        $this->assertDatabaseCount('journal_day_signatures', 0);
    }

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

    public function test_sergeant_signs_day(): void
    {
        $group = $this->createGroup();
        $sergeant = $this->createSergeant($group);

        $this->actingAs($sergeant)->post(route('journal.day-signatures.store'), [
            'group_id' => $group->id,
            'date' => now()->startOfWeek()->toDateString(),
        ])->assertRedirect();

        $signature = DaySignature::query()->firstOrFail();

        $this->assertEquals($sergeant->id, $signature->sergeant_id);
        $this->assertNotNull($signature->sergeant_signed_at);
        $this->assertNull($signature->commander_id);
        $this->assertNull($signature->commander_signed_at);
    }

    public function test_admin_signs_same_day_without_duplicate_row(): void
    {
        $group = $this->createGroup();
        $sergeant = $this->createSergeant($group);
        // В тестовой SQLite-базе роль 'commander' недоступна (CHECK-ограничение),
        // поэтому второй уровень подписи проверяем через 'admin'
        $commander = User::factory()->create(['role' => 'admin']);
        $date = now()->startOfWeek()->toDateString();

        $this->actingAs($sergeant)->post(route('journal.day-signatures.store'), [
            'group_id' => $group->id,
            'date' => $date,
        ])->assertRedirect();

        $this->actingAs($commander)->post(route('journal.day-signatures.store'), [
            'group_id' => $group->id,
            'date' => $date,
        ])->assertRedirect();

        $this->assertSame(1, DaySignature::query()->count());

        $signature = DaySignature::query()->firstOrFail();

        $this->assertEquals($sergeant->id, $signature->sergeant_id);
        $this->assertEquals($commander->id, $signature->commander_id);
        $this->assertNotNull($signature->commander_signed_at);
    }

    public function test_cadet_cannot_sign_day(): void
    {
        $group = $this->createGroup();
        $cadet = User::factory()->create(['role' => 'user']);

        $this->actingAs($cadet)->post(route('journal.day-signatures.store'), [
            'group_id' => $group->id,
            'date' => now()->startOfWeek()->toDateString(),
        ])->assertForbidden();

        $this->assertDatabaseCount('journal_day_signatures', 0);
    }

    public function test_signing_requires_existing_group_and_date(): void
    {
        $sergeant = User::factory()->create(['role' => 'sergeant']);

        $this->actingAs($sergeant)->post(route('journal.day-signatures.store'), [
            'group_id' => 999999,
        ])->assertSessionHasErrors(['group_id', 'date']);

        $this->assertDatabaseCount('journal_day_signatures', 0);
    }

    public function test_journal_page_contains_week_signatures(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup();
        $sergeant = $this->createSergeant($group);
        $date = now()->startOfWeek();

        $this->actingAs($sergeant)->post(route('journal.day-signatures.store'), [
            'group_id' => $group->id,
            'date' => $date->toDateString(),
        ])->assertRedirect();

        $response = $this->actingAs($sergeant)->get(route('journal.index', [
            'group_id' => $group->id,
            'week' => $date->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('signatures', function ($signatures) use ($date) {
            return $signatures->has($date->toDateString());
        });
    }
}