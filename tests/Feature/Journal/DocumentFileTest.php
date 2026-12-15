<?php

namespace Tests\Feature\Journal;

use App\Models\Group;
use App\Models\Journal\Document;
use App\Models\Journal\Status;
use App\Models\User;
use Database\Seeders\Journal\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentFileTest extends TestCase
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

    /** Документ с настоящим файлом на диске public */
    private function createDocument(User $cadet): Document
    {
        $path = UploadedFile::fake()
            ->create('spravka.pdf', 20, 'application/pdf')
            ->store('documents', 'public');

        return Document::create([
            'user_id' => $cadet->id,
            'status_id' => Status::where('code', 'Б')->firstOrFail()->id,
            'file_path' => $path,
            'date_from' => now()->toDateString(),
            'date_to' => now()->addDay()->toDateString(),
            'validation_status' => 'pending',
        ]);
    }

    public function test_cadet_can_open_own_document_file(): void
    {
        Storage::fake('public');
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $document = $this->createDocument($cadet);

        $response = $this->actingAs($cadet)->get(route('journal.documents.file', $document));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('inline', (string) $response->headers->get('content-disposition'));
    }

    public function test_cadet_can_download_own_document_file(): void
    {
        Storage::fake('public');
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $document = $this->createDocument($cadet);

        $response = $this->actingAs($cadet)->get(route('journal.documents.file', [
            'document' => $document,
            'download' => 1,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
    }

    public function test_cadet_cannot_open_foreign_document_file(): void
    {
        Storage::fake('public');
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        [$otherGroup, $otherCadet] = $this->createGroupWithCadet('ИС-22');
        $document = $this->createDocument($otherCadet);

        $this->actingAs($cadet)
            ->get(route('journal.documents.file', $document))
            ->assertForbidden();
    }

    public function test_sergeant_can_open_document_file_of_own_group_only(): void
    {
        Storage::fake('public');
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet('ИС-21');
        [$otherGroup, $otherCadet] = $this->createGroupWithCadet('ИС-22');
        $sergeant = $this->createSergeant($group);

        $own = $this->createDocument($cadet);
        $foreign = $this->createDocument($otherCadet);

        $this->actingAs($sergeant)
            ->get(route('journal.documents.file', $own))
            ->assertOk();

        $this->actingAs($sergeant)
            ->get(route('journal.documents.file', $foreign))
            ->assertForbidden();
    }

    public function test_missing_file_returns_not_found(): void
    {
        Storage::fake('public');
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();

        $document = Document::create([
            'user_id' => $cadet->id,
            'status_id' => Status::where('code', 'Б')->firstOrFail()->id,
            'file_path' => 'documents/missing.pdf',
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'validation_status' => 'pending',
        ]);

        $this->actingAs($cadet)
            ->get(route('journal.documents.file', $document))
            ->assertNotFound();
    }

    public function test_documents_page_has_view_button_and_modal(): void
    {
        Storage::fake('public');
        $this->seed(StatusSeeder::class);
        [$group, $cadet] = $this->createGroupWithCadet();
        $document = $this->createDocument($cadet);

        $response = $this->actingAs($cadet)->get(route('journal.documents.index'));

        $response->assertOk();
        $response->assertSee('Просмотр');
        $response->assertSee('document-modal');
        $response->assertSee('data-kind="pdf"', false);
        $response->assertSee(route('journal.documents.file', $document));
    }
}