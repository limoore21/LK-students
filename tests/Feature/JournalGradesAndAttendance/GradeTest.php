<?php

namespace Tests\Feature\JournalGradesAndAttendance;

use App\Models\JournalGradesAndAttendance\Grade;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeStudent(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    public function test_can_create_grade_via_inline(): void
    {
        $admin = $this->makeAdmin();
        $student = $this->makeStudent();
        $subject = Subject::factory()->create();

        $this->actingAs($admin)->patchJson(route('journal-grades.grades.inline-update'), [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 5,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('grades', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 5,
            'grade_type' => 'semester',
        ]);
    }

    public function test_grade_value_below_2_is_rejected(): void
    {
        $admin = $this->makeAdmin();
        $student = $this->makeStudent();
        $subject = Subject::factory()->create();

        $this->actingAs($admin)->patchJson(route('journal-grades.grades.inline-update'), [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 1,
        ])->assertStatus(422);

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_grade_value_above_5_is_rejected(): void
    {
        $admin = $this->makeAdmin();
        $student = $this->makeStudent();
        $subject = Subject::factory()->create();

        $this->actingAs($admin)->patchJson(route('journal-grades.grades.inline-update'), [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 6,
        ])->assertStatus(422);

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_grade_value_must_be_integer(): void
    {
        $admin = $this->makeAdmin();
        $student = $this->makeStudent();
        $subject = Subject::factory()->create();

        $this->actingAs($admin)->patchJson(route('journal-grades.grades.inline-update'), [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 4.5,
        ])->assertStatus(422);
    }

    public function test_student_id_is_required(): void
    {
        $admin = $this->makeAdmin();
        $subject = Subject::factory()->create();

        $this->actingAs($admin)->patchJson(route('journal-grades.grades.inline-update'), [
            'subject_id' => $subject->id,
            'grade_value' => 5,
        ])->assertStatus(422);
    }

    public function test_subject_id_is_required(): void
    {
        $admin = $this->makeAdmin();
        $student = $this->makeStudent();

        $this->actingAs($admin)->patchJson(route('journal-grades.grades.inline-update'), [
            'student_id' => $student->id,
            'grade_value' => 5,
        ])->assertStatus(422);
    }

    public function test_update_existing_grade(): void
    {
        $admin = $this->makeAdmin();
        $student = $this->makeStudent();
        $subject = Subject::factory()->create();

        $grade = Grade::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 3,
            'grade_type' => 'semester',
            'semester' => 1,
            'academic_year' => '2026/2027',
            'entered_by' => $admin->id,
        ]);

        $this->actingAs($admin)->patchJson(route('journal-grades.grades.inline-update'), [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 5,
        ])->assertOk();

        $this->assertDatabaseHas('grades', ['id' => $grade->id, 'grade_value' => 5]);
    }

    public function test_delete_grade_when_value_empty(): void
    {
        $admin = $this->makeAdmin();
        $student = $this->makeStudent();
        $subject = Subject::factory()->create();

        $grade = Grade::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 4,
            'grade_type' => 'semester',
            'semester' => 1,
            'academic_year' => '2026/2027',
            'entered_by' => $admin->id,
        ]);

        $this->actingAs($admin)->patchJson(route('journal-grades.grades.inline-update'), [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => '',
        ])->assertOk()->assertJson(['success' => true, 'deleted' => true]);

        $this->assertDatabaseMissing('grades', ['id' => $grade->id]);
    }

    public function test_index_shows_only_semester_grades(): void
    {
        $admin = $this->makeAdmin();
        $student = $this->makeStudent();
        $subject = Subject::factory()->create();

        Grade::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 5,
            'grade_type' => 'semester',
            'semester' => 1,
            'academic_year' => '2026/2027',
            'entered_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('journal-grades.grades.index'))
            ->assertOk()
            ->assertSee('5');

        $this->assertDatabaseMissing('grades', ['grade_type' => 'current']);
    }

    public function test_student_cannot_inline_update(): void
    {
        $student = $this->makeStudent();
        $subject = Subject::factory()->create();

        Grade::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 3,
            'grade_type' => 'semester',
            'semester' => 1,
            'academic_year' => '2026/2027',
            'entered_by' => $student->id,
        ]);

        $this->actingAs($student)->patchJson(route('journal-grades.grades.inline-update'), [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_value' => 5,
        ])->assertStatus(403);
    }
}