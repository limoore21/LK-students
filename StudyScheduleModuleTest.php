<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyScheduleModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_study_office_can_open_the_separate_lesson_schedule(): void
    {
        $user = User::factory()->create(['role' => 'study_office']);

        $this->actingAs($user)
            ->get(route('study-schedule.index'))
            ->assertOk()
            ->assertSee('Расписание учебных занятий');
    }

    public function test_unrelated_roles_cannot_open_the_lesson_schedule(): void
    {
        $user = User::factory()->create(['role' => 'sergeant']);

        $this->actingAs($user)
            ->get(route('study-schedule.index'))
            ->assertForbidden();
    }
}
