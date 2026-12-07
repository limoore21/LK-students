<?php

namespace Tests\Feature;

use App\Models\AchievementCategory;
use App\Models\AchievementLevel;
use App\Models\Group;
use App\Models\StudentAchievement;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\AchievementCategorySeeder;
use Database\Seeders\AchievementLevelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AchievementModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $curator;
    private User $otherCurator;
    private Group $group;
    private Group $otherGroup;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(AchievementCategorySeeder::class);
        $this->seed(AchievementLevelSeeder::class);

        $this->curator = User::factory()->create(['role' => 'curator', 'name' => 'Куратор Первый']);
        $this->otherCurator = User::factory()->create(['role' => 'curator', 'name' => 'Куратор Второй']);

        $this->group = $this->createGroup('ИСП-31', $this->curator);
        $this->otherGroup = $this->createGroup('ИСП-32', $this->otherCurator);
    }

    /**
     * Курсант не может открыть раздел модерации (RoleMiddleware → 403)
     */
    public function test_cadet_cannot_open_moderation_queue(): void
    {
        $cadet = $this->createCadet($this->group);

        $this->actingAs($cadet)
            ->get(route('curator.achievements.index'))
            ->assertForbidden();
    }

    /**
     * Куратор видит только заявки своей группы, от ранних к поздним, без черновиков
     */
    public function test_queue_shows_only_own_group_pending_sorted_by_submitted_at(): void
    {
        $cadet = $this->createCadet($this->group);
        $stranger = $this->createCadet($this->otherGroup);
        $secondCuratorGroup = $this->createGroup('ИСП-33', $this->curator);
        $cadetInSecondGroup = $this->createCadet($secondCuratorGroup);

        $this->createAchievement($cadet, ['title' => 'Поздняя заявка', 'submitted_at' => now()->subHour()]);
        $this->createAchievement($cadet, ['title' => 'Ранняя заявка', 'submitted_at' => now()->subDays(2)]);
        $this->createAchievement($cadet, ['title' => 'Черновик курсанта', 'status' => 'draft', 'submitted_at' => null]);
        $this->createAchievement($cadetInSecondGroup, ['title' => 'Заявка второй группы', 'submitted_at' => now()->subMinutes(30)]);
        $this->createAchievement($stranger, ['title' => 'Заявка чужой группы']);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index'))
            ->assertOk()
            ->assertSeeInOrder(['Ранняя заявка', 'Поздняя заявка', 'Заявка второй группы'])
            ->assertDontSee('Черновик курсанта')
            ->assertSee('Заявка второй группы')
            ->assertDontSee('Заявка чужой группы');
    }

    /**
     * Вкладка истории показывает обработанные заявки, но не ожидающие
     */
    public function test_history_tab_shows_processed_achievements(): void
    {
        $cadet = $this->createCadet($this->group);

        $this->createAchievement($cadet, [
            'title' => 'Уже одобренная',
            'status' => 'approved',
            'reviewed_by' => $this->curator->id,
            'reviewed_at' => now(),
        ]);
        $this->createAchievement($cadet, ['title' => 'Ещё на проверке']);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('Уже одобренная')
            ->assertDontSee('Ещё на проверке');
    }

    /**
     * Куратор открывает карточку и документ заявки своей группы
     */
    public function test_curator_can_view_own_group_achievement_and_document(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement($cadet, ['title' => 'Диплом олимпиады'], withDocument: true);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.show', $achievement))
            ->assertOk()
            ->assertSee('Диплом олимпиады')
            ->assertSee(route('curator.achievements.document', $achievement));

        $response = $this->actingAs($this->curator)
            ->get(route('curator.achievements.document', $achievement));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
    }

    /**
     * Чужая группа: карточка, документ и решение — 403
     */
    public function test_curator_cannot_access_other_group_achievement(): void
    {
        $stranger = $this->createCadet($this->otherGroup);
        $achievement = $this->createAchievement($stranger, [], withDocument: true);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.show', $achievement))
            ->assertForbidden();

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.document', $achievement))
            ->assertForbidden();

        $this->actingAs($this->curator)
            ->post(route('curator.achievements.decide', $achievement), ['decision' => 'approved'])
            ->assertForbidden();

        $this->assertSame('pending', $achievement->fresh()->status);
    }

    /**
     * Черновик куратору недоступен
     */
    public function test_curator_cannot_view_draft(): void
    {
        $cadet = $this->createCadet($this->group);
        $draft = $this->createAchievement($cadet, ['status' => 'draft', 'submitted_at' => null]);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.show', $draft))
            ->assertForbidden();
    }

    /**
     * Одобрение: статус, проверяющий, история и уведомление курсанту
     */
    public function test_curator_can_approve_achievement(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement($cadet, ['title' => 'Победа в турнире']);

        $this->actingAs($this->curator)
            ->post(route('curator.achievements.decide', $achievement), [
                'decision' => 'approved',
                'rejection_reason' => 'Это поле должно игнорироваться',
                'reviewer_comment' => 'Молодец!',
            ])
            ->assertRedirect(route('curator.achievements.index'))
            ->assertSessionHasNoErrors();

        $achievement->refresh();
        $this->assertSame('approved', $achievement->status);
        $this->assertSame($this->curator->id, (int) $achievement->reviewed_by);
        $this->assertNotNull($achievement->reviewed_at);
        $this->assertNull($achievement->rejection_reason);
        $this->assertSame('Молодец!', $achievement->reviewer_comment);

        $this->assertDatabaseHas('achievement_review_history', [
            'achievement_id' => $achievement->id,
            'reviewer_id' => $this->curator->id,
            'action' => 'approved',
            'reason' => null,
        ]);

        $this->assertDatabaseHas('achievement_notifications', [
            'user_id' => $cadet->id,
            'achievement_id' => $achievement->id,
            'type' => 'approved',
            'is_read' => false,
        ]);
    }

    /**
     * Полный путь: курсант отправляет файл, куратор отклоняет,
     * курсант видит итоговый статус и причину в своём списке.
     */
    public function test_cadet_can_submit_and_see_curator_decision(): void
    {
        $cadet = $this->createCadet($this->group);
        $file = UploadedFile::fake()->create('diploma.pdf', 120, 'application/pdf');

        $this->actingAs($cadet)
            ->post(route('achievements.store'), [
                'title' => 'Диплом городской олимпиады',
                'category_id' => AchievementCategory::first()->id,
                'level_id' => AchievementLevel::first()->id,
                'achieved_at' => now()->subWeek()->format('Y-m-d'),
                'document' => $file,
                'action' => 'pending',
            ])
            ->assertRedirect(route('achievements.index'))
            ->assertSessionHasNoErrors();

        $achievement = StudentAchievement::where('user_id', $cadet->id)->firstOrFail();
        $this->assertSame('pending', $achievement->status);
        Storage::disk('local')->assertExists($achievement->document_path);

        $this->actingAs($this->curator)
            ->post(route('curator.achievements.decide', $achievement), [
                'decision' => 'rejected',
                'rejection_reason' => 'Документ нечитаем.',
            ])
            ->assertRedirect(route('curator.achievements.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $achievement->fresh()->status);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.show', $achievement))
            ->assertOk()
            ->assertSee('Подтверждающий документ')
            ->assertSee('Открыть в новой вкладке')
            ->assertSee('Отправлена на проверку')
            ->assertSee('Отклонена');

        $this->actingAs($cadet)
            ->get(route('achievements.index'))
            ->assertOk()
            ->assertSee('Диплом городской олимпиады')
            ->assertSee('Отклонено')
            ->assertSee('Документ нечитаем.')
            ->assertSee('Уведомления')
            ->assertSee($achievement->request_number);
    }

    /**
     * Отклонение без причины не проходит валидацию (required_if:decision,rejected)
     */
    public function test_reject_requires_reason(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement($cadet);

        $this->actingAs($this->curator)
            ->from(route('curator.achievements.show', $achievement))
            ->post(route('curator.achievements.decide', $achievement), [
                'decision' => 'rejected',
                'rejection_reason' => '',
            ])
            ->assertRedirect(route('curator.achievements.show', $achievement))
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame('pending', $achievement->fresh()->status);
        $this->assertDatabaseMissing('achievement_review_history', ['achievement_id' => $achievement->id]);
        $this->assertDatabaseMissing('achievement_notifications', ['achievement_id' => $achievement->id]);
    }

    /**
     * Отклонение с причиной: причина сохраняется в заявке, истории и уведомлении
     */
    public function test_curator_can_reject_achievement_with_reason(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement($cadet, ['title' => 'Грамота за конференцию']);

        $this->actingAs($this->curator)
            ->post(route('curator.achievements.decide', $achievement), [
                'decision' => 'rejected',
                'rejection_reason' => 'Документ не читается',
            ])
            ->assertRedirect(route('curator.achievements.index'))
            ->assertSessionHasNoErrors();

        $achievement->refresh();
        $this->assertSame('rejected', $achievement->status);
        $this->assertSame('Документ не читается', $achievement->rejection_reason);

        $this->assertDatabaseHas('achievement_review_history', [
            'achievement_id' => $achievement->id,
            'action' => 'rejected',
            'reason' => 'Документ не читается',
        ]);

        $notification = $achievement->notifications()->where('user_id', $cadet->id)->first();
        $this->assertNotNull($notification);
        $this->assertSame('rejected', $notification->type);
        $this->assertStringContainsString($achievement->request_number, $notification->message);
        $this->assertStringContainsString('Документ не читается', $notification->message);
    }

    /**
     * Нельзя повторно принять решение по уже обработанной заявке
     */
    public function test_cannot_moderate_already_processed_achievement(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement($cadet, [
            'status' => 'approved',
            'reviewed_by' => $this->curator->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($this->curator)
            ->post(route('curator.achievements.decide', $achievement), [
                'decision' => 'rejected',
                'rejection_reason' => 'Передумал',
            ])
            ->assertForbidden();

        $this->assertSame('approved', $achievement->fresh()->status);
    }

    // ----------------------------------------------------------------- helpers

    private function createGroup(string $name, User $curator): Group
    {
        // Моделей для отделений и рот в проекте пока нет — создаём через query builder
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение ' . $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $companyId = DB::table('companies')->insertGetId([
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Group::create([
            'company_id' => $companyId,
            'name' => $name,
            'course' => 3,
            'curator_id' => $curator->id,
        ]);
    }

    private function createCadet(Group $group): User
    {
        $cadet = User::factory()->create(['role' => 'user']);

        $profile = StudentProfile::create([
            'user_id' => $cadet->id,
            'last_name' => 'Иванов',
            'first_name' => 'Иван',
            'course' => 3,
            'group_name' => $group->name,
        ]);
        // group_id нет в $fillable у StudentProfile
        $profile->forceFill(['group_id' => $group->id])->save();

        return $cadet;
    }

    private function createAchievement(User $cadet, array $attributes = [], bool $withDocument = false): StudentAchievement
    {
        $document = [];

        if ($withDocument) {
            $file = UploadedFile::fake()->create('diploma.pdf', 100, 'application/pdf');
            $document = [
                'document_path' => $file->store('achievements/user_' . $cadet->id, 'local'),
                'document_original_name' => 'Диплом.pdf',
                'document_mime' => 'application/pdf',
                'document_size' => $file->getSize(),
            ];
        }

        return StudentAchievement::create(array_merge([
            'request_number' => 'ACH-' . now()->format('Y') . '-' . strtoupper(fake()->unique()->bothify('??????')),
            'user_id' => $cadet->id,
            'group_id' => $cadet->profile->group_id,
            'category_id' => AchievementCategory::first()->id,
            'level_id' => AchievementLevel::first()->id,
            'title' => 'Достижение курсанта',
            'achieved_at' => now()->subWeek(),
            'status' => 'pending',
            'submitted_at' => now()->subDay(),
        ], $document, $attributes));
    }
}
