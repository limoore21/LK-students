<?php

namespace Tests\Feature\Achievements;

use App\Enums\Achievements\AchievementStatus;
use App\Models\Achievements\AchievementCategory;
use App\Models\Achievements\AchievementLevel;
use App\Models\Achievements\AchievementNotification;
use App\Models\Achievements\StudentAchievement;
use App\Models\Group;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\Achievements\AchievementCategorySeeder;
use Database\Seeders\Achievements\AchievementLevelSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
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

        $this->createAchievement($cadet, ['title' => 'Поздняя заявка', 'submitted_at' => now()->subHour()]);
        $this->createAchievement($cadet, ['title' => 'Ранняя заявка', 'submitted_at' => now()->subDays(2)]);
        $this->createAchievement($cadet, ['title' => 'Черновик курсанта', 'status' => 'draft', 'submitted_at' => null]);
        $this->createAchievement($stranger, ['title' => 'Заявка чужой группы']);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index'))
            ->assertOk()
            ->assertSeeInOrder(['Ранняя заявка', 'Поздняя заявка'])
            ->assertDontSee('Черновик курсанта')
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

        $this->assertSame(AchievementStatus::Pending, $achievement->fresh()->status);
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
     * Куратор не может открыть документ черновика через маршрут курсанта.
     */
    public function test_curator_cannot_open_draft_document_via_cadet_route(): void
    {
        $cadet = $this->createCadet($this->group);
        $draft = $this->createAchievement($cadet, ['status' => 'draft'], withDocument: true);

        $this->actingAs($this->curator)
            ->get(route('achievements.document', $draft))
            ->assertForbidden();
    }

    /**
     * Курсант может открыть свой документ с безопасным именем файла в заголовке.
     */
    public function test_owner_can_open_document_with_safe_filename_header(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement(
            $cadet,
            ['document_original_name' => 'Грамота "1".pdf'],
            withDocument: true
        );

        $response = $this->actingAs($cadet)
            ->get(route('achievements.document', $achievement));

        $response->assertOk();
        $this->assertStringContainsString(
            "filename*=utf-8''",
            $response->headers->get('Content-Disposition')
        );
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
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
                'reviewer_comment' => 'Это поле тоже должно игнорироваться',
            ])
            ->assertRedirect(route('curator.achievements.index'))
            ->assertSessionHasNoErrors();

        $achievement->refresh();
        $this->assertSame(AchievementStatus::Approved, $achievement->status);
        $this->assertSame($this->curator->id, (int) $achievement->reviewed_by);
        $this->assertNotNull($achievement->reviewed_at);
        $this->assertNull($achievement->rejection_reason);
        $this->assertNull($achievement->reviewer_comment);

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

        $this->assertSame(AchievementStatus::Pending, $achievement->fresh()->status);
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
                'reviewer_comment' => 'Загрузите скан лучшего качества',
            ])
            ->assertRedirect(route('curator.achievements.index'))
            ->assertSessionHasNoErrors();

        $achievement->refresh();
        $this->assertSame(AchievementStatus::Rejected, $achievement->status);
        $this->assertSame('Документ не читается', $achievement->rejection_reason);
        $this->assertSame('Загрузите скан лучшего качества', $achievement->reviewer_comment);

        $this->assertDatabaseHas('achievement_review_history', [
            'achievement_id' => $achievement->id,
            'action' => 'rejected',
            'reason' => 'Документ не читается',
            'comment' => 'Загрузите скан лучшего качества',
        ]);

        $notification = $achievement->notifications()->where('user_id', $cadet->id)->first();
        $this->assertNotNull($notification);
        $this->assertSame('rejected', $notification->type);
        $this->assertStringContainsString($achievement->request_number, $notification->message);
        $this->assertStringContainsString('Документ не читается', $notification->message);
    }

    /**
     * Длинная причина отклонения обрезается в уведомлении до размера колонки message (500 символов)
     */
    public function test_long_rejection_reason_is_truncated_in_notification(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement($cadet);
        $reason = str_repeat('Документ не соответствует требованиям. ', 25);

        $this->actingAs($this->curator)
            ->post(route('curator.achievements.decide', $achievement), [
                'decision' => 'rejected',
                'rejection_reason' => $reason,
            ])
            ->assertSessionHasNoErrors();

        $notification = $achievement->notifications()->where('user_id', $cadet->id)->firstOrFail();
        $this->assertLessThanOrEqual(500, mb_strlen($notification->message));
        $this->assertStringEndsWith('…', $notification->message);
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

        $this->assertSame(AchievementStatus::Approved, $achievement->fresh()->status);
    }

    /**
     * Счётчик на карточке dashboard — только ожидающие заявки групп этого куратора
     */
    public function test_dashboard_shows_pending_counter_for_curator(): void
    {
        $cadet = $this->createCadet($this->group);
        $stranger = $this->createCadet($this->otherGroup);

        $this->createAchievement($cadet);
        $this->createAchievement($cadet);
        $this->createAchievement($cadet, ['status' => 'approved', 'reviewed_at' => now()]);
        $this->createAchievement($cadet, ['status' => 'draft', 'submitted_at' => null]);
        $this->createAchievement($stranger);

        $this->actingAs($this->curator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Модерация достижений')
            ->assertSee('На проверке: 2 заявки');
    }

    /**
     * Курсанту карточка модерации не показывается
     */
    public function test_dashboard_card_is_hidden_for_cadet(): void
    {
        $cadet = $this->createCadet($this->group);

        $this->actingAs($cadet)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Модерация достижений');
    }

    /**
     * Фильтр очереди по категории
     */
    public function test_queue_can_be_filtered_by_category(): void
    {
        $cadet = $this->createCadet($this->group);
        $sport = AchievementCategory::where('code', 'sport')->first();
        $science = AchievementCategory::where('code', 'science')->first();

        $this->createAchievement($cadet, ['title' => 'Соревнования по плаванию', 'category_id' => $sport->id]);
        $this->createAchievement($cadet, ['title' => 'Научная конференция', 'category_id' => $science->id]);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index', ['category' => $sport->id]))
            ->assertOk()
            ->assertSee('Соревнования по плаванию')
            ->assertDontSee('Научная конференция');
    }

    /**
     * Поиск по фамилии курсанта и по номеру заявки
     */
    public function test_queue_can_be_searched_by_surname_and_request_number(): void
    {
        $petrov = $this->createCadet($this->group, 'Петров');
        $sidorova = $this->createCadet($this->group, 'Сидорова');

        $this->createAchievement($petrov, ['title' => 'Заявка Петрова', 'request_number' => 'ACH-2026-AAA111']);
        $this->createAchievement($sidorova, ['title' => 'Заявка Сидоровой', 'request_number' => 'ACH-2026-BBB222']);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index', ['search' => 'Петров']))
            ->assertOk()
            ->assertSee('Заявка Петрова')
            ->assertDontSee('Заявка Сидоровой');

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index', ['search' => 'BBB222']))
            ->assertOk()
            ->assertSee('Заявка Сидоровой')
            ->assertDontSee('Заявка Петрова');
    }

    /**
     * Поиск не выходит за пределы групп куратора
     */
    public function test_search_does_not_show_other_group_achievements(): void
    {
        $stranger = $this->createCadet($this->otherGroup, 'Морозов');
        $this->createAchievement($stranger, ['title' => 'Заявка чужой группы']);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index', ['search' => 'Морозов']))
            ->assertOk()
            ->assertDontSee('Заявка чужой группы')
            ->assertSee('По заданным условиям заявок не найдено.');
    }

    /**
     * При удалении куратора история проверок остаётся, проверяющий становится NULL
     */
    public function test_review_history_is_kept_when_curator_is_deleted(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement($cadet);

        $this->actingAs($this->curator)
            ->post(route('curator.achievements.decide', $achievement), ['decision' => 'approved'])
            ->assertSessionHasNoErrors();

        $this->curator->delete();

        $this->assertDatabaseHas('achievement_review_history', [
            'achievement_id' => $achievement->id,
            'action' => 'approved',
            'reviewer_id' => null,
        ]);
    }

    /**
     * Отправка заявок и решения куратора ограничены по частоте (20 запросов в минуту)
     */
    public function test_achievement_write_routes_are_throttled(): void
    {
        foreach (['achievements.store', 'achievements.update', 'curator.achievements.decide'] as $name) {
            $this->assertContains(
                'throttle:20,1',
                Route::getRoutes()->getByName($name)->gatherMiddleware(),
                "Маршрут {$name} без ограничения частоты"
            );
        }
    }

    /**
     * Страницы куратора не делают лишних запросов к БД (N+1): ленивая загрузка запрещена
     */
    public function test_curator_pages_have_no_lazy_loading(): void
    {
        $cadet = $this->createCadet($this->group);
        $pending = $this->createAchievement($cadet);
        $this->createAchievement($cadet);
        $reviewed = $this->createAchievement($cadet);

        $this->actingAs($this->curator)
            ->post(route('curator.achievements.decide', $reviewed), ['decision' => 'approved']);

        Model::preventLazyLoading();

        try {
            $this->actingAs($this->curator)->get(route('curator.achievements.index'))->assertOk();
            $this->actingAs($this->curator)->get(route('curator.achievements.index', ['tab' => 'history']))->assertOk();
            $this->actingAs($this->curator)->get(route('curator.achievements.show', $pending))->assertOk();
            $this->actingAs($this->curator)->get(route('curator.achievements.show', $reviewed))->assertOk();
            $this->actingAs($this->curator)->get(route('dashboard'))->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    /**
     * Заголовок главной страницы зависит от роли: куратор не видит «Личный кабинет курсанта»
     */
    public function test_dashboard_title_depends_on_role(): void
    {
        $this->actingAs($this->curator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Кабинет куратора')
            ->assertDontSee('Личный кабинет курсанта');

        $this->actingAs($this->createCadet($this->group))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Личный кабинет курсанта');
    }

    /**
     * Куратор видит уведомление о новой заявке в колокольчике на странице модерации
     */
    public function test_curator_sees_submitted_notification_in_bell(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement($cadet);

        AchievementNotification::create([
            'user_id' => $this->curator->id,
            'achievement_id' => $achievement->id,
            'type' => 'submitted',
            'message' => 'Курсант подал заявку на проверку',
            'is_read' => false,
        ]);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index'))
            ->assertOk()
            ->assertSee('Уведомления')
            ->assertSee('Курсант подал заявку на проверку')
            ->assertSee('Непрочитано: 1');
    }

    /**
     * Куратор отмечает своё уведомление прочитанным, чужое — нельзя
     */
    public function test_curator_can_mark_only_own_notification_as_read(): void
    {
        $cadet = $this->createCadet($this->group);
        $achievement = $this->createAchievement($cadet);

        $own = AchievementNotification::create([
            'user_id' => $this->curator->id,
            'achievement_id' => $achievement->id,
            'type' => 'submitted',
            'message' => 'Своё уведомление',
            'is_read' => false,
        ]);

        $foreign = AchievementNotification::create([
            'user_id' => $cadet->id,
            'achievement_id' => $achievement->id,
            'type' => 'approved',
            'message' => 'Чужое уведомление',
            'is_read' => false,
        ]);

        $this->actingAs($this->curator)
            ->post(route('achievements.notifications.read', $own))
            ->assertRedirect();

        $this->actingAs($this->curator)
            ->post(route('achievements.notifications.read', $foreign))
            ->assertForbidden();

        $this->assertTrue($own->fresh()->is_read);
        $this->assertFalse($foreign->fresh()->is_read);
    }

    /**
     * Неверная категория в URL — редирект на очередь без параметров с ошибкой
     */
    public function test_invalid_category_filter_redirects_to_clean_queue(): void
    {
        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index', ['category' => 999999]))
            ->assertRedirect(route('curator.achievements.index'))
            ->assertSessionHasErrors('category');
    }

    /**
     * Фильтр по группе: показывается куратору с несколькими группами и сужает очередь
     */
    public function test_queue_can_be_filtered_by_group(): void
    {
        $secondGroup = $this->createGroup('ИСП-33', $this->curator);

        $this->createAchievement($this->createCadet($this->group), ['title' => 'Заявка ИСП-31']);
        $this->createAchievement($this->createCadet($secondGroup), ['title' => 'Заявка ИСП-33']);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index'))
            ->assertOk()
            ->assertSee('Все группы')
            ->assertSee('Заявка ИСП-31')
            ->assertSee('Заявка ИСП-33');

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index', ['group' => $secondGroup->id]))
            ->assertOk()
            ->assertSee('Заявка ИСП-33')
            ->assertDontSee('Заявка ИСП-31');
    }

    /**
     * С одной группой фильтр не нужен — он скрыт
     */
    public function test_group_filter_is_hidden_for_curator_with_one_group(): void
    {
        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index'))
            ->assertOk()
            ->assertDontSee('Все группы');
    }

    /**
     * Чужую группу нельзя подставить в фильтр через URL
     */
    public function test_other_curator_group_filter_is_rejected(): void
    {
        $this->actingAs($this->curator)
            ->get(route('curator.achievements.index', ['group' => $this->otherGroup->id]))
            ->assertRedirect(route('curator.achievements.index'))
            ->assertSessionHasErrors('group');
    }

    /**
     * В карточке — имя, формат и размер документа
     */
    public function test_card_shows_document_name_format_and_size(): void
    {
        $achievement = $this->createAchievement($this->createCadet($this->group), [], withDocument: true);
        $achievement->update(['document_size' => 1572864]);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.show', $achievement))
            ->assertOk()
            ->assertSee('Диплом.pdf')
            ->assertSee('PDF')
            ->assertSee('1,5 МБ');
    }

    /**
     * Файл пропал с диска — заглушка вместо предпросмотра и без ссылки на документ
     */
    public function test_card_shows_placeholder_when_document_file_is_missing(): void
    {
        $achievement = $this->createAchievement($this->createCadet($this->group), [], withDocument: true);
        Storage::disk('local')->delete($achievement->document_path);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.show', $achievement))
            ->assertOk()
            ->assertSee('Файл документа не найден в хранилище.')
            ->assertDontSee(route('curator.achievements.document', $achievement));
    }

    /**
     * История проверки: подписи на русском и цвет по статусу
     */
    public function test_review_history_has_russian_labels_and_status_colors(): void
    {
        $achievement = $this->createAchievement($this->createCadet($this->group), [
            'status' => 'rejected',
            'reviewed_by' => $this->curator->id,
            'reviewed_at' => now(),
            'rejection_reason' => 'Нечитаемый скан',
        ]);
        $achievement->history()->create(['reviewer_id' => $achievement->user_id, 'action' => 'submitted', 'created_at' => now()->subHour()]);
        $achievement->history()->create(['reviewer_id' => $this->curator->id, 'action' => 'rejected', 'reason' => 'Нечитаемый скан', 'created_at' => now()]);

        $this->actingAs($this->curator)
            ->get(route('curator.achievements.show', $achievement))
            ->assertOk()
            ->assertSeeInOrder(['Отправлена на проверку', 'Отклонена'])
            ->assertSee(AchievementStatus::Pending->dotColor())
            ->assertSee(AchievementStatus::Rejected->dotColor());
    }

    // ----------------------------------------------------------------- helpers

    private function createGroup(string $name, User $curator): Group
    {
        // Моделей для отделений и рот в проекте пока нет — создаём через query builder
        $departmentId = DB::table('departments')->insertGetId([
            'name' => 'Отделение '.$name,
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

    private function createCadet(Group $group, string $lastName = 'Иванов'): User
    {
        // Явное имя: случайное ФИО (ru_RU) может содержать «Петров» в отчестве и сломать тесты поиска
        $cadet = User::factory()->create(['role' => 'user', 'name' => $lastName.' Иван']);

        $profile = StudentProfile::create([
            'user_id' => $cadet->id,
            'last_name' => $lastName,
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
                'document_path' => $file->store('achievements/user_'.$cadet->id, 'local'),
                'document_original_name' => 'Диплом.pdf',
                'document_mime' => 'application/pdf',
                'document_size' => $file->getSize(),
            ];
        }

        return StudentAchievement::create(array_merge([
            'request_number' => 'ACH-'.now()->format('Y').'-'.strtoupper(fake()->unique()->bothify('??????')),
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
