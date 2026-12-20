<?php

namespace Tests\Feature\Journal;

use App\Models\Journal\Document;
use App\Models\Group;
use App\Models\Journal\JournalLog;
use App\Models\Journal\JournalRecord;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTest extends TestCase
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

    public function test_cadet_can_upload_document(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $status = Status::where('code', 'Б')->firstOrFail();

        $from = now()->startOfWeek()->toDateString();
        $to = now()->startOfWeek()->addDays(2)->toDateString();

        $document = $this->upload($cadet, $status, $from, $to);

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'user_id' => $cadet->id,
            'status_id' => $status->id,
            'validation_status' => 'pending',
        ]);

        $this->assertTrue(Storage::disk('public')->exists($document->file_path));
    }

    public function test_cadet_sees_only_own_documents(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $other = User::factory()->create(['role' => 'user']);
        $status = Status::where('code', 'Б')->firstOrFail();

        $from = now()->startOfWeek()->toDateString();

        $this->upload($cadet, $status, $from, $from);
        $this->upload($other, $status, $from, $from);

        $response = $this->actingAs($cadet)->get(route('journal.documents.index'));

        $response->assertOk();
        $response->assertViewHas('documents', function ($documents) use ($cadet) {
            return $documents->count() === 1
                && $documents->first()->user_id === $cadet->id;
        });
    }

    /** Курсант со страницы документов возвращается в «Мой журнал», а не в журнал группы (403) */
    public function test_cadet_documents_page_links_back_to_cabinet(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();

        $response = $this->actingAs($cadet)->get(route('journal.documents.index'));

        $response->assertOk();
        $response->assertSee('href="'.route('journal.cabinet').'"', false);
        $response->assertDontSee('href="'.route('journal.index').'"', false);
    }

    /** Сотрудник со страницы документов возвращается в журнал группы */
    public function test_sergeant_documents_page_links_back_to_journal(): void
    {
        [$group] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);

        $response = $this->actingAs($sergeant)->get(route('journal.documents.index'));

        $response->assertOk();
        $response->assertSee('href="'.route('journal.index').'"', false);
        $response->assertDontSee('href="'.route('journal.cabinet').'"', false);
    }

    public function test_rejected_document_does_not_fill_journal(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $status = Status::where('code', 'Б')->firstOrFail();

        $from = now()->startOfWeek();
        $document = $this->upload($cadet, $status, $from->toDateString(), $from->copy()->addDays(2)->toDateString());

        $this->actingAs($sergeant)
            ->post(route('journal.documents.reject', $document))
            ->assertRedirect();

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'validation_status' => 'rejected',
        ]);

        $this->assertDatabaseCount('journal_records', 0);
        $this->assertDatabaseCount('journal_logs', 0);
    }

    public function test_approval_autofills_journal_and_writes_audit(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $status = Status::where('code', 'Б')->firstOrFail();

        $from = now()->startOfWeek();
        $document = $this->upload($cadet, $status, $from->toDateString(), $from->copy()->addDays(2)->toDateString());

        $this->actingAs($sergeant)
            ->post(route('journal.documents.approve', $document))
            ->assertRedirect();

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'validation_status' => 'approved',
        ]);

        // 3 дня (Пн–Ср) × 6 пар = 18 отметок
        $this->assertSame(18, JournalRecord::query()->count());
        $this->assertSame(18, JournalRecord::query()->where('document_id', $document->id)->count());
        $this->assertSame(18, JournalRecord::query()->where('status_id', $status->id)->count());

        // Каждая отметка записана в аудит
        $this->assertSame(18, JournalLog::query()->where('action', 'created')->count());
        $this->assertDatabaseHas('journal_logs', [
            'user_id' => $sergeant->id,
            'action' => 'created',
            'old_status' => 'Присутствует',
            'new_status' => 'Болезнь',
        ]);
    }

    public function test_repeated_approval_does_not_duplicate_records(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $status = Status::where('code', 'Б')->firstOrFail();

        $from = now()->startOfWeek();
        $document = $this->upload($cadet, $status, $from->toDateString(), $from->copy()->addDays(2)->toDateString());

        $this->actingAs($sergeant)->post(route('journal.documents.approve', $document))->assertRedirect();
        $this->actingAs($sergeant)->post(route('journal.documents.approve', $document))->assertRedirect();

        $this->assertSame(18, JournalRecord::query()->count());
    }

    public function test_cadet_cannot_approve_document(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $status = Status::where('code', 'Б')->firstOrFail();

        $from = now()->startOfWeek()->toDateString();
        $document = $this->upload($cadet, $status, $from, $from);

        $this->actingAs($cadet)
            ->post(route('journal.documents.approve', $document))
            ->assertForbidden();

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'validation_status' => 'pending',
        ]);
        $this->assertDatabaseCount('journal_records', 0);
    }

    public function test_upload_with_forbidden_format_fails_validation(): void
    {
        [$group, $cadet] = $this->createGroupWithCadet();
        $status = Status::where('code', 'Б')->firstOrFail();

        $from = now()->startOfWeek()->toDateString();

        $this->actingAs($cadet)->post(route('journal.documents.store'), [
            'status_id' => $status->id,
            'file' => UploadedFile::fake()->create('spravka.txt', 10, 'text/plain'),
            'date_from' => $from,
            'date_to' => $from,
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_sergeant_cannot_approve_document_of_cadet_without_group(): void
    {
        [$group, $cadetInGroup] = $this->createGroupWithCadet();
        $sergeant = $this->createSergeant($group);
        $cadetWithoutGroup = User::factory()->create(['role' => 'user']);
        $status = Status::where('code', 'Б')->firstOrFail();

        $from = now()->startOfWeek();
        $document = $this->upload($cadetWithoutGroup, $status, $from->toDateString(), $from->copy()->addDays(2)->toDateString());

        $this->actingAs($sergeant)
            ->post(route('journal.documents.approve', $document))
            ->assertForbidden();

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'validation_status' => 'pending',
        ]);
        $this->assertDatabaseCount('journal_records', 0);
    }
}