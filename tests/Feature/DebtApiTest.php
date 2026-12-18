<?php

namespace Tests\Feature;

use App\Models\Debts\Debt;
use App\Models\User;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtApiTest extends TestCase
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

    protected function createSubject(): Subject
    {
        return Subject::create(['name' => 'Математика']);
    }

    /** 1. Курсант видит только свои долги через API */
    public function test_cadet_sees_only_own_debts_api(): void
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

        $response = $this->actingAs($cadet1)->getJson('/api/debts');

        $response->assertStatus(200);
        $response->assertJsonCount(1);
        $response->assertJsonFragment(['description' => 'Долг 1']);
        $response->assertJsonMissing(['description' => 'Долг 2']);
    }

    /** 2. Админ видит все долги через API */
    public function test_admin_sees_all_debts_api(): void
    {
        $admin = $this->createAdmin();
        $cadet = $this->createCadet();
        $subject = $this->createSubject();

        Debt::create([
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Долг',
            'status' => 'open',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->getJson('/api/debts');

        $response->assertStatus(200);
        $response->assertJsonCount(1);
    }

    /** 3. Админ может создать долг через API */
    public function test_admin_can_create_debt_api(): void
    {
        $admin = $this->createAdmin();
        $cadet = $this->createCadet();
        $subject = $this->createSubject();

        $response = $this->actingAs($admin)->postJson('/api/debts', [
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Новый долг через API',
            'status' => 'open',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('debts', [
            'student_id' => $cadet->id,
            'description' => 'Новый долг через API',
        ]);
    }

    /** 4. Курсант не может создать долг через API (403) */
    public function test_cadet_cannot_create_debt_api(): void
    {
        $cadet = $this->createCadet();
        $subject = $this->createSubject();

        $response = $this->actingAs($cadet)->postJson('/api/debts', [
            'student_id' => $cadet->id,
            'subject_id' => $subject->id,
            'description' => 'Попытка',
            'status' => 'open',
        ]);

        $response->assertStatus(403);
    }
}