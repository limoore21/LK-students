<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\SurveyAndSuggestions\AppealCategory;
use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\User;
use Database\Seeders\SurveyAndSuggestions\AppealCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class SurveyAndSuggestionsTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic feature test example.
     */
    public function test_response(): void
    {
        $user = User::factory()->create()->fresh();

        $response = $this->actingAs($user)->get(route('appeals.index'));

        $response->assertStatus(200);
    }

    public function test_redirect(): void 
    {
        $response = $this->get(route('appeals.index'));

        $response->assertStatus(302);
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

        $response = $this->actingAs($user)->post(route('appeals.suggestions.create'), $payload);

        $response
            // Проверка что будет редирект именно на главную обращений
            ->assertRedirect(route('appeals.index'))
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
        $user = User::factory()->create(['role' => 'curator']);

        $this->seed(AppealCategorySeeder::class);

        $payload = [
          'user_id' => $user->id,
          'title' => 'example',
          'content' => 'example content',
          'is_anonymously' => false,
          'appeal_category_id' => AppealCategory::inRandomOrder()->first()->id,
          'group_id' => null,
          'expired_at' => '2099-11-25 12:12:12',
          'variations' => [
            'First',
            'Second',
          ]
        ];

        $response = $this->actingAs($user)->post(route('appeals.surveys.create'), $payload);

        $response
            // Проверка что будет редирект именно на главную обращений
            ->assertRedirect(route('appeals.index'))
            // Проверка что в сессии не сохранились ошибки валидации
            ->assertSessionHasNoErrors();

        // Проверка что данные записались в базу данных
        $this->assertDatabaseHas('appeal_surveys', [
            ...Arr::except($payload, ['variations']),
        ]);        

    }

    public function check_filter_in_surveys(): void {
        $user = User::factory()->create(['role'=> 'user']);
        
        $surveys = AppealSurvey::factory()->count(10)->create();
    }

    public function check_filter_in_suggestions(): void {
        
    }
}
