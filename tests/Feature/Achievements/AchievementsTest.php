<?php

namespace Tests\Feature\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Models\Achievements\AchievementCategory;
use App\Models\Achievements\AchievementLevel;
use App\Models\Achievements\AchievementNotification;
use App\Models\Achievements\StudentAchievement;
use App\Models\User;
use Database\Seeders\Achievements\AchievementCategorySeeder;
use Database\Seeders\Achievements\AchievementLevelSeeder;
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
        $documentPath = 'achievements/user_'.$user->id.'/draft.pdf';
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

        $response = $this->actingAs($user)
            ->delete(route('achievements.destroy', $draft));

        $response->assertRedirect(route('achievements.index'));
        $this->assertDatabaseMissing('student_achievements', [
            'id' => $draft->id,
        ]);
        Storage::disk('local')->assertMissing($documentPath);
    }

    public function test_deleting_resubmission_draft_keeps_original_document(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'user']);
        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $documentPath = 'achievements/user_'.$user->id.'/rejected-document.pdf';
        Storage::disk('local')->put($documentPath, 'original proof');

        $original = StudentAchievement::create([
            'request_number' => 'ACH-2026-REJ001',
            'user_id' => $user->id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Отклонённое достижение',
            'achieved_at' => now()->subDay(),
            'document_path' => $documentPath,
            'document_original_name' => 'rejected-document.pdf',
            'document_mime' => 'application/pdf',
            'document_size' => strlen('original proof'),
            'status' => 'rejected',
        ]);

        $draft = StudentAchievement::create([
            'request_number' => 'ACH-2026-RES001',
            'user_id' => $user->id,
            'category_id' => $original->category_id,
            'level_id' => $original->level_id,
            'title' => 'Черновик повторной подачи',
            'achieved_at' => $original->achieved_at,
            'document_path' => $documentPath,
            'document_original_name' => $original->document_original_name,
            'document_mime' => $original->document_mime,
            'document_size' => $original->document_size,
            'status' => 'draft',
            'parent_id' => $original->id,
        ]);

        $this->actingAs($user)
            ->delete(route('achievements.destroy', $draft))
            ->assertRedirect(route('achievements.index'));

        $this->assertDatabaseMissing('student_achievements', ['id' => $draft->id]);
        $this->assertDatabaseHas('student_achievements', [
            'id' => $original->id,
            'document_path' => $documentPath,
        ]);
        Storage::disk('local')->assertExists($documentPath);
    }

    public function test_submitting_incomplete_draft_requires_submission_fields_and_document(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('achievements.store'), ['action' => 'pending'])
            ->assertSessionHasErrors([
                'title',
                'category_id',
                'level_id',
                'achieved_at',
                'document',
            ]);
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

        $oldPath = 'achievements/user_'.$user->id.'/old-document.pdf';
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
                'document' => UploadedFile::fake()->create(
                    'new-document.pdf',
                    20,
                    'application/pdf'
                ),
            ])
            ->assertRedirect(route('achievements.index'))
            ->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists(
            $draft->fresh()->document_path
        );
    }

    public function test_cadet_can_read_own_achievement_notification_only(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherCadet = User::factory()->create(['role' => 'user']);

        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $achievement = StudentAchievement::create([
            'request_number' => 'ACH-2026-NOT001',
            'user_id' => $owner->id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Одобренная грамота',
            'achieved_at' => now()->subDay(),
            'status' => 'approved',
        ]);

        $notification = AchievementNotification::create([
            'user_id' => $owner->id,
            'achievement_id' => $achievement->id,
            'type' => 'approved',
            'message' => 'Заявка ACH-2026-NOT001 одобрена.',
            'is_read' => false,
            'created_at' => now(),
        ]);

        $otherNotification = AchievementNotification::create([
            'user_id' => $otherCadet->id,
            'achievement_id' => $achievement->id,
            'type' => 'approved',
            'message' => 'Личное уведомление другого курсанта.',
            'is_read' => false,
            'created_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('achievements.index'))
            ->assertOk()
            ->assertSee('Уведомления')
            ->assertSee('Заявка ACH-2026-NOT001 одобрена.')
            ->assertDontSee('Личное уведомление другого курсанта.')
            ->assertSee('Отметить прочитанным');

        $this->actingAs($owner)
            ->from(route('achievements.index'))
            ->post(route('achievements.notifications.read', $notification))
            ->assertRedirect(route('achievements.index'));

        $this->assertDatabaseHas('achievement_notifications', [
            'id' => $notification->id,
            'is_read' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('achievements.notifications.read', $otherNotification))
            ->assertForbidden();

        $this->assertDatabaseHas('achievement_notifications', [
            'id' => $otherNotification->id,
            'is_read' => false,
        ]);
    }

    public function test_cadet_can_toggle_visibility_of_own_approved_achievement_only(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherCadet = User::factory()->create(['role' => 'user']);

        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $achievement = StudentAchievement::create([
            'request_number' => 'ACH-2026-VIS001',
            'user_id' => $owner->id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Достижение для профиля',
            'achieved_at' => now()->subDay(),
            'status' => 'approved',
            'show_in_profile' => false,
        ]);

        // Некорректное значение должно отклоняться валидацией FormRequest.
        $this->actingAs($owner)
            ->from(route('achievements.index'))
            ->patch(route('achievements.visibility.update', $achievement), [
                'show_in_profile' => 'invalid',
            ])
            ->assertSessionHasErrors('show_in_profile');

        $this->assertFalse((bool) $achievement->fresh()->show_in_profile);

        // Владелец включает показ — достижение видно в профиле.
        $this->actingAs($owner)
            ->from(route('achievements.index'))
            ->patch(route('achievements.visibility.update', $achievement), [
                'show_in_profile' => '1',
            ])
            ->assertRedirect(route('achievements.index'));

        $this->assertTrue((bool) $achievement->fresh()->show_in_profile);

        $this->actingAs($owner)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Достижение для профиля');

        // Владелец скрывает достижение — оно исчезает из профиля.
        $this->actingAs($owner)
            ->patch(route('achievements.visibility.update', $achievement), [
                'show_in_profile' => '0',
            ])
            ->assertRedirect(route('achievements.index'));

        $this->assertFalse((bool) $achievement->fresh()->show_in_profile);

        $this->actingAs($owner)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Достижение для профиля');

        // Другой курсант не может менять чужое достижение.
        $this->actingAs($otherCadet)
            ->patch(route('achievements.visibility.update', $achievement), [
                'show_in_profile' => '1',
            ])
            ->assertForbidden();

        $this->assertFalse((bool) $achievement->fresh()->show_in_profile);
    }

    public function test_profile_shows_only_visible_approved_achievements_sorted_by_level_and_date(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $categoryId = AchievementCategory::first()->id;
        $levels = AchievementLevel::all()->keyBy('code');

        $createAchievement = function (
            string $requestNumber,
            string $title,
            string $levelCode,
            string $date,
            string $status = 'approved',
            bool $showInProfile = true
        ) use ($user, $categoryId, $levels): void {
            StudentAchievement::create([
                'request_number' => $requestNumber,
                'user_id' => $user->id,
                'category_id' => $categoryId,
                'level_id' => $levels[$levelCode]->id,
                'title' => $title,
                'achieved_at' => $date,
                'status' => $status,
                'show_in_profile' => $showInProfile,
            ]);
        };

        $createAchievement('ACH-2026-PROF01', 'Региональное раннее', 'regional', '2026-01-01');
        $createAchievement('ACH-2026-PROF02', 'Региональное свежее', 'regional', '2026-02-01');
        $createAchievement('ACH-2026-PROF03', 'Городское новое', 'city', '2026-12-01');
        $createAchievement('ACH-2026-PROF04', 'Скрытое достижение', 'national', '2026-12-02', 'approved', false);
        $createAchievement('ACH-2026-PROF05', 'Ещё на проверке', 'international', '2026-12-03', 'pending', true);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSeeInOrder([
                'Региональное свежее',
                'Региональное раннее',
                'Городское новое',
            ])
            ->assertDontSee('Скрытое достижение')
            ->assertDontSee('Ещё на проверке');
    }

    public function test_rejected_achievement_can_be_resubmitted_only_once(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'user']);
        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $documentPath = 'achievements/user_'.$user->id.'/rejected.pdf';
        Storage::disk('local')->put($documentPath, 'existing proof');

        $rejected = StudentAchievement::create([
            'request_number' => 'ACH-2026-REJ001',
            'user_id' => $user->id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Отклонённое достижение',
            'achieved_at' => now()->subWeek(),
            'document_path' => $documentPath,
            'document_original_name' => 'rejected.pdf',
            'document_mime' => 'application/pdf',
            'document_size' => 14,
            'status' => 'rejected',
            'rejection_reason' => 'Нужен более читаемый документ.',
        ]);

        $payload = [
            'parent_id' => $rejected->id,
            'title' => 'Исправленное достижение',
            'category_id' => $rejected->category_id,
            'level_id' => $rejected->level_id,
            'achieved_at' => now()->subWeek()->format('Y-m-d'),
            'action' => 'pending',
        ];

        $this->actingAs($user)
            ->get(route('achievements.create', ['resubmit' => $rejected->id]))
            ->assertOk()
            ->assertSee('Нужен более читаемый документ.')
            ->assertSee('Отклонённое достижение');

        $this->actingAs($user)
            ->post(route('achievements.store'), $payload)
            ->assertRedirect(route('achievements.index'))
            ->assertSessionHasNoErrors();

        $resubmission = StudentAchievement::where('parent_id', $rejected->id)->firstOrFail();

        $this->assertSame(AchievementStatus::Pending, $resubmission->status);
        $this->assertSame($documentPath, $resubmission->document_path);

        $this->actingAs($user)
            ->from(route('achievements.create', ['resubmit' => $rejected->id]))
            ->post(route('achievements.store'), $payload)
            ->assertRedirect(route('achievements.create', ['resubmit' => $rejected->id]))
            ->assertSessionHasErrors('parent_id');

        $this->assertSame(1, StudentAchievement::where('parent_id', $rejected->id)->count());
    }
}
