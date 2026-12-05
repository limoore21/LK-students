<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\SurveyAndSuggestions\AppealCategory;
use App\Models\User;
use Database\Seeders\SurveyAndSuggestions\AppealCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SurveyAndSuggestionsTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic feature test example.
     */
    public function test_response(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('suggestions.index'));

        $response->assertStatus(200);
    }

    /**
     * Summary of test_create_appeal_suggestion
     * @return void
     * 
     * Тест на проверку рабоспособности добавления ПРЕДЛОЖЕНИЯ в базу данных
     */
    public function test_create_appeal_suggestion(): void {
        $user = User::factory()->create();

        $this->seed(AppealCategorySeeder::class);

        $payload = [
          'user_id' => $user->id,
          'title' => 'example',
          'content' => 'example content',
          'is_anonymously' => false,
          'appeal_category_id' => AppealCategory::inRandomOrder()->first()->id,
          'group_id' => null,
          'status' => 'open',
        ];

        $response = $this->actingAs($user)->post(route('suggestions.create-suggestion'), $payload);

        $response
            // Проверка что будет редирект именно на главную обращений
            ->assertRedirect(route('suggestions.index'))
            // Проверка что в сессии не сохранились ошибки валидации
            ->assertSessionHasNoErrors();

        // Проверка что данные записались в базу данных
        $this->assertDatabaseHas('appeal_suggestions', $payload);
        
    }

    /**
     * Summary of test_create_appeal_survey
     * @return void
     * 
     * Тест на проверку рабоспособности добавления ПРЕДЛОЖЕНИЯ в базу данных
     */
    public function test_create_appeal_survey(): void {
        $user = User::factory()->create();

        $this->seed(AppealCategorySeeder::class);

        $payload = [
          'user_id' => $user->id,
          'title' => 'example',
          'content' => 'example content',
          'is_anonymously' => false,
          'appeal_category_id' => AppealCategory::inRandomOrder()->first()->id,
          'group_id' => null,
          'expired_at' => '2099-11-25 12:12:12',
        ];

        $response = $this->actingAs($user)->post(route('suggestions.create-survey'), $payload);

        $response
            // Проверка что будет редирект именно на главную обращений
            ->assertRedirect(route('suggestions.index'))
            // Проверка что в сессии не сохранились ошибки валидации
            ->assertSessionHasNoErrors();

        // Проверка что данные записались в базу данных
        $this->assertDatabaseHas('appeal_surveys', $payload);        

    }
}
