<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\StudentProfile;
use App\Models\SurveyAndSuggestions\AppealCategory;
use App\Models\SurveyAndSuggestions\AppealSuggestion;
use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\SurveyAndSuggestions\AppealSurveyAnswer;
use App\Models\SurveyAndSuggestions\AppealSurveyVariation;
use App\Models\User;
use Database\Seeders\SurveyAndSuggestions\AppealCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SurveyAndSuggestionsTest extends TestCase
{
    use RefreshDatabase;

    private ?User $student = null;

    private ?User $curator = null;

    private AppealCategory $category;

    private AppealCategory $otherCategory;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        $this->seed(AppealCategorySeeder::class);
        $this->category = AppealCategory::where('name', 'Столовая')->firstOrFail();
        $this->otherCategory = AppealCategory::where('name', 'Общежитие')->firstOrFail();
    }

    public function test_response(): void
    {
        $this->actingAs($this->user())->get(route('appeals.index'))
            ->assertOk()->assertViewIs('survey_and_suggestions.index')
            ->assertViewHas('activeType', 'suggestion')
            ->assertViewHas('suggestions', fn ($items) => $items->total() === 0)
            ->assertViewHas('categories', fn ($categories) => $categories->count() === 11);
    }

    public function test_redirect(): void
    {
        $survey = $this->survey();
        $variation = $this->variation($survey);

        $this->get(route('appeals.index'))->assertRedirect(route('login'));
        $this->get(route('appeals.create'))->assertRedirect(route('login'));
        $this->post(route('appeals.suggestions.create'), $this->suggestionPayload())->assertRedirect(route('login'));
        $this->post(route('appeals.surveys.create'), $this->surveyPayload())->assertRedirect(route('login'));
        $this->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $variation->id])->assertRedirect(route('login'));
        $this->assertDatabaseCount('appeal_survey_answers', 0);
    }

    public function test_create_appeal_suggestion(): void
    {
        $user = $this->user();
        $other = $this->user('curator');
        $payload = $this->suggestionPayload(['user_id' => $other->id]);

        $this->actingAs($user)->post(route('appeals.suggestions.create'), $payload)
            ->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appeal_suggestions', [
            'user_id' => $user->id, 'title' => $payload['title'], 'content' => $payload['content'],
            'appeal_category_id' => $this->category->id, 'status' => 'open', 'is_anonymously' => false,
        ]);
        $this->assertDatabaseCount('appeal_suggestions', 1);
    }

    public function test_suggestion_uses_the_student_profile_group(): void
    {
        $user = $this->user();
        $group = $this->group('Своя группа');
        $other = $this->group('Чужая группа');
        StudentProfile::create(['user_id' => $user->id, 'group_id' => $group->id]);

        $this->actingAs($user)->post(route('appeals.suggestions.create'), $this->suggestionPayload([
            'group_id' => $other->id, 'is_anonymously' => true,
        ]))->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appeal_suggestions', ['user_id' => $user->id, 'group_id' => $group->id, 'is_anonymously' => true]);
    }

    #[DataProvider('suggestionRoles')]
    public function test_authenticated_roles_can_create_suggestions(string $role): void
    {
        $user = $this->user($role);

        $this->actingAs($user)->post(route('appeals.suggestions.create'), $this->suggestionPayload())
            ->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appeal_suggestions', ['user_id' => $user->id, 'status' => 'open']);
    }

    public static function suggestionRoles(): array
    {
        return ['student' => ['user'], 'sergeant' => ['sergeant'], 'teacher' => ['teacher'], 'admin' => ['admin']];
    }

    public function test_create_appeal_survey(): void
    {
        $curator = $this->user('curator');
        $payload = $this->surveyPayload(['user_id' => $this->user()->id]);

        $this->actingAs($curator)->post(route('appeals.surveys.create'), $payload)
            ->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();

        $survey = AppealSurvey::sole();
        $this->assertSame($curator->id, $survey->user_id);
        $this->assertSame($this->category->id, $survey->appeal_category_id);
        $this->assertSame($payload['expired_at'], $survey->expired_at->format('Y-m-d H:i:s'));
        $this->assertSame($payload['variations'], $survey->variations->pluck('content')->all());
        $this->assertDatabaseCount('appeal_survey_variations', 2);
    }

    public function test_survey_can_be_created_without_expiration(): void
    {
        $this->actingAs($this->user('curator'))
            ->post(route('appeals.surveys.create'), $this->surveyPayload(['expired_at' => null]))
            ->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();

        $this->assertNull(AppealSurvey::sole()->expired_at);
    }

    #[DataProvider('surveyRoles')]
    public function test_survey_creation_and_form_are_restricted_by_role(string $role, bool $allowed): void
    {
        $user = $this->user($role);
        $form = $this->actingAs($user)->get(route('appeals.create'))->assertOk();
        $response = $this->post(route('appeals.surveys.create'), $this->surveyPayload());

        if ($allowed) {
            $form->assertSee('id="form-poll"', false);
            $response->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('appeal_surveys', ['user_id' => $user->id]);
            $this->assertDatabaseCount('appeal_survey_variations', 2);
        } else {
            $form->assertDontSee('id="form-poll"', false);
            $response->assertForbidden();
            $this->assertDatabaseCount('appeal_surveys', 0);
            $this->assertDatabaseCount('appeal_survey_variations', 0);
        }
    }

    public static function surveyRoles(): array
    {
        return [
            'admin' => ['admin', true], 'curator' => ['curator', true], 'sergeant' => ['sergeant', true],
            'student' => ['user', false], 'teacher' => ['teacher', false], 'study office' => ['study_office', false],
            'dispatcher' => ['dispatcher', false], 'commander' => ['commander', false],
        ];
    }

    #[DataProvider('invalidSuggestions')]
    public function test_suggestion_validation(array $overrides, array $errors): void
    {
        $this->actingAs($this->user())->from(route('appeals.create'))
            ->post(route('appeals.suggestions.create'), $this->suggestionPayload($overrides))
            ->assertRedirect(route('appeals.create'))->assertSessionHasErrors($errors);

        $this->assertDatabaseCount('appeal_suggestions', 0);
    }

    public static function invalidSuggestions(): array
    {
        return [
            'required fields' => [['title' => null, 'content' => null, 'appeal_category_id' => null], ['title', 'content', 'appeal_category_id']],
            'short title' => [['title' => '1234'], ['title']],
            'short content' => [['content' => '123456789'], ['content']],
            'invalid category' => [['appeal_category_id' => 'invalid'], ['appeal_category_id']],
            'invalid anonymity' => [['is_anonymously' => 'invalid'], ['is_anonymously']],
        ];
    }

    #[DataProvider('invalidSurveys')]
    public function test_survey_validation(array $overrides, array $errors): void
    {
        $this->actingAs($this->user('curator'))->from(route('appeals.create'))
            ->post(route('appeals.surveys.create'), $this->surveyPayload($overrides))
            ->assertRedirect(route('appeals.create'))->assertSessionHasErrors($errors);

        $this->assertDatabaseCount('appeal_surveys', 0);
        $this->assertDatabaseCount('appeal_survey_variations', 0);
    }

    public static function invalidSurveys(): array
    {
        return [
            'required fields' => [['title' => null, 'content' => null], ['title', 'content']],
            'too few variations' => [['variations' => ['Один']], ['variations']],
            'too many variations' => [['variations' => ['A', 'B', 'C', 'D', 'E', 'F', 'G']], ['variations']],
            'duplicate variations' => [['variations' => ['Один', 'Один']], ['variations.0', 'variations.1']],
            'past date' => [['expired_at' => '2000-01-01 00:00:00'], ['expired_at']],
            'invalid category' => [['appeal_category_id' => 'invalid'], ['appeal_category_id']],
        ];
    }

    public function test_suggestions_filter_by_category_and_status(): void
    {
        $matching = $this->suggestion(['status' => 'apply']);
        $otherStatus = $this->suggestion(['status' => 'reject']);
        $otherCategory = $this->suggestion(['appeal_category_id' => $this->otherCategory->id, 'status' => 'apply']);
        $this->survey();

        $this->actingAs($this->user());
        $response = $this->get(route('appeals.index', ['category' => $this->category->id, 'status' => 'apply']))->assertOk();
        $this->assertSame([$matching->id], $this->ids($response->viewData('suggestions')));

        $response = $this->get(route('appeals.index', ['category' => $this->category->id]))->assertOk();
        $this->assertEqualsCanonicalizing([$matching->id, $otherStatus->id], $this->ids($response->viewData('suggestions')));
        $response = $this->get(route('appeals.index', ['status' => 'apply']))->assertOk();
        $this->assertEqualsCanonicalizing([$matching->id, $otherCategory->id], $this->ids($response->viewData('suggestions')));
    }

    #[DataProvider('suggestionStatuses')]
    public function test_suggestion_status_filters(string $status): void
    {
        $matching = $this->suggestion(['status' => $status]);
        $this->suggestion(['status' => $status === 'open' ? 'reject' : 'open']);

        $response = $this->actingAs($this->user())->get(route('appeals.index', ['status' => $status]))->assertOk();
        $this->assertSame([$matching->id], $this->ids($response->viewData('suggestions')));
    }

    public static function suggestionStatuses(): array
    {
        return ['open' => ['open'], 'in progress' => ['in_progress'], 'apply' => ['apply'], 'reject' => ['reject']];
    }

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
        $response = $this->get(route('appeals.index', $filters))->assertOk();
        $this->assertEqualsCanonicalizing([$equal->id, $later->id], $this->ids($response->viewData('surveys')));

        $response = $this->get(route('appeals.index', ['type' => 'poll', 'category' => $this->category->id]))->assertOk();
        $this->assertEqualsCanonicalizing([$equal->id, $later->id, $earlier->id, $withoutDate->id], $this->ids($response->viewData('surveys')));
        $response = $this->get(route('appeals.index', ['type' => 'poll', 'expired_at' => $filters['expired_at']]))->assertOk();
        $this->assertEqualsCanonicalizing([$equal->id, $later->id, $other->id], $this->ids($response->viewData('surveys')));
    }

    public function test_filters_show_empty_state(): void
    {
        $this->suggestion();
        $this->survey();
        $empty = AppealCategory::where('name', 'Кабинет')->firstOrFail();
        $this->actingAs($this->user());

        $this->get(route('appeals.index', ['category' => $empty->id]))->assertOk()->assertSee('Предложений по выбранным фильтрам не найдено.');
        $this->get(route('appeals.index', ['type' => 'poll', 'category' => $empty->id]))->assertOk()->assertSee('Опросов по выбранным фильтрам не найдено.');
    }

    public function test_suggestions_are_paginated(): void
    {
        $ids = [];
        foreach (range(0, 10) as $index) {
            $ids[] = $this->suggestion(['created_at' => now()->subMinutes($index + 1)])->id;
        }

        $this->actingAs($this->user());
        $response = $this->get(route('appeals.index'))->assertOk();
        $this->assertSame(array_slice($ids, 0, 10), $this->ids($response->viewData('suggestions')));
        $response = $this->get(route('appeals.index', ['page' => 2]))->assertOk();
        $this->assertSame([$ids[10]], $this->ids($response->viewData('suggestions')));
    }

    public function test_surveys_are_paginated(): void
    {
        $ids = [];
        foreach (range(0, 10) as $index) {
            $ids[] = $this->survey(['created_at' => now()->subMinutes($index + 1)])->id;
        }

        $this->actingAs($this->user());
        $response = $this->get(route('appeals.index', ['type' => 'poll']))->assertOk();
        $this->assertSame(array_slice($ids, 0, 10), $this->ids($response->viewData('surveys')));
        $response = $this->get(route('appeals.index', ['type' => 'poll', 'page' => 2]))->assertOk();
        $this->assertSame([$ids[10]], $this->ids($response->viewData('surveys')));
    }

    #[DataProvider('visibilityRoles')]
    public function test_suggestion_visibility_depends_on_role_and_group(string $role, array $visible): void
    {
        $curator = $this->user('curator');
        $own = $this->group('Своя группа', $curator);
        $other = $this->group('Чужая группа', $this->user('admin'));
        $items = [
            'public' => $this->suggestion(['title' => 'Публичное предложение']),
            'own' => $this->suggestion(['title' => 'Анонимное своей группы', 'is_anonymously' => true, 'group_id' => $own->id]),
            'other' => $this->suggestion(['title' => 'Анонимное чужой группы', 'is_anonymously' => true, 'group_id' => $other->id]),
            'ungrouped' => $this->suggestion(['title' => 'Анонимное без группы', 'is_anonymously' => true]),
        ];

        $response = $this->actingAs($this->user($role))->get(route('appeals.index'))->assertOk();
        $expected = array_map(fn ($key) => $items[$key]->id, $visible);
        $this->assertEqualsCanonicalizing($expected, $this->ids($response->viewData('suggestions')));
    }

    public static function visibilityRoles(): array
    {
        return [
            'admin' => ['admin', ['public', 'own', 'other', 'ungrouped']],
            'curator' => ['curator', ['public', 'own']],
            'student' => ['user', ['public']],
        ];
    }

    public function test_user_can_vote_and_results_are_hidden_until_voting(): void
    {
        $survey = $this->survey();
        $first = $this->variation($survey);
        $second = $this->variation($survey, 'Другой вариант');
        $url = route('appeals.surveys.show', $survey->id);
        $this->actingAs($this->user())->get($url)->assertOk()->assertViewHas('showResults', false);

        $this->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => (string) $first->id])
            ->assertRedirect($url)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appeal_survey_answers', ['user_id' => $this->user()->id, 'answer_survey_variant_id' => $first->id]);
        $response = $this->get($url)->assertOk()->assertViewHas('showResults', true)->assertViewHas('totalVotes', 1);
        $variations = $response->viewData('variations');
        $this->assertTrue($variations->firstWhere('id', $first->id)['is_my_choice']);
        $this->assertFalse($variations->firstWhere('id', $second->id)['is_my_choice']);
    }

    #[DataProvider('repeatedChoices')]
    public function test_duplicate_vote_is_rejected(bool $sameVariation): void
    {
        $survey = $this->survey();
        $first = $this->variation($survey);
        $second = $this->variation($survey, 'Другой вариант');
        $url = route('appeals.surveys.show', $survey->id);
        $this->actingAs($this->user())->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $first->id])
            ->assertRedirect($url)->assertSessionHasNoErrors();

        $this->from($url)->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $sameVariation ? $first->id : $second->id])
            ->assertRedirect($url)->assertSessionHas('error', 'Вы уже голосовали в этом опросе.');

        $this->assertDatabaseCount('appeal_survey_answers', 1);
        $this->assertSame($first->id, $survey->userVoteId($this->user()->id));
    }

    public static function repeatedChoices(): array
    {
        return ['same variation' => [true], 'different variation' => [false]];
    }

    public function test_votes_are_independent_for_users_and_surveys(): void
    {
        $first = $this->survey();
        $firstVariant = $this->variation($first);
        $second = $this->survey();
        $secondVariant = $this->variation($second);

        foreach ([[$this->user(), $first, $firstVariant], [$this->user('curator'), $first, $firstVariant], [$this->user(), $second, $secondVariant]] as [$user, $survey, $variant]) {
            $this->actingAs($user)->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $variant->id])
                ->assertRedirect(route('appeals.surveys.show', $survey->id))->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('appeal_survey_answers', 3);
        $this->assertSame(2, $first->answers()->count());
        $this->assertSame(1, $second->answers()->count());
    }

    public function test_expired_survey_rejects_votes(): void
    {
        $survey = $this->survey(['expired_at' => now()->subMinute()]);
        $variant = $this->variation($survey);
        $url = route('appeals.surveys.show', $survey->id);

        $this->actingAs($this->user())->get($url)->assertOk()->assertViewHas('showResults', true);
        $this->from($url)->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $variant->id])
            ->assertRedirect($url)->assertSessionHas('error', 'Опрос уже завершён, голосование невозможно.');
        $this->assertDatabaseCount('appeal_survey_answers', 0);
    }

    public function test_survey_without_expiration_allows_vote(): void
    {
        $survey = $this->survey(['expired_at' => null]);
        $variant = $this->variation($survey);

        $this->actingAs($this->user())->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $variant->id])
            ->assertRedirect(route('appeals.surveys.show', $survey->id))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('appeal_survey_answers', 1);
    }

    #[DataProvider('invalidVotes')]
    public function test_vote_rejects_invalid_variant(int|string|null $variant): void
    {
        $survey = $this->survey();
        $this->variation($survey);
        if ($variant === 'foreign') {
            $variant = $this->variation($this->survey())->id;
        }
        $url = route('appeals.surveys.show', $survey->id);

        $this->actingAs($this->user())->from($url)
            ->post(route('appeals.surveys.vote', $survey->id), $variant === null ? [] : ['answer_variant_id' => $variant])
            ->assertRedirect($url)->assertSessionHasErrors('answer_variant_id');
        $this->assertDatabaseCount('appeal_survey_answers', 0);
    }

    public static function invalidVotes(): array
    {
        return ['missing' => [null], 'nonexistent' => [999999], 'foreign survey' => ['foreign']];
    }

    public function test_missing_survey_returns_not_found(): void
    {
        $this->actingAs($this->user())->get(route('appeals.surveys.show', 999999))->assertNotFound();
        $this->post(route('appeals.surveys.vote', 999999), ['answer_variant_id' => 999999])->assertNotFound();
    }

    public function test_missing_suggestion_returns_not_found(): void
    {
        $this->actingAs($this->user())->get(route('appeals.suggestions.show', 999999))->assertNotFound();
    }

    public function test_vote_results_show_counts_and_percentages(): void
    {
        $survey = $this->survey();
        $first = $this->variation($survey);
        $second = $this->variation($survey, 'Другой вариант');
        $third = $this->variation($survey, 'Третий вариант');
        $user = $this->user();
        $other = $this->user('teacher');
        foreach ([[$first, $this->user('curator')], [$first, $other], [$second, $user]] as [$variant, $voter]) {
            AppealSurveyAnswer::factory()->for($variant, 'variation')->for($voter, 'user')->create();
        }

        $response = $this->actingAs($user)->get(route('appeals.surveys.show', $survey->id))
            ->assertOk()->assertViewHas('totalVotes', 3);
        $variants = $response->viewData('variations');
        $this->assertSame(67.0, $variants->firstWhere('id', $first->id)['percent']);
        $this->assertSame(33.0, $variants->firstWhere('id', $second->id)['percent']);
        $this->assertSame(0.0, $variants->firstWhere('id', $third->id)['percent']);
    }

    public function test_survey_show_hides_anonymous_author(): void
    {
        $survey = $this->survey(['is_anonymously' => true]);
        $variant = $this->variation($survey, 'Вариант опроса');

        $this->actingAs($this->user())->get(route('appeals.surveys.show', $survey->id))
            ->assertOk()->assertSee('Аноним')->assertDontSee($this->user('curator')->name)->assertSee($variant->content);
    }

    public function test_suggestion_show_hides_anonymous_author(): void
    {
        $suggestion = $this->suggestion(['is_anonymously' => true, 'status' => 'in_progress']);

        $this->actingAs($this->user('curator'))->get(route('appeals.suggestions.show', $suggestion->id))
            ->assertOk()->assertViewHas('statusLabel', 'На рассмотрении')
            ->assertSee('Аноним')->assertDontSee($this->user()->name);
    }

    private function user(string $role = 'user'): User
    {
        return match ($role) {
            'user' => $this->student ??= User::factory()->create(['role' => 'user', 'name' => 'Тестовый курсант']),
            'curator' => $this->curator ??= User::factory()->create(['role' => 'curator', 'name' => 'Тестовый куратор']),
            default => User::factory()->create(['role' => $role]),
        };
    }

    private function suggestionPayload(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Предложение по улучшению', 'content' => 'Описание предложения по улучшению столовой.',
            'appeal_category_id' => $this->category->id,
        ], $overrides);
    }

    private function surveyPayload(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Опрос по улучшению', 'content' => 'Выберите вариант улучшения столовой.',
            'appeal_category_id' => $this->category->id, 'expired_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'variations' => ['Первый вариант', 'Второй вариант'],
        ], $overrides);
    }

    private function suggestion(array $attributes = []): AppealSuggestion
    {
        return AppealSuggestion::factory()->create(array_replace([
            'user_id' => $this->user()->id, 'appeal_category_id' => $this->category->id,
            'is_anonymously' => false, 'status' => 'open', 'group_id' => null,
        ], $attributes));
    }

    private function survey(array $attributes = []): AppealSurvey
    {
        return AppealSurvey::factory()->create(array_replace([
            'user_id' => $this->user('curator')->id, 'appeal_category_id' => $this->category->id,
            'is_anonymously' => false, 'expired_at' => now()->addDays(3), 'group_id' => null,
        ], $attributes));
    }

    private function variation(AppealSurvey $survey, string $content = 'Вариант ответа'): AppealSurveyVariation
    {
        return AppealSurveyVariation::factory()->for($survey, 'survey')->create(['content' => $content]);
    }

    private function group(string $name, ?User $curator = null): Group
    {
        $department = DB::table('departments')->insertGetId(['name' => 'Отделение '.$name]);
        $company = DB::table('companies')->insertGetId(['department_id' => $department]);

        return Group::factory()->create(['company_id' => $company, 'name' => $name, 'curator_id' => $curator?->id]);
    }

    private function ids($paginator): array
    {
        return $paginator->getCollection()->modelKeys();
    }
}
