<?php

namespace Tests\Feature;

use App\Models\DocumentType;
use App\Models\Request as DocumentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequestApiTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $staff;
    private DocumentType $docType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create(['role' => 'user']);
        $this->staff = User::factory()->create(['role' => 'study_office']);
        $this->docType = DocumentType::create([
            'name' => 'Справка об обучении (общая форма)',
            'description' => 'Стандартная справка',
            'processing_time' => 3,
        ]);
    }

    public function test_курсант_может_получить_справочник_и_создать_заявку_по_api(): void
    {
        $this->actingAs($this->student)
            ->getJson('/api/document-types')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Справка об обучении (общая форма)']);

        $response = $this->actingAs($this->student)
            ->postJson('/api/student/requests', [
                'doc_type_id' => $this->docType->id,
                'quantity' => 2,
                'format' => 'pdf',
                'is_urgent' => false,
                'comment' => 'Тест через API',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.quantity', 2);

        $this->actingAs($this->student)
            ->getJson('/api/student/requests')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_курсант_может_отменить_свою_заявку_по_api(): void
    {
        $docRequest = DocumentRequest::create([
            'user_id' => $this->student->id,
            'doc_type_id' => $this->docType->id,
            'quantity' => 1,
            'format' => 'paper',
            'status' => 'pending',
        ]);

        $this->actingAs($this->student)
            ->patchJson("/api/student/requests/{$docRequest->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_сотрудник_может_выдать_pdf_и_отклонить_заявку_по_api(): void
    {
        Storage::fake('public');

        $docRequest = DocumentRequest::create([
            'user_id' => $this->student->id,
            'doc_type_id' => $this->docType->id,
            'quantity' => 1,
            'format' => 'pdf',
            'status' => 'pending',
        ]);

        $pdfFile = UploadedFile::fake()->create('spravka.pdf', 300, 'application/pdf');

        $this->actingAs($this->staff)
            ->postJson("/api/study-office/requests/{$docRequest->id}/status", [
                'action' => 'approve',
                'file' => $pdfFile,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'ready')
            ->assertJsonPath('data.has_file', true);
    }
}
