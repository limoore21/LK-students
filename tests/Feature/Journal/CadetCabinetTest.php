<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\Document;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Remark;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CadetCabinetTest extends TestCase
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

    /** Отметка напрямую в базу, без аудита */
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

    public function test_cadet_sees_own_marks_and_week_stats(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $statusN = Status::where('code', 'Н')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();
        $statusB = Status::where('code', 'Б')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();

        $this->mark($group, $cadet, $statusN, $monday->toDateString(), 1);
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 2);
        $this->mark($group, $cadet, $statusB, $tuesday->toDateString(), 1);

        $response = $this->actingAs($cadet)->get(route('journal.cabinet', [
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('weekTotals', ['total' => 3, 'excused' => 2, 'unexcused' => 1]);
        $response->assertViewHas('allTimeTotals', ['total' => 3, 'excused' => 2, 'unexcused' => 1]);
        $response->assertViewHas('recordsMap', fn ($recordsMap) => $recordsMap->count() === 3);
        $response->assertSee('Личная карточка');
        $response->assertSee('Мои отметки за неделю');
    }

    public function test_cadet_does_not_see_marks_of_other_cadets(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet('ИС-21');
        [$otherGroup, $otherCadet] = $this->createGroupWithCadet('ИС-22');
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek();
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 1);
        $this->mark($otherGroup, $otherCadet, $statusP, $monday->toDateString(), 1);

        $response = $this->actingAs($cadet)->get(route('journal.cabinet', [
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('weekTotals', ['total' => 1, 'excused' => 0, 'unexcused' => 1]);
        $response->assertDontSee($otherCadet->name);
    }

    public function test_cadet_sees_own_remarks_and_documents_only(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet('ИС-21');
        [$otherGroup, $otherCadet] = $this->createGroupWithCadet('ИС-22');
        $sergeant = $this->createSergeant($group);
        $statusB = Status::where('code', 'Б')->firstOrFail();

        Remark::create([
            'group_id' => $group->id,
            'user_id' => $cadet->id,
            'date' => now()->toDateString(),
            'text' => 'Опоздал на построение',
            'commander_id' => $sergeant->id,
        ]);

        Remark::create([
            'group_id' => $otherGroup->id,
            'user_id' => $otherCadet->id,
            'date' => now()->toDateString(),
            'text' => 'Чужое замечание',
        ]);

        Document::create([
            'user_id' => $cadet->id,
            'status_id' => $statusB->id,
            'file_path' => 'documents/demo.pdf',
            'date_from' => now()->toDateString(),
            'date_to' => now()->addDay()->toDateString(),
            'validation_status' => 'pending',
        ]);

        $response = $this->actingAs($cadet)->get(route('journal.cabinet'));

        $response->assertOk();
        $response->assertViewHas('remarks', fn ($remarks) => $remarks->count() === 1);
        $response->assertViewHas('documents', fn ($documents) => $documents->count() === 1);
        $response->assertViewHas('remarksCount', 1);
        $response->assertViewHas('documentsCount', 1);
        $response->assertSee('Опоздал на построение');
        $response->assertDontSee('Чужое замечание');
    }

    public function test_only_cadet_and_sergeant_can_open_cabinet(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $curator = User::factory()->create(['role' => 'curator']);
        $commander = User::factory()->create(['role' => 'commander']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($cadet)->get(route('journal.cabinet'))->assertOk();
        $this->actingAs($sergeant)->get(route('journal.cabinet'))->assertOk();
        $this->actingAs($curator)->get(route('journal.cabinet'))->assertForbidden();
        $this->actingAs($commander)->get(route('journal.cabinet'))->assertForbidden();
        $this->actingAs($admin)->get(route('journal.cabinet'))->assertForbidden();
    }

    public function test_sergeant_sees_own_marks_only(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek();
        $this->mark($group, $sergeant, $statusP, $monday->toDateString(), 1);
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 2);

        $response = $this->actingAs($sergeant)->get(route('journal.cabinet', [
            'week' => $monday->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('weekTotals', ['total' => 1, 'excused' => 0, 'unexcused' => 1]);
        $response->assertDontSee($cadet->name);
    }

    public function test_cadet_without_group_sees_message(): void
    {
        $this->seed(StatusSeeder::class);
        $cadet = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($cadet)->get(route('journal.cabinet'));

        $response->assertOk();
        $response->assertViewHas('groupId', null);
        $response->assertSee('Вы пока не прикреплены к группе');
    }

    public function test_week_filter_shows_only_selected_week(): void
    {
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $statusP = Status::where('code', 'П')->firstOrFail();

        $monday = now()->startOfWeek();
        $this->mark($group, $cadet, $statusP, $monday->toDateString(), 1);

        $response = $this->actingAs($cadet)->get(route('journal.cabinet', [
            'week' => $monday->copy()->subWeek()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('weekTotals', ['total' => 0, 'excused' => 0, 'unexcused' => 0]);
        $response->assertViewHas('allTimeTotals', ['total' => 1, 'excused' => 0, 'unexcused' => 1]);
    }
}