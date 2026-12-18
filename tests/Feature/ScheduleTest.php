<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/examSchedule/schedule');

        $response->assertStatus(200);
    }
}
