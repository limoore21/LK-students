<?php

namespace Tests\Feature;

use App\Models\Documents\DocumentType;
use App\Models\Documents\Request as DocumentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequestStatusChangeTest extends TestCase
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
            'name' => 'Справка для военкомата',
            'description' => 'Для военкомата',
            'processing_time' => 3,
        ]);
    }

    public function test_курсант_может_отменить_свою_заявку_в_статусе_pending(): void
    {
        $docRequest = DocumentRequest::create([
            'user_id' => $this->student->id,
            'doc_type_id' => $this->docType->id,
            'quantity' => 1,
            'format' => 'paper',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->student)
            ->patch(route('student.requests.cancel', $docRequest->id));

        $response->assertRedirect(route('student.requests.index'));

        $this->assertDatabaseHas('requests', [
            'id' => $docRequest->id,
            'status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('request_status_logs', [
            'request_id' => $docRequest->id,
            'status' => 'cancelled',
            'changed_by' => $this->student->id,
        ]);
    }

    public function test_сотрудник_может_выдать_pdf_справку(): void
    {
        Storage::fake('public');

        $docRequest = DocumentRequest::create([
            'user_id' => $this->student->id,
            'doc_type_id' => $this->docType->id,
            'quantity' => 1,
            'format' => 'pdf',
            'status' => 'pending',
        ]);

        $pdfFile = UploadedFile::fake()->create('spravka.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->staff)
            ->patch(route('study-office.requests.update-status', $docRequest->id), [
                'action' => 'approve',
                'file' => $pdfFile,
            ]);

        $response->assertRedirect(route('study-office.requests.show', $docRequest->id));

        $docRequest->refresh();
        $this->assertEquals('ready', $docRequest->status);
        $this->assertEquals($this->staff->id, $docRequest->approved_by);
        $this->assertNotNull($docRequest->file_path);
        Storage::disk('public')->assertExists($docRequest->file_path);

        $this->assertDatabaseHas('request_status_logs', [
            'request_id' => $docRequest->id,
            'status' => 'ready',
            'changed_by' => $this->staff->id,
        ]);
    }

    public function test_сотрудник_может_отклонить_заявку_с_указанием_причины(): void
    {
        $docRequest = DocumentRequest::create([
            'user_id' => $this->student->id,
            'doc_type_id' => $this->docType->id,
            'quantity' => 1,
            'format' => 'paper',
            'status' => 'pending',
            'comment' => 'Нужна срочно',
        ]);

        $response = $this->actingAs($this->staff)
            ->patch(route('study-office.requests.update-status', $docRequest->id), [
                'action' => 'reject',
                'rejection_reason' => 'Не приложено основание для срочности',
            ]);

        $response->assertRedirect(route('study-office.requests.show', $docRequest->id));

        $docRequest->refresh();
        $this->assertEquals('rejected', $docRequest->status);
        $this->assertStringContainsString('Нужна срочно', $docRequest->comment);
        $this->assertStringContainsString('Не приложено основание для срочности', $docRequest->comment);

        $this->assertDatabaseHas('request_status_logs', [
            'request_id' => $docRequest->id,
            'status' => 'rejected',
            'changed_by' => $this->staff->id,
        ]);
    }
}
