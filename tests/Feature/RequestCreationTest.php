<?php

namespace Tests\Feature;

use App\Models\Documents\DocumentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestCreationTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private DocumentType $docType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create(['role' => 'user']);
        $this->docType = DocumentType::create([
            'name' => 'Справка об обучении (общая форма)',
            'description' => 'Тестовое описание',
            'processing_time' => 3,
        ]);
    }

    public function test_курсант_может_успешно_создать_заявку(): void
    {
        $response = $this->actingAs($this->student)->post(route('student.requests.store'), [
            'doc_type_id' => $this->docType->id,
            'quantity' => 2,
            'format' => 'pdf',
            'is_urgent' => false,
            'comment' => 'Для предъявления по месту требования',
        ]);

        $response->assertRedirect(route('student.requests.index'));

        $this->assertDatabaseHas('requests', [
            'user_id' => $this->student->id,
            'doc_type_id' => $this->docType->id,
            'quantity' => 2,
            'format' => 'pdf',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('request_status_logs', [
            'status' => 'pending',
            'changed_by' => $this->student->id,
        ]);
    }

    public function test_ошибка_валидации_если_количество_вне_диапазона_от_1_до_5(): void
    {
        $response = $this->actingAs($this->student)->post(route('student.requests.store'), [
            'doc_type_id' => $this->docType->id,
            'quantity' => 6,
            'format' => 'paper',
        ]);

        $response->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('requests', 0);
    }

    public function test_комментарий_обязателен_при_срочной_заявке(): void
    {
        $response = $this->actingAs($this->student)->post(route('student.requests.store'), [
            'doc_type_id' => $this->docType->id,
            'quantity' => 1,
            'format' => 'pdf',
            'is_urgent' => true,
            'comment' => '',
        ]);

        $response->assertSessionHasErrors('comment');
        $this->assertDatabaseCount('requests', 0);
    }
}
