<?php

namespace Tests\Feature;

use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\SurveyAndSuggestions\AppealCategory;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\SurveyAndSuggestions\AppealSurveyAnswer;
use App\Models\SurveyAndSuggestions\AppealSurveyVariation;
use App\Models\User;
use Database\Seeders\SurveyAndSuggestions\AppealCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SurveyAndSuggestionsTest extends TestCase
{
    use RefreshDatabase;

    private array $users = [];

    private AppealCategory $category;

    private AppealCategory $otherCategory;

    /** Подготавливает ключ приложения и категории для тестов. */
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        $this->seed(AppealCategorySeeder::class);
        $this->category = AppealCategory::where('name', 'Столовая')->firstOrFail();
        $this->otherCategory = AppealCategory::where('name', 'Общежитие')->firstOrFail();
    }

    /** Проверяет доступ гостей, главную страницу и пустые результаты фильтров. */
    public function test_index_and_guest_access(): void
    {
        $survey = $this->survey();
        $this->get(route('appeals.index'))->assertRedirect(route('login'));
        $this->get(route('appeals.create'))->assertRedirect(route('login'));
        $this->createAppeal('suggestion')->assertRedirect(route('login'));
        $this->createAppeal('survey')->assertRedirect(route('login'));
        $this->vote($survey, $this->variation($survey)->id)->assertRedirect(route('login'));
        $this->assertDatabaseCount('appeal_survey_answers', 0);
        $this->actingAs($this->user())->get(route('appeals.index'))
            ->assertOk()->assertViewIs('survey_and_suggestions.index')->assertViewHas('activeType', 'suggestion')
            ->assertViewHas('suggestions', fn ($items) => $items->total() === 0)->assertViewHas('categories', fn ($categories) => $categories->count() === 11);
        $empty = AppealCategory::where('name', 'Кабинет')->firstOrFail();
        $this->get(route('appeals.index', ['category' => $empty->id]))->assertOk()->assertSee('Предложений по выбранным фильтрам не найдено.');
        $this->get(route('appeals.index', ['type' => 'poll', 'category' => $empty->id]))->assertOk()->assertSee('Опросов по выбранным фильтрам не найдено.');
    }

    /** Проверяет создание предложения, автора из сессии и группу из профиля. */
    public function test_create_appeal_suggestion(): void
    {
        $user = $this->user();
        $payload = $this->payload('suggestion', ['user_id' => 999999]);
        $this->actingAs($user)->createAppeal('suggestion', $payload)->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appeal_suggestions', [
            'user_id' => $user->id, 'title' => $payload['title'], 'content' => $payload['content'],
            'appeal_category_id' => $this->category->id, 'status' => 'open', 'is_anonymously' => false,
        ]);
        $group = $this->group('Своя группа');
        $other = $this->group('Чужая группа');
        StudentProfile::create(['user_id' => $user->id, 'group_id' => $group->id]);
        $payload = $this->payload('suggestion', ['group_id' => $other->id, 'is_anonymously' => true]);
        $this->createAppeal('suggestion', $payload)->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appeal_suggestions', ['user_id' => $user->id, 'group_id' => $group->id, 'is_anonymously' => true]);
    }

    /** Проверяет, что каждая авторизованная роль может создать предложение. */
    #[DataProvider('suggestionRoles')]
    public function test_authenticated_roles_can_create_suggestions(string $role): void
    {
        $user = $this->user($role);
        $this->actingAs($user)->createAppeal('suggestion')->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appeal_suggestions', ['user_id' => $user->id, 'status' => 'open']);
    }

    /** Возвращает роли отдельными наборами, чтобы PHPUnit проверял каждую независимо. */
    public static function suggestionRoles(): array
    {
        $roles = ['user', 'sergeant', 'curator', 'teacher', 'admin', 'study_office', 'dispatcher', 'commander'];

        return array_combine($roles, array_map(fn ($role) => [$role], $roles));
    }

    /** Проверяет создание опроса, автора из сессии, варианты и срок. */
    public function test_create_appeal_survey(): void
    {
        $curator = $this->user('curator');
        $payload = $this->payload('survey', ['user_id' => 999999]);
        $this->actingAs($curator)->createAppeal('survey', $payload)->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();
        $survey = AppealSurvey::sole();
        $this->assertSame($curator->id, $survey->user_id);
        $this->assertSame($this->category->id, $survey->appeal_category_id);
        $this->assertSame($payload['expired_at'], $survey->expired_at->format('Y-m-d H:i:s'));
        $this->assertSame($payload['variations'], $survey->variations->pluck('content')->all());
        $variants = ['A', 'B', 'C', 'D', 'E', 'F'];
        $this->createAppeal('survey', ['expired_at' => null, 'variations' => $variants])->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();
        $survey = AppealSurvey::whereNull('expired_at')->sole();
        $this->assertSame($variants, $survey->variations->pluck('content')->all());
    }

    /** Проверяет доступ к форме и созданию опроса для всех ролей. */
    public function test_survey_creation_and_form_are_restricted_by_role(): void
    {
        $roles = ['admin' => true, 'curator' => true, 'sergeant' => true, 'user' => false, 'teacher' => false,
            'study_office' => true, 'dispatcher' => false, 'commander' => false];
        foreach ($roles as $role => $allowed) {
            $user = $this->user($role);
            $form = $this->actingAs($user)->get(route('appeals.create'))->assertOk();
            $response = $this->createAppeal('survey');
            if ($allowed) {
                $form->assertSee('id="form-poll"', false);
                $response->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();
                $this->assertDatabaseHas('appeal_surveys', ['user_id' => $user->id]);
            } else {
                $form->assertDontSee('id="form-poll"', false);
                $response->assertForbidden();
                $this->assertDatabaseMissing('appeal_surveys', ['user_id' => $user->id]);
            }
        }
    }

    /** Проверяет, что учебное отделение может модерировать предложения и опросы как куратор. */
    public function test_study_office_can_moderate_suggestions_and_surveys(): void
    {
        $office = $this->user('study_office');
        $suggestion = $this->suggestion();
        $survey = $this->survey();

        $this->actingAs($office)
            ->get('/appeals/suggestions/'.$suggestion->id.'/show')
            ->assertOk()
            ->assertViewHas('canModerate', true);
        $this->get('/appeals/surveys/'.$survey->id.'/show')
            ->assertOk()
            ->assertViewHas('canModerate', true);
        $this->getJson('/api/v1/appeals/create')
            ->assertOk()
            ->assertJsonPath('can_create_survey', true);
        $this->getJson('/api/v1/appeals/suggestions/'.$suggestion->id)
            ->assertOk()
            ->assertJsonPath('can_moderate', true);
        $this->getJson('/api/v1/appeals/surveys/'.$survey->id)
            ->assertOk()
            ->assertJsonPath('can_moderate', true);

        $this->post(route('appeals.suggestions.create-comment', ['suggestion_id' => $suggestion->id]), [
            'user_id' => $office->id,
            'content' => 'Комментарий учебного отделения.',
            'status' => 'in_progress',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appeal_comments', [
            'appeal_suggestion_id' => $suggestion->id,
            'user_id' => $office->id,
            'content' => 'Комментарий учебного отделения.',
        ]);
        $this->assertDatabaseHas('appeal_suggestions', [
            'id' => $suggestion->id,
            'status' => 'in_progress',
        ]);

        $apiSuggestion = $this->suggestion();
        $apiSurvey = $this->survey();
        $this->postJson('/api/v1/appeals/suggestions/'.$apiSuggestion->id.'/comments', [
            'content' => 'Комментарий отделения через API.',
            'status' => 'in_progress',
        ])->assertCreated();
        $this->deleteJson('/api/v1/appeals/suggestions/'.$apiSuggestion->id)->assertOk();
        $this->deleteJson('/api/v1/appeals/surveys/'.$apiSurvey->id)->assertOk();

        $this->get(route('appelas.suggestions.delete', $suggestion->id))->assertRedirect();
        $this->get(route('appelas.surveys.delete', $survey->id))->assertRedirect();
        $this->assertDatabaseMissing('appeal_suggestions', ['id' => $suggestion->id]);
        $this->assertDatabaseMissing('appeal_surveys', ['id' => $survey->id]);
    }

    /** Проверяет ошибки валидации и отсутствие записей после отклонённого создания. */
    #[DataProvider('invalidAppeals')]
    public function test_creation_validation(string $type, array $overrides, array $errors): void
    {
        $isSurvey = $type === 'survey';
        $this->actingAs($this->user($isSurvey ? 'curator' : 'user'))->createAppeal($type, $overrides)->assertRedirect(route('appeals.create'))->assertSessionHasErrors($errors);
        $this->assertDatabaseCount('appeal_suggestions', 0);
        $this->assertDatabaseCount('appeal_surveys', 0);
        $this->assertDatabaseCount('appeal_survey_variations', 0);
    }

    /** Возвращает независимые наборы некорректных данных предложений и опросов. */
    public static function invalidAppeals(): array
    {
        return [
            'suggestion: required' => ['suggestion', ['title' => null, 'content' => null, 'appeal_category_id' => null], ['title', 'content', 'appeal_category_id']],
            'suggestion: too short' => ['suggestion', ['title' => '1234', 'content' => '123456789'], ['title', 'content']],
            'suggestion: too long' => ['suggestion', ['title' => str_repeat('a', 101), 'content' => str_repeat('b', 2001)], ['title', 'content']],
            'suggestion: invalid category' => ['suggestion', ['appeal_category_id' => 'invalid'], ['appeal_category_id']],
            'survey: required' => ['survey', ['title' => null, 'content' => null], ['title', 'content']],
            'survey: too few variations' => ['survey', ['variations' => ['Один']], ['variations']],
            'survey: too many variations' => ['survey', ['variations' => ['A', 'B', 'C', 'D', 'E', 'F', 'G']], ['variations']],
            'survey: duplicate variations' => ['survey', ['variations' => ['Один', 'Один']], ['variations.0', 'variations.1']],
            'survey: past date' => ['survey', ['expired_at' => '2000-01-01 00:00:00'], ['expired_at']],
        ];
    }

    /** Проверяет фильтры предложений по категории и всем статусам. */
    public function test_suggestions_filter_by_category_and_status(): void
    {
        $items = [];
        foreach (['open', 'in_progress', 'apply', 'reject'] as $status) {
            $items[$status] = $this->suggestion(['status' => $status]);
        }
        $other = $this->suggestion(['appeal_category_id' => $this->otherCategory->id, 'status' => 'apply']);
        $this->survey();
        $this->actingAs($this->user());
        foreach ($items as $status => $item) {
            $this->assertSame([$item->id], $this->indexIds(['category' => $this->category->id, 'status' => $status]));
        }
        $this->assertEqualsCanonicalizing(array_values(array_map(fn ($item) => $item->id, $items)), $this->indexIds(['category' => $this->category->id]));
        $this->assertEqualsCanonicalizing([$items['apply']->id, $other->id], $this->indexIds(['status' => 'apply']));
    }

    /** Проверяет фильтры опросов по категории и дате, включая точную границу. */
    public function test_surveys_filter_by_category_and_expiration(): void
    {
        $boundary = now()->addDays(5)->startOfMinute();
        $equal = $this->survey(['expired_at' => $boundary]);
        $later = $this->survey(['expired_at' => $boundary->copy()->addMinute()]);
        $earlier = $this->survey(['expired_at' => $boundary->copy()->subMinute()]);
        $withoutDate = $this->survey(['expired_at' => null]);
        $other = $this->survey(['appeal_category_id' => $this->otherCategory->id, 'expired_at' => $boundary->copy()->addDay()]);
        $this->suggestion();
        $this->actingAs($this->user());
        $filters = ['type' => 'poll', 'category' => $this->category->id, 'expired_at' => $boundary->format('Y-m-d\TH:i')];
        $this->assertEqualsCanonicalizing([$equal->id, $later->id], $this->indexIds($filters));
        $this->assertEqualsCanonicalizing([$equal->id, $later->id, $earlier->id, $withoutDate->id], $this->indexIds(['type' => 'poll', 'category' => $this->category->id]));
        $this->assertEqualsCanonicalizing([$equal->id, $later->id, $other->id], $this->indexIds(['type' => 'poll', 'expired_at' => $filters['expired_at']]));
    }

    /** Проверяет видимость анонимных предложений по роли и скрытие авторов на деталях. */
    public function test_suggestion_visibility_depends_on_role_and_group(): void
    {
        $curator = $this->user('curator');
        $own = $this->group('Своя группа', $curator);
        $other = $this->group('Чужая группа', User::factory()->create(['role' => 'curator']));
        $office = $this->user('study_office');
        $officeGroup = $this->group('Группа учебного отделения', $office);
        $author = User::factory()->create(['role' => 'user']);
        $public = $this->suggestion(['user_id' => $author->id]);
        $ownAnonymous = $this->suggestion(['user_id' => $author->id, 'is_anonymously' => true, 'group_id' => $own->id]);
        $officeAnonymous = $this->suggestion(['user_id' => $author->id, 'is_anonymously' => true, 'group_id' => $officeGroup->id]);
        $otherAnonymous = $this->suggestion(['user_id' => $author->id, 'is_anonymously' => true, 'group_id' => $other->id]);
        $ungrouped = $this->suggestion(['user_id' => $author->id, 'is_anonymously' => true]);
        $survey = $this->survey(['is_anonymously' => true]);
        $expected = ['admin' => [$public->id, $ownAnonymous->id, $officeAnonymous->id, $otherAnonymous->id, $ungrouped->id],
            'curator' => [$public->id, $ownAnonymous->id],
            'study_office' => [$public->id, $officeAnonymous->id],
            'user' => [$public->id]];
        foreach ($expected as $role => $ids) {
            $this->actingAs($this->user($role));
            $this->assertEqualsCanonicalizing($ids, $this->indexIds());
            if ($role === 'admin') {
                $this->get(route('appeals.suggestions.show', $ownAnonymous->id))->assertOk()->assertSee('Аноним')->assertDontSee($author->name);
                $this->get(route('appeals.surveys.show', $survey->id))->assertOk()->assertSee('Аноним')->assertDontSee($curator->name);
            }
        }
    }

    /** Проверяет, что автор видит своё анонимное предложение в веб- и API-списках без раскрытия имени. */
    public function test_creator_can_see_their_own_anonymous_suggestion(): void
    {
        $creator = $this->user();
        $otherAuthor = $this->user('sergeant');
        $ownAnonymous = $this->suggestion(['user_id' => $creator->id, 'is_anonymously' => true]);
        $otherAnonymous = $this->suggestion(['user_id' => $otherAuthor->id, 'is_anonymously' => true]);
        $public = $this->suggestion(['user_id' => $otherAuthor->id]);
        $expectedIds = [$ownAnonymous->id, $public->id];

        $this->actingAs($creator);

        $this->assertEqualsCanonicalizing($expectedIds, $this->indexIds());

        $response = $this->getJson('/api/v1/appeals')->assertOk();
        $apiSuggestions = collect($response->json('suggestions.data'));
        $this->assertEqualsCanonicalizing($expectedIds, $apiSuggestions->pluck('id')->all());
        $this->assertSame('Аноним', $apiSuggestions->firstWhere('id', $ownAnonymous->id)['author_name']);
        $this->assertSame(2, $response->json('total_appeals'));
    }

    /** Проверяет, что анонимное предложение доступно создавшему его куратору вне его группы. */
    public function test_curator_can_see_their_own_anonymous_suggestion_outside_their_group(): void
    {
        $curator = $this->user('curator');
        $this->group('Группа куратора', $curator);
        $otherGroup = $this->group('Чужая группа', User::factory()->create(['role' => 'curator']));
        $ownAnonymous = $this->suggestion([
            'user_id' => $curator->id,
            'group_id' => $otherGroup->id,
            'is_anonymously' => true,
        ]);

        $this->actingAs($curator);

        $this->assertSame([$ownAnonymous->id], $this->indexIds());
    }

    /** Проверяет голосование, сроки, раскрытие результатов, независимость и проценты. */
    public function test_voting_results_and_expiration(): void
    {
        $survey = $this->survey();
        $first = $this->variation($survey);
        $second = $this->variation($survey, 'Другой вариант');
        $third = $this->variation($survey, 'Третий вариант');
        $url = route('appeals.surveys.show', $survey->id);
        $user = $this->user();
        $this->actingAs($user)->get($url)->assertOk()->assertViewHas('showResults', false);
        $this->vote($survey, (string) $first->id)->assertRedirect($url)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appeal_survey_answers', ['user_id' => $user->id, 'answer_survey_variant_id' => $first->id]);
        $variants = $this->surveyResults($survey, 1, $first->id);
        $this->assertSame([$first->id => true, $second->id => false, $third->id => false], $variants->pluck('is_my_choice', 'id')->all());
        $this->actingAs($this->user('curator'));
        $this->vote($survey, $first->id)->assertRedirect($url)->assertSessionHasNoErrors();
        AppealSurveyAnswer::factory()->for($second, 'variation')->for($this->user('teacher'), 'user')->create();
        $other = $this->survey(['expired_at' => null]);
        $this->actingAs($user)->vote($other, $this->variation($other)->id)->assertRedirect(route('appeals.surveys.show', $other->id))->assertSessionHasNoErrors();
        $this->assertSame(1, $other->answers()->count());
        $variants = $this->surveyResults($survey, 3, $first->id);
        $this->assertSame([2, 1, 0], $variants->pluck('votes_count')->all());
        $this->assertSame([$first->id => 67.0, $second->id => 33.0, $third->id => 0.0], $variants->pluck('percent', 'id')->all());
        $expired = $this->survey(['expired_at' => now()->subMinute()]);
        $variant = $this->variation($expired);
        $url = route('appeals.surveys.show', $expired->id);
        $this->surveyResults($expired, 0);
        $this->vote($expired, $variant->id)->assertRedirect($url)->assertSessionHas('error', 'Опрос уже завершён, голосование невозможно.');
        $this->assertSame(0, $expired->answers()->count());
    }

    /** Проверяет запрет повторного голоса за любой вариант и приоритет срока. */
    public function test_duplicate_vote_is_rejected(): void
    {
        $survey = $this->survey();
        $first = $this->variation($survey);
        $second = $this->variation($survey, 'Другой вариант');
        $url = route('appeals.surveys.show', $survey->id);
        $this->actingAs($this->user())->vote($survey, $first->id)->assertRedirect($url)->assertSessionHasNoErrors();
        foreach ([$first, $second] as $variant) {
            $this->vote($survey, $variant->id)->assertRedirect($url)->assertSessionHas('error', 'Вы уже голосовали в этом опросе.');
        }
        $survey->update(['expired_at' => now()->subMinute()]);
        $this->vote($survey, $first->id)->assertRedirect($url)->assertSessionHas('error', 'Опрос уже завершён, голосование невозможно.');
        $this->assertSame([$first->id], $survey->answers()->pluck('answer_survey_variant_id')->all());
    }

    /** Проверяет, что нельзя проголосовать без варианта или за вариант другого опроса. */
    #[DataProvider('invalidVotes')]
    public function test_vote_rejects_invalid_variant(int|string|null $variant): void
    {
        $survey = $this->survey();
        $this->variation($survey);
        if ($variant === 'foreign') {
            $variant = $this->variation($this->survey())->id;
        }
        $this->actingAs($this->user())->vote($survey, $variant)->assertRedirect(route('appeals.surveys.show', $survey->id))->assertSessionHasErrors('answer_variant_id');
        $this->assertDatabaseCount('appeal_survey_answers', 0);
    }

    /** Возвращает отдельные наборы для отсутствующего, несуществующего и чужого варианта. */
    public static function invalidVotes(): array
    {
        return ['missing' => [null], 'nonexistent' => [999999], 'foreign survey' => ['foreign']];
    }

    /** Создаёт и переиспользует пользователя каждой роли в рамках теста. */
    private function user(string $role = 'user'): User
    {
        return $this->users[$role] ??= User::factory()->create(['role' => $role, 'name' => 'Тестовый '.$role]);
    }

    /** Формирует валидные данные обращения с переопределениями и вариантами для опроса. */
    private function payload(string $type, array $overrides = []): array
    {
        $base = ['title' => 'Обращение по улучшению', 'content' => 'Описание обращения по улучшению столовой.', 'appeal_category_id' => $this->category->id];
        $extra = $type === 'survey' ? ['expired_at' => now()->addDays(3)->format('Y-m-d H:i:s'), 'variations' => ['Первый вариант', 'Второй вариант']] : [];

        return array_replace($base + $extra, $overrides);
    }

    /** Отправляет создание обращения с формы и возвращает ответ. */
    private function createAppeal(string $type, array $overrides = []): TestResponse
    {
        $route = ['suggestion' => 'appeals.suggestions.create', 'survey' => 'appeals.surveys.create'][$type];

        return $this->from(route('appeals.create'))->post(route($route), $this->payload($type, $overrides));
    }

    /** Создаёт публичное предложение с предсказуемыми значениями фабрики. */
    private function suggestion(array $attributes = []): AppealSuggestion
    {
        return AppealSuggestion::factory()->create(array_replace(['user_id' => $this->user()->id,
            'appeal_category_id' => $this->category->id, 'is_anonymously' => false, 'status' => 'open', 'group_id' => null], $attributes));
    }

    /** Создаёт публичный опрос с предсказуемыми значениями фабрики. */
    private function survey(array $attributes = []): AppealSurvey
    {
        return AppealSurvey::factory()->create(array_replace(['user_id' => $this->user('curator')->id,
            'appeal_category_id' => $this->category->id, 'is_anonymously' => false, 'expired_at' => now()->addDays(3), 'group_id' => null], $attributes));
    }

    /** Создаёт вариант ответа и привязывает его к указанному опросу. */
    private function variation(AppealSurvey $survey, string $content = 'Вариант ответа'): AppealSurveyVariation
    {
        return AppealSurveyVariation::factory()->for($survey, 'survey')->create(['content' => $content]);
    }

    /** Создаёт группу с обязательными отделением и ротой для проверки видимости. */
    private function group(string $name, ?User $curator = null)
    {
        $department = DB::table('departments')->insertGetId(['name' => 'Отделение '.$name]);
        $company = DB::table('companies')->insertGetId(['department_id' => $department]);

        return Group::factory()->create(['company_id' => $company, 'name' => $name, 'curator_id' => $curator?->id]);
    }

    /** Возвращает идентификаторы текущей вкладки в порядке пагинатора. */
    private function indexIds(array $filters = []): array
    {
        $collection = ($filters['type'] ?? 'suggestion') === 'poll' ? 'surveys' : 'suggestions';

        return $this->get(route('appeals.index', $filters))->assertOk()->viewData($collection)->getCollection()->modelKeys();
    }

    /** Проверяет раскрытие результатов и возвращает варианты для дальнейших утверждений. */
    private function surveyResults(AppealSurvey $survey, int $total, ?int $voted = null): Collection
    {
        return $this->get(route('appeals.surveys.show', $survey->id))->assertOk()->assertViewHas('showResults', true)
            ->assertViewHas('totalVotes', $total)->assertViewHas('userVotedId', $voted)->viewData('variations');
    }

    /** Отправляет голос со страницы опроса, допуская отсутствие варианта. */
    private function vote(AppealSurvey $survey, int|string|null $variant): TestResponse
    {
        return $this->from(route('appeals.surveys.show', $survey->id))->post(route('appeals.surveys.vote', $survey->id), $variant === null ? [] : ['answer_variant_id' => $variant]);
    }
}
