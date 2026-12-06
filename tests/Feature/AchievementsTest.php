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
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'user']);
        $documentPath = 'achievements/user_' . $user->id . '/draft.pdf';
        Storage::disk('local')->put($documentPath, 'test document');

        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $draft = StudentAchievement::create([
            'request_number' => 'ACH-2026-DRFT01',
            'user_id' => $user->id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Черновик на удаление',
            'achieved_at' => now()->subDay(),
            'document_path' => $documentPath,
            'document_original_name' => 'draft.pdf',
            'document_mime' => 'application/pdf',
            'document_size' => 13,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->delete(route('achievements.destroy', $draft));

        $response->assertRedirect(route('achievements.index'));
        $this->assertDatabaseMissing('student_achievements', ['id' => $draft->id]);
        Storage::disk('local')->assertMissing($documentPath);
    }

    public function test_draft_can_be_saved_without_completing_submission_fields(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('achievements.store'), ['action' => 'draft'])
            ->assertRedirect(route('achievements.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('student_achievements', [
            'user_id' => $user->id,
            'title' => null,
            'category_id' => null,
            'level_id' => null,
            'achieved_at' => null,
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('achievements.index'))
            ->assertOk()
            ->assertSee('Черновик без названия')
            ->assertSee('Не указана');
    }

    public function test_submitting_incomplete_draft_requires_submission_fields_and_document(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('achievements.store'), ['action' => 'pending'])
            ->assertSessionHasErrors(['title', 'category_id', 'level_id', 'achieved_at', 'document']);
    }

    public function test_cadet_can_edit_and_update_own_draft(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $draft = StudentAchievement::create([
            'request_number' => 'ACH-2026-EDIT01',
            'user_id' => $user->id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Исходное название',
            'achieved_at' => now()->subDay(),
            'student_comment' => 'Черновой комментарий',
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('achievements.edit', $draft))
            ->assertOk()
            ->assertSee('Редактировать черновик')
            ->assertSee('Исходное название');

        $this->actingAs($user)
            ->put(route('achievements.update', $draft), [
                'title' => 'Обновлённое название',
                'category_id' => $draft->category_id,
                'level_id' => $draft->level_id,
                'achieved_at' => now()->subDays(2)->format('Y-m-d'),
                'student_comment' => 'Обновлённый комментарий',
                'action' => 'draft',
            ])
            ->assertRedirect(route('achievements.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('student_achievements', [
            'id' => $draft->id,
            'title' => 'Обновлённое название',
            'student_comment' => 'Обновлённый комментарий',
            'status' => 'draft',
        ]);
    }

    public function test_cadet_cannot_edit_another_users_draft(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherCadet = User::factory()->create(['role' => 'user']);
        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $draft = StudentAchievement::create([
            'request_number' => 'ACH-2026-OTHER1',
            'user_id' => $owner->id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Чужой черновик',
            'achieved_at' => now()->subDay(),
            'status' => 'draft',
        ]);

        $this->actingAs($otherCadet)
            ->get(route('achievements.edit', $draft))
            ->assertForbidden();

        $this->actingAs($otherCadet)
            ->put(route('achievements.update', $draft), [
                'title' => 'Попытка изменить',
                'category_id' => $draft->category_id,
                'level_id' => $draft->level_id,
                'achieved_at' => now()->subDay()->format('Y-m-d'),
                'action' => 'draft',
            ])
            ->assertForbidden();

        $this->assertSame('Чужой черновик', $draft->fresh()->title);
    }

    public function test_replacing_document_on_draft_removes_previous_file(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'user']);
        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $oldPath = 'achievements/user_' . $user->id . '/old-document.pdf';
        Storage::disk('local')->put($oldPath, 'old file');

        $draft = StudentAchievement::create([
            'request_number' => 'ACH-2026-FILE01',
            'user_id' => $user->id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Черновик с документом',
            'achieved_at' => now()->subDay(),
            'document_path' => $oldPath,
            'document_original_name' => 'old-document.pdf',
            'document_mime' => 'application/pdf',
            'document_size' => 8,
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->put(route('achievements.update', $draft), [
                'title' => $draft->title,
                'category_id' => $draft->category_id,
                'level_id' => $draft->level_id,
                'achieved_at' => $draft->achieved_at->format('Y-m-d'),
                'action' => 'draft',
                'document' => UploadedFile::fake()->create('new-document.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect(route('achievements.index'))
            ->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($draft->fresh()->document_path);
    }
}