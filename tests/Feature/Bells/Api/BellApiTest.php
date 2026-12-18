<?php

namespace Tests\Feature\Bells\Api;

use App\Models\Bells\BellScheduleTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BellApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_returns_templates_list()
    {
        $user = User::factory()->create();
        BellScheduleTemplate::factory()->count(2)->create();

        $response = $this->actingAs($user)->getJson('/api/bells/templates');

        $response->assertOk()->assertJsonCount(2);
    }

    public function test_api_returns_changes_list()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/bells/changes');

        $response->assertOk();
    }

    public function test_api_notifications_requires_curator_role()
    {
        $cadet = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($cadet)->getJson('/api/bells/notifications');

        $response->assertForbidden();
    }
}