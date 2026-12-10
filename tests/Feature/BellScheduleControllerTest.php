<?php

namespace Tests\Feature;

use App\Models\BellScheduleTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BellScheduleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_template_and_add_slot()
    {
        $user = User::factory()->create();

        // 1. Создаем шаблон
        $response = $this->actingAs($user)->post('/bells/templates', [
            'name' => 'Тестовый шаблон',
            'is_default' => 1,
        ]);
        
        $response->assertRedirect('/bells/templates');
        $this->assertDatabaseHas('bell_schedule_templates', ['name' => 'Тестовый шаблон']);
        
        $template = BellScheduleTemplate::first();

        // 2. Добавляем звонок в этот шаблон
        $response = $this->actingAs($user)->post("/bells/templates/{$template->id}/slots", [
            'pair_number' => 1,
            'start_time' => '08:00',
            'end_time' => '09:30',
            'break_minutes' => 10,
        ]);

        $this->assertDatabaseHas('bell_schedule_slots', [
            'template_id' => $template->id,
            'pair_number' => 1,
        ]);
    }
}