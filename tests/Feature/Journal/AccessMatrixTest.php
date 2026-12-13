<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\DaySignature;
use App\Models\Journal\Document;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    private function createGroup(string $name): Group
    {
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение ' . $name,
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

    private function createCurator(Group $group): User
    {
        $curator = User::factory()->create(['role' => 'curator']);

        $group->update(['curator_id' => $curator->id]);

        return $curator;
    }

    private function createCommander(Group $group): User
    {
        $commander = User::factory()->create(['role' => 'commander']);

        DB::table('companies')
            ->where('id', $group->company_id)
            ->update(['commander_id' => $commander->id]);

        return $commander;
    }

    private function createDocument(User $cadet, Status $status): Document
    {
        return Document::create([
            'user_id' => $cadet->id,
            'status_id' => $status->id,
            'file_path' => 'documents/demo.pdf',
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'validation_status' => 'pending',
        ]);
    }

    private function attendancePayload(Group $group, User $cadet, string $date, int $statusId): array
    {
        return [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Занятие 1',
            'status_id' => $statusId,
        ];
    }

    private function remarkPayload(Group $group, string $date): array
    {
        return [
            'group_id' => $group->id,
            'user_id' => null,
            'date' => $date,
            'text' => 'Замечание для проверки прав',
        ];
    }

    public function test_cadet_has_no_access_to_journal(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Тестов');
        $statusN = Status::where('code', 'Н')->firstOrFail();
        $date = now()->toDateString();

        $this->actingAs($cadet)->get(route('journal.index'))->assertForbidden();
        $this->actingAs($cadet)->get(route('journal.remarks.index'))->assertForbidden();
        $this->actingAs($cadet)->post(route('journal.attendance.store'), $this->attendancePayload($group, $cadet, $date, $statusN->id))->assertForbidden();
        $this->actingAs($cadet)->post(route('journal.remarks.store'), $this->remarkPayload($group, $date))->assertForbidden();
        $this->actingAs($cadet)->post(route('journal.day-signatures.store'), ['group_id' => $group->id, 'date' => $date])->assertForbidden();

        $this->assertDatabaseCount('journal_records', 0);
        $this->assertDatabaseCount('remarks', 0);
        $this->assertDatabaseCount('journal_day_signatures', 0);
    }

    public function test_cadet_sees_only_own_documents(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Первый');
        $other = $this->createCadet($group, 'Курсант Второй');
        $status = Status::where('code', 'Б')->firstOrFail();

        $own = $this->createDocument($cadet, $status);
        $foreign = $this->createDocument($other, $status);

        $response = $this->actingAs($cadet)->get(route('journal.documents.index'));

        $response->assertOk();
        $response->assertViewHas('documents', function ($documents) use ($own) {
            return $documents->count() === 1
                && $documents->first()->id === $own->id;
        });

        $this->actingAs($cadet)->post(route('journal.documents.approve', $own))->assertForbidden();
        $this->actingAs($cadet)->post(route('journal.documents.approve', $foreign))->assertForbidden();
    }

    public function test_sergeant_works_only_with_own_group(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $otherCadet = $this->createCadet($otherGroup, 'Курсант Чужой Группы');
        $sergeant = $this->createSergeant($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();
        $date = now()->toDateString();

        // Своя группа: журнал, отметки, замечания, подпись старшины
        $this->actingAs($sergeant)->get(route('journal.index', ['group_id' => $group->id]))->assertOk();
        $this->actingAs($sergeant)->post(route('journal.attendance.store'), $this->attendancePayload($group, $cadet, $date, $statusN->id))->assertRedirect();
        $this->actingAs($sergeant)->post(route('journal.remarks.store'), $this->remarkPayload($group, $date))->assertRedirect();
        $this->actingAs($sergeant)->post(route('journal.day-signatures.store'), ['group_id' => $group->id, 'date' => $date])->assertRedirect();

        $signature = DaySignature::query()->where('group_id', $group->id)->firstOrFail();
        $this->assertNotNull($signature->sergeant_signed_at);
        $this->assertNull($signature->commander_signed_at);

        // Чужая группа: всё запрещено
        $this->actingAs($sergeant)->get(route('journal.index', ['group_id' => $otherGroup->id]))->assertForbidden();
        $this->actingAs($sergeant)->post(route('journal.attendance.store'), $this->attendancePayload($otherGroup, $otherCadet, $date, $statusN->id))->assertForbidden();
        $this->actingAs($sergeant)->post(route('journal.remarks.store'), $this->remarkPayload($otherGroup, $date))->assertForbidden();
        $this->actingAs($sergeant)->post(route('journal.day-signatures.store'), ['group_id' => $otherGroup->id, 'date' => $date])->assertForbidden();

        $this->assertDatabaseCount('journal_records', 1);
        $this->assertDatabaseCount('remarks', 1);
        $this->assertDatabaseCount('journal_day_signatures', 1);
    }

    public function test_curator_views_and_remarks_but_does_not_edit_or_sign(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $curator = $this->createCurator($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();
        $date = now()->toDateString();

        $this->actingAs($curator)->get(route('journal.index', ['group_id' => $group->id]))->assertOk();
        $this->actingAs($curator)->post(route('journal.remarks.store'), $this->remarkPayload($group, $date))->assertRedirect();

        $this->actingAs($curator)->post(route('journal.attendance.store'), $this->attendancePayload($group, $cadet, $date, $statusN->id))->assertForbidden();
        $this->actingAs($curator)->post(route('journal.day-signatures.store'), ['group_id' => $group->id, 'date' => $date])->assertForbidden();
        $this->actingAs($curator)->get(route('journal.index', ['group_id' => $otherGroup->id]))->assertForbidden();

        $this->assertDatabaseCount('journal_records', 0);
        $this->assertDatabaseCount('remarks', 1);
        $this->assertDatabaseCount('journal_day_signatures', 0);
    }

    public function test_commander_views_remarks_and_signs_but_does_not_edit_marks(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $commander = $this->createCommander($group);
        $statusN = Status::where('code', 'Н')->firstOrFail();
        $date = now()->toDateString();

        $this->actingAs($commander)->get(route('journal.index', ['group_id' => $group->id]))->assertOk();
        $this->actingAs($commander)->post(route('journal.remarks.store'), $this->remarkPayload($group, $date))->assertRedirect();
        $this->actingAs($commander)->post(route('journal.day-signatures.store'), ['group_id' => $group->id, 'date' => $date])->assertRedirect();

        $signature = DaySignature::query()->where('group_id', $group->id)->firstOrFail();
        $this->assertNotNull($signature->commander_signed_at);

        $this->actingAs($commander)->post(route('journal.attendance.store'), $this->attendancePayload($group, $cadet, $date, $statusN->id))->assertForbidden();
        $this->actingAs($commander)->get(route('journal.index', ['group_id' => $otherGroup->id]))->assertForbidden();

        $this->assertDatabaseCount('journal_records', 0);
        $this->assertDatabaseCount('remarks', 1);
        $this->assertDatabaseCount('journal_day_signatures', 1);
    }

    public function test_admin_can_do_everything(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $admin = User::factory()->create(['role' => 'admin']);
        $statusN = Status::where('code', 'Н')->firstOrFail();
        $date = now()->toDateString();

        $this->actingAs($admin)->get(route('journal.index', ['group_id' => $group->id]))->assertOk();
        $this->actingAs($admin)->post(route('journal.attendance.store'), $this->attendancePayload($group, $cadet, $date, $statusN->id))->assertRedirect();
        $this->actingAs($admin)->post(route('journal.remarks.store'), $this->remarkPayload($group, $date))->assertRedirect();
        $this->actingAs($admin)->post(route('journal.day-signatures.store'), ['group_id' => $group->id, 'date' => $date])->assertRedirect();

        $signature = DaySignature::query()->where('group_id', $group->id)->firstOrFail();
        $this->assertNotNull($signature->commander_signed_at);

        $this->assertDatabaseCount('journal_records', 1);
        $this->assertDatabaseCount('remarks', 1);
        $this->assertDatabaseCount('journal_day_signatures', 1);
    }

    public function test_documents_are_approved_by_sergeant_curator_and_admin_only(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $otherCadet = $this->createCadet($otherGroup, 'Курсант Чужой Группы');
        $sergeant = $this->createSergeant($group);
        $curator = $this->createCurator($group);
        $commander = $this->createCommander($group);
        $admin = User::factory()->create(['role' => 'admin']);
        $status = Status::where('code', 'Б')->firstOrFail();

        $own = $this->createDocument($cadet, $status);
        $foreign = $this->createDocument($otherCadet, $status);

        // Сотрудник видит документы только своих групп, админ — все
        $response = $this->actingAs($sergeant)->get(route('journal.documents.index'));
        $response->assertOk();
        $response->assertViewHas('documents', function ($documents) use ($own) {
            return $documents->count() === 1
                && $documents->first()->id === $own->id;
        });

        $response = $this->actingAs($admin)->get(route('journal.documents.index'));
        $response->assertOk();
        $response->assertViewHas('documents', fn ($documents) => $documents->count() === 2);

        // Одобрить документ своей группы может старшина, куратор и админ
        foreach ([$sergeant, $curator, $admin] as $actor) {
            $document = $this->createDocument($cadet, $status);

            $this->actingAs($actor)->post(route('journal.documents.approve', $document))->assertRedirect();

            $this->assertSame('approved', $document->fresh()->validation_status);
        }

        // Командир роты и курсант одобрять не могут
        $this->actingAs($commander)->post(route('journal.documents.approve', $own))->assertForbidden();
        $this->actingAs($cadet)->post(route('journal.documents.approve', $own))->assertForbidden();

        // Документ чужой группы одобряет только админ
        $this->actingAs($sergeant)->post(route('journal.documents.approve', $foreign))->assertForbidden();
        $this->actingAs($curator)->post(route('journal.documents.approve', $foreign))->assertForbidden();
        $this->actingAs($commander)->post(route('journal.documents.approve', $foreign))->assertForbidden();
        $this->actingAs($admin)->post(route('journal.documents.approve', $foreign))->assertRedirect();
    }
}