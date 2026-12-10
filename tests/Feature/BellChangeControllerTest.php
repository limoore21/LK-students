<?php

namespace Tests\Feature;

use App\Models\BellScheduleTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BellChangeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_bell_change()
    {
        $user = User::factory()->create();
        $template = BellScheduleTemplate::factory()->create();

        $response = $this->actingAs($user)->post('/bells/changes', [
            'change_date' => '2026-12-25',
            'template_id' => $template->id,
            'reason' => 'Праздничный день',
        ]);

        $response->assertRedirect('/bells');
        
        // Исправлено: проверяем дату без времени, как она лежит в SQLite
        $this->assertDatabaseHas('bell_changes', [
            'change_date' => '2026-12-25',
            'reason' => 'Праздничный день',
        ]);
    }
}