<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\Document;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Редактирование документа: тип, период, файл.
 * Право на изменение есть только у куратора своей группы и админа.
 */
class DocumentUpdateTest extends TestCase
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

    private function createDocument(User $cadet, Status $status, string $dateFrom, string $dateTo): Document
    {
        return Document::create([
            'user_id' => $cadet->id,
            'status_id' => $status->id,
            'file_path' => 'documents/demo.pdf',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'validation_status' => 'pending',
        ]);
    }

    // --- Страница изменения ---------------------------------------------------

    public function test_curator_and_admin_can_open_edit_page(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $curator = $this->createCurator($group);
        $admin = User::factory()->create(['role' => 'admin']);
        $status = Status::where('code', 'Б')->firstOrFail();
        $document = $this->createDocument($cadet, $status, now()->toDateString(), now()->toDateString());

        $this->actingAs($curator)
            ->get(route('journal.documents.edit', $document))
            ->assertOk()
            ->assertSee('Изменить документ');

        $this->actingAs($admin)
            ->get(route('journal.documents.edit', $document))
            ->assertOk();
    }

    public function test_sergeant_commander_and_cadet_cannot_open_edit_page(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $sergeant = $this->createSergeant($group);
        $commander = $this->createCommander($group);
        $status = Status::where('code', 'Б')->firstOrFail();
        $document = $this->createDocument($cadet, $status, now()->toDateString(), now()->toDateString());

        foreach ([$sergeant, $commander, $cadet] as $actor) {
            $this->actingAs($actor)
                ->get(route('journal.documents.edit', $document))
                ->assertForbidden();
        }
    }

    public function test_curator_cannot_open_edit_page_of_foreign_group(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $otherCadet = $this->createCadet($otherGroup, 'Курсант Чужой Группы');
        $curator = $this->createCurator($group);
        $status = Status::where('code', 'Б')->firstOrFail();
        $document = $this->createDocument($otherCadet, $status, now()->toDateString(), now()->toDateString());

        $this->actingAs($curator)
            ->get(route('journal.documents.edit', $document))
            ->assertForbidden();
    }

    public function test_edit_link_is_shown_only_to_curator_and_admin(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $sergeant = $this->createSergeant($group);
        $curator = $this->createCurator($group);
        $admin = User::factory()->create(['role' => 'admin']);
        $status = Status::where('code', 'Б')->firstOrFail();
        $document = $this->createDocument($cadet, $status, now()->toDateString(), now()->toDateString());

        $editUrl = route('journal.documents.edit', $document);

        $this->actingAs($curator)
            ->get(route('journal.documents.index'))
            ->assertOk()
            ->assertSee($editUrl, false);

        $this->actingAs($admin)
            ->get(route('journal.documents.index'))
            ->assertOk()
            ->assertSee($editUrl, false);

        $this->actingAs($sergeant)
            ->get(route('journal.documents.index'))
            ->assertOk()
            ->assertDontSee($editUrl, false);
    }

    // --- Сохранение -----------------------------------------------------------

    public function test_curator_updates_type_and_period_without_new_file(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $curator = $this->createCurator($group);

        $statusB = Status::where('code', 'Б')->firstOrFail();
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();

        $document = $this->createDocument($cadet, $statusB, $monday->toDateString(), $monday->toDateString());

        $response = $this->actingAs($curator)->put(route('journal.documents.update', $document), [
            'status_id' => $statusN->id,
            'date_from' => $monday->toDateString(),
            'date_to' => $tuesday->toDateString(),
        ]);

        $response->assertRedirect(route('journal.documents.index'));
        $response->assertSessionHas('status', 'Документ изменён.');

        $document->refresh();

        $this->assertSame($statusN->id, $document->status_id);
        $this->assertSame($monday->toDateString(), $document->date_from->toDateString());
        $this->assertSame($tuesday->toDateString(), $document->date_to->toDateString());
        // Файл не меняли — остался прежний
        $this->assertSame('documents/demo.pdf', $document->file_path);
        $this->assertSame('pending', $document->validation_status);
    }

    public function test_curator_replaces_file_and_old_file_is_deleted(): void
    {
        Storage::fake('public');

        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $curator = $this->createCurator($group);
        $status = Status::where('code', 'Б')->firstOrFail();

        $oldPath = 'documents/old.pdf';
        Storage::disk('public')->put($oldPath, 'old content');

        $document = Document::create([
            'user_id' => $cadet->id,
            'status_id' => $status->id,
            'file_path' => $oldPath,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'validation_status' => 'pending',
        ]);

        $response = $this->actingAs($curator)->put(route('journal.documents.update', $document), [
            'status_id' => $status->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'file' => UploadedFile::fake()->create('new.pdf', 120, 'application/pdf'),
        ]);

        $response->assertRedirect(route('journal.documents.index'));

        $document->refresh();

        $this->assertNotSame($oldPath, $document->file_path);
        $this->assertSame('pdf', $document->fileExtension());
        Storage::disk('public')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_updating_approved_document_recalculates_journal(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $sergeant = $this->createSergeant($group);
        $curator = $this->createCurator($group);

        $statusB = Status::where('code', 'Б')->firstOrFail();
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();
        $wednesday = $monday->copy()->addDays(2);

        $document = $this->createDocument($cadet, $statusB, $monday->toDateString(), $tuesday->toDateString());

        // Старшина одобряет документ: журнал заполняется за два дня, по 6 пар
        $this->actingAs($sergeant)
            ->post(route('journal.documents.approve', $document))
            ->assertRedirect();

        $this->assertSame(12, JournalRecord::query()->where('document_id', $document->id)->count());

        // Куратор переносит период на один день и меняет тип документа
        $this->actingAs($curator)->put(route('journal.documents.update', $document), [
            'status_id' => $statusN->id,
            'date_from' => $wednesday->toDateString(),
            'date_to' => $wednesday->toDateString(),
        ])->assertRedirect(route('journal.documents.index'));

        $records = JournalRecord::query()->where('document_id', $document->id)->get();

        $this->assertCount(6, $records);
        $this->assertSame($statusN->id, $records->first()->status_id);
        $this->assertSame($wednesday->toDateString(), $records->first()->date->toDateString());
        $this->assertSame('approved', $document->fresh()->validation_status);

        // Отметок за старый период не осталось
        $this->assertSame(0, JournalRecord::query()
            ->where('user_id', $cadet->id)
            ->whereDate('date', $monday->toDateString())
            ->count());
    }

    public function test_update_fails_when_period_is_wrong(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $curator = $this->createCurator($group);
        $status = Status::where('code', 'Б')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();

        $document = $this->createDocument($cadet, $status, $monday->toDateString(), $monday->toDateString());

        $response = $this->actingAs($curator)->put(route('journal.documents.update', $document), [
            'status_id' => $status->id,
            'date_from' => $tuesday->toDateString(),
            'date_to' => $monday->toDateString(),
        ]);

        $response->assertSessionHasErrors(['date_to']);

        $document->refresh();

        $this->assertSame($monday->toDateString(), $document->date_from->toDateString());
        $this->assertSame($monday->toDateString(), $document->date_to->toDateString());
    }

    public function test_update_rejects_forbidden_file_format(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $curator = $this->createCurator($group);
        $status = Status::where('code', 'Б')->firstOrFail();
        $document = $this->createDocument($cadet, $status, now()->toDateString(), now()->toDateString());

        $response = $this->actingAs($curator)->put(route('journal.documents.update', $document), [
            'status_id' => $status->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'file' => UploadedFile::fake()->create('note.txt', 10, 'text/plain'),
        ]);

        $response->assertSessionHasErrors(['file']);
        $this->assertSame('documents/demo.pdf', $document->fresh()->file_path);
    }

    public function test_update_rejects_file_larger_than_5_mb(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $curator = $this->createCurator($group);
        $status = Status::where('code', 'Б')->firstOrFail();
        $document = $this->createDocument($cadet, $status, now()->toDateString(), now()->toDateString());

        $response = $this->actingAs($curator)->put(route('journal.documents.update', $document), [
            'status_id' => $status->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'file' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors(['file']);
        $this->assertSame('documents/demo.pdf', $document->fresh()->file_path);
    }

    // --- Права на сохранение --------------------------------------------------

    public function test_only_curator_and_admin_can_update_document(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $cadet = $this->createCadet($group, 'Курсант Своей Группы');
        $sergeant = $this->createSergeant($group);
        $commander = $this->createCommander($group);
        $curator = $this->createCurator($group);
        $admin = User::factory()->create(['role' => 'admin']);

        $statusB = Status::where('code', 'Б')->firstOrFail();
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $monday = now()->startOfWeek();
        $tuesday = $monday->copy()->addDay();

        $document = $this->createDocument($cadet, $statusB, $monday->toDateString(), $monday->toDateString());

        $payload = [
            'status_id' => $statusN->id,
            'date_from' => $monday->toDateString(),
            'date_to' => $tuesday->toDateString(),
        ];

        foreach ([$sergeant, $commander, $cadet] as $actor) {
            $this->actingAs($actor)
                ->put(route('journal.documents.update', $document), $payload)
                ->assertForbidden();
        }

        $this->assertSame($statusB->id, $document->fresh()->status_id);

        $this->actingAs($admin)
            ->put(route('journal.documents.update', $document), $payload)
            ->assertRedirect(route('journal.documents.index'));

        $this->assertSame($statusN->id, $document->fresh()->status_id);
    }

    public function test_curator_cannot_update_document_of_foreign_group(): void
    {
        $this->seed(StatusSeeder::class);
        $group = $this->createGroup('ИС-21');
        $otherGroup = $this->createGroup('ИС-22');
        $otherCadet = $this->createCadet($otherGroup, 'Курсант Чужой Группы');
        $curator = $this->createCurator($group);

        $statusB = Status::where('code', 'Б')->firstOrFail();
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $document = $this->createDocument($otherCadet, $statusB, now()->toDateString(), now()->toDateString());

        $this->actingAs($curator)->put(route('journal.documents.update', $document), [
            'status_id' => $statusN->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ])->assertForbidden();

        $this->assertSame($statusB->id, $document->fresh()->status_id);
    }
}