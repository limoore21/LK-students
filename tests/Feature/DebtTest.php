<?php

namespace Tests\Feature;

use App\Models\Debts\Debt;
use App\Models\User;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function createCadet(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    protected function createStudyOffice(): User
    {
        return User::factory()->create(['role' => 'study_office']);
    }

    protected function createSubject(): Subject
    {
        return Subject::create(['name' => 'Математика']);
    }

    public function test_cadet_sees_only_own_debts(): void
    {
        $cadet1 = $this->createCadet();
        $cadet2 = $this->createCadet();
        $subject = $this->createSubject();
        $admin = $this->createAdmin();

        Debt::create([
            'student_id' => $cadet1->id,
            'subject_id' => $subject->id,
            'description' => 'Долг 1',
            'status' => 'open',
            'created_by' => $admin->id,
        ]);

        Debt::create([
            'student_id' => $cadet2->id,
            'subject_id' => $subject->id,
            'description' => 'Долг 2',
            'status' => 'open',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($cadet1)->get('/debts');

        $response->assertStatus(200);
        $response->assertSee('Долг 1');
        $response->assertDontSee('Долг 2');
    }

    public function test_cadet_cannot_create_debt(): void
    {
        $cadet = $this->createCadet();
        $response = $this->actingAs($cadet)->get('/debts/create');
        $response->assertStatus(403);
    }

    public function test_admin_can_create_debt(): void
    {
        $admin = $this->createAdmin();
        $cadet = $this->createCadet();
        $subject = $this->createSubject();

        $response = $this->actingAs($admin)->post('/debts', [
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Новый долг',
            'status' => 'open',
        ]);

        $response->assertRedirect('/debts');
        $this->assertDatabaseHas('debts', [
            'student_id' => $cadet->id,
            'description' => 'Новый долг',
        ]);
    }

    public function test_debt_description_is_required(): void
    {
        $admin = $this->createAdmin();
        $cadet = $this->createCadet();
        $subject = $this->createSubject();

        $response = $this->actingAs($admin)->post('/debts', [
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => '',
            'status' => 'open',
        ]);

        $response->assertSessionHasErrors('description');
    }

    public function test_cannot_create_duplicate_open_debt(): void
    {
        $admin = $this->createAdmin();
        $cadet = $this->createCadet();
        $subject = $this->createSubject();

        Debt::create([
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Первый долг',
            'status' => 'open',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->post('/debts', [
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Дубль',
            'status' => 'open',
        ]);

        $response->assertSessionHasErrors('student_id');
    }

    public function test_closing_debt_deletes_it(): void
    {
        $admin = $this->createAdmin();
        $cadet = $this->createCadet();
        $subject = $this->createSubject();

        $debt = Debt::create([
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Закрываемый долг',
            'status' => 'open',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put('/debts/' . $debt->id, [
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Закрываемый долг',
            'status' => 'closed',
        ]);

        $response->assertRedirect('/debts');
        $this->assertDatabaseMissing('debts', ['id' => $debt->id]);
    }

    public function test_study_office_can_see_all_and_close_debt(): void
    {
        $office = $this->createStudyOffice();
        $cadet = $this->createCadet();
        $subject = $this->createSubject();
        $admin = $this->createAdmin();

        $debt = Debt::create([
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Долг для отделения',
            'status' => 'open',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($office)->get('/debts')->assertStatus(200);
        $this->actingAs($office)->get('/debts/create')->assertStatus(403);

        $response = $this->actingAs($office)->put('/debts/' . $debt->id, [
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Долг для отделения',
            'status' => 'closed',
        ]);
        $response->assertRedirect('/debts');
        $this->assertDatabaseMissing('debts', ['id' => $debt->id]);
    }

    public function test_destroy_route_is_disabled(): void
    {
        $admin = $this->createAdmin();
        $cadet = $this->createCadet();
        $subject = $this->createSubject();

        $debt = Debt::create([
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Нельзя удалить',
            'status' => 'open',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->delete('/debts/' . $debt->id)->assertStatus(403);
        $this->assertDatabaseHas('debts', ['id' => $debt->id]);
    }
}