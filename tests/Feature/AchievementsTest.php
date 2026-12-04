<?php

namespace Tests\Feature;

use App\Models\AchievementCategory;
use App\Models\AchievementLevel;
use App\Models\StudentAchievement;
use App\Models\User;
use Database\Seeders\AchievementCategorySeeder;
use Database\Seeders\AchievementLevelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AchievementsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Проверка доступности страницы списка достижений курсанта
     */
    public function test_response(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get(route('achievements.index'));

        $response->assertStatus(200);
    }

    /**
     * Проверка сохранения черновика достижения без документа
     */
    public function test_create_achievement_draft(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $payload = [
            'title' => 'Черновик: Победа в олимпиаде',
            'category_id' => AchievementCategory::inRandomOrder()->first()->id,
            'level_id' => AchievementLevel::inRandomOrder()->first()->id,
            'achieved_at' => now()->subDay()->format('Y-m-d'),
            'student_comment' => 'Добавлю скан грамоты позже',
            'action' => 'draft',
        ];

        $response = $this->actingAs($user)->post(route('achievements.store'), $payload);

        $response
            ->assertRedirect(route('achievements.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('student_achievements', [
            'user_id' => $user->id,
            'title' => 'Черновик: Победа в олимпиаде',
            'status' => 'draft',
        ]);
    }

    /**
     * Проверка отправки достижения с документом на модерацию
     */
    public function test_submit_achievement_pending(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'user']);

        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $file = UploadedFile::fake()->create('diploma.pdf', 1024, 'application/pdf');

        $payload = [
            'title' => '1 место в турнире по программированию',
            'category_id' => AchievementCategory::inRandomOrder()->first()->id,
            'level_id' => AchievementLevel::inRandomOrder()->first()->id,
            'achieved_at' => now()->format('Y-m-d'),
            'student_comment' => 'Командное участие',
            'show_in_profile' => '1',
            'document' => $file,
            'action' => 'pending',
        ];

        $response = $this->actingAs($user)->post(route('achievements.store'), $payload);

        $response
            ->assertRedirect(route('achievements.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('student_achievements', [
            'user_id' => $user->id,
            'title' => '1 место в турнире по программированию',
            'status' => 'pending',
        ]);

        $achievement = StudentAchievement::first();
        $this->assertDatabaseHas('achievement_review_history', [
            'achievement_id' => $achievement->id,
            'reviewer_id' => $user->id,
            'action' => 'submitted',
        ]);
    }

    /**
     * Проверка валидации (будущая дата и неверный формат файла)
     */
    public function test_achievement_validation_errors(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $badFile = UploadedFile::fake()->create('virus.exe', 500);

        $response = $this->actingAs($user)->post(route('achievements.store'), [
            'title' => 'Некорректное достижение',
            'category_id' => AchievementCategory::inRandomOrder()->first()->id,
            'level_id' => AchievementLevel::inRandomOrder()->first()->id,
            'achieved_at' => now()->addDays(5)->format('Y-m-d'),
            'document' => $badFile,
            'action' => 'pending',
        ]);

        $response->assertSessionHasErrors(['achieved_at', 'document']);
    }

    /**
     * Проверка удаления черновика курсантом
     */
    public function test_cadet_can_delete_draft(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $draft = StudentAchievement::create([
            'request_number' => 'ACH-2026-DRFT01',
            'user_id' => $user->id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Черновик на удаление',
            'achieved_at' => now()->subDay(),
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->delete(route('achievements.destroy', $draft));

        $response->assertRedirect(route('achievements.index'));
        $this->assertDatabaseMissing('student_achievements', ['id' => $draft->id]);
    }
}