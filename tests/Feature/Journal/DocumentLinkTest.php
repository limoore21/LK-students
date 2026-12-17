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
 * Связь отметки с документом (справкой, рапортом).
 *
 * При правке отметки из журнала связь с документом должна сохраняться,
 * иначе документ «отцепляется» от журнала и при изменении документа
 * такая отметка уже не пересчитывается.
 */
class DocumentLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(StatusSeeder::class);
    }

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

    private function createCurator(Group $group): User
    {
        $curator = User::factory()->create(['role' => 'curator']);

        $group->update(['curator_id' => $curator->id]);

        return $curator;
    }

    private function upload(User $cadet, Status $status, string $from, string $to): Document
    {
        $this->actingAs($cadet)->post(route('journal.documents.store'), [
            'status_id' => $status->id,
            'file' => UploadedFile::fake()->create('spravka.pdf', 100, 'application/pdf'),
            'date_from' => $from,
            'date_to' => $to,
        ])->assertRedirect();

        return Document::query()->latest('id')->firstOrFail();
    }

    /** Одобрить документ: журнал заполняется отметками со ссылкой на документ */
    private function approve(User $actor, Document $document): void
    {
        $this->actingAs($actor)
            ->post(route('journal.documents.approve', $document))
            ->assertRedirect();
    }

    public function test_editing_mark_keeps_document_link(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $curator = $this->createCurator($group);
        $statusB = Status::where('code', 'Б')->firstOrFail();
        $statusP = Status::where('code', 'П')->firstOrFail();

        $from = now()->startOfWeek();
        $document = $this->upload($cadet, $statusB, $from->toDateString(), $from->copy()->addDays(2)->toDateString());

        $this->approve($curator, $document);

        // 3 дня (Пн–Ср) × 6 пар = 18 отметок, все со ссылкой на документ
        $this->assertSame(18, JournalRecord::query()->where('document_id', $document->id)->count());

        $record = JournalRecord::query()
            ->where('document_id', $document->id)
            ->orderBy('date')
            ->orderBy('lesson_number')
            ->firstOrFail();

        $this->actingAs($curator)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $record->date->toDateString(),
            'lesson_number' => $record->lesson_number,
            'subject_name' => 'Тактическая подготовка',
            'status_id' => $statusP->id,
        ])->assertRedirect();

        $record->refresh();

        $this->assertSame($statusP->id, $record->status_id);
        $this->assertSame($document->id, $record->document_id);
        $this->assertSame('Тактическая подготовка', $record->subject_name);

        // Повторная правка тоже не сбрасывает связь
        $this->actingAs($curator)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $record->date->toDateString(),
            'lesson_number' => $record->lesson_number,
            'subject_name' => 'Тактическая подготовка',
            'status_id' => $statusB->id,
        ])->assertRedirect();

        $record->refresh();

        $this->assertSame($statusB->id, $record->status_id);
        $this->assertSame($document->id, $record->document_id);
    }

    public function test_new_mark_has_no_document_link(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $curator = $this->createCurator($group);
        $statusB = Status::where('code', 'Б')->firstOrFail();
        $statusN = Status::where('code', 'Н')->firstOrFail();

        $from = now()->startOfWeek();
        $document = $this->upload($cadet, $statusB, $from->toDateString(), $from->toDateString());

        $this->approve($curator, $document);

        // Четверг — вне периода документа, поэтому отметка новая и без ссылки
        $date = $from->copy()->addDays(3)->toDateString();

        $this->actingAs($curator)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $date,
            'lesson_number' => 1,
            'subject_name' => 'Строевая подготовка',
            'status_id' => $statusN->id,
        ])->assertRedirect();

        $record = JournalRecord::query()
            ->where('user_id', $cadet->id)
            ->whereDate('date', $date)
            ->where('lesson_number', 1)
            ->firstOrFail();

        $this->assertNull($record->document_id);
    }

    public function test_removing_mark_deletes_it_and_keeps_audit(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $curator = $this->createCurator($group);
        $statusB = Status::where('code', 'Б')->firstOrFail();

        $from = now()->startOfWeek();
        $document = $this->upload($cadet, $statusB, $from->toDateString(), $from->toDateString());

        $this->approve($curator, $document);

        $record = JournalRecord::query()
            ->where('document_id', $document->id)
            ->orderBy('lesson_number')
            ->firstOrFail();

        $this->actingAs($curator)->post(route('journal.attendance.store'), [
            'user_id' => $cadet->id,
            'group_id' => $group->id,
            'date' => $record->date->toDateString(),
            'lesson_number' => $record->lesson_number,
            'subject_name' => 'Тактическая подготовка',
            'status_id' => null,
        ])->assertRedirect();

        $this->assertDatabaseMissing('journal_records', ['id' => $record->id]);
        $this->assertDatabaseHas('journal_logs', [
            'record_id' => null,
            'action' => 'deleted',
            'old_status' => 'Болезнь',
            'new_status' => 'Присутствует',
            'cadet_name' => $cadet->name,
        ]);
    }
}