<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Учебное отделение: журналы всех групп только для просмотра, экспорт доступен */
class StudyOfficeAccessTest extends TestCase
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

    public function test_study_office_opens_journal_of_any_group(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $cadet = $this->createCadet($group, 'Курсант Тестов');
        $office = User::factory()->create(['role' => 'study_office']);

        $this->actingAs($office)
            ->get(route('journal.index', ['group_id' => $group->id]))
            ->assertOk()
            ->assertSee($cadet->name)
            ->assertSee($otherGroup->name);

        $this->actingAs($office)
            ->get(route('journal.index', ['group_id' => $otherGroup->id]))
            ->assertOk();
    }

    public function test_study_office_cannot_change_attendance(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Тестов');
        $office = User::factory()->create(['role' => 'study_office']);
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $this->actingAs($office)
            ->post(route('journal.attendance.store'), [
                'user_id' => $cadet->id,
                'group_id' => $group->id,
                'date' => now()->toDateString(),
                'lesson_number' => 1,
                'subject_name' => 'Занятие 1',
                'status_id' => $statusN->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('journal_records', 0);
    }

    public function test_study_office_can_export_journal(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $this->createCadet($group, 'Курсант Тестов');
        $office = User::factory()->create(['role' => 'study_office']);

        $response = $this->actingAs($office)->get(route('journal.export', [
            'group_id' => $group->id,
            'period' => 'week',
            'week' => now()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_study_office_has_no_access_to_remarks_and_signing(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $office = User::factory()->create(['role' => 'study_office']);
        $date = now()->toDateString();

        $this->actingAs($office)->get(route('journal.remarks.index'))->assertForbidden();
        $this->actingAs($office)->post(route('journal.remarks.store'), [
            'group_id' => $group->id,
            'date' => $date,
            'text' => 'Замечание от учебного отделения',
        ])->assertForbidden();
        $this->actingAs($office)->post(route('journal.day-signatures.store'), [
            'group_id' => $group->id,
            'date' => $date,
        ])->assertForbidden();

        $this->assertDatabaseCount('remarks', 0);
        $this->assertDatabaseCount('journal_day_signatures', 0);
    }
}