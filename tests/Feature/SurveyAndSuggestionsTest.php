<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\StudentProfile;
use App\Models\SurveyAndSuggestions\AppealCategory;
use App\Models\SurveyAndSuggestions\AppealComment;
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
        $this->actingAs($this->student())
            ->get(route('appeals.index'))
            ->assertOk()
            ->assertViewIs('survey_and_suggestions.index')
            ->assertViewHas('activeType', 'suggestion')
            ->assertViewHas('isPoll', false)
            ->assertViewHas('user_id', $this->student()->id)
            ->assertViewHas('user_role', 'user')
            ->assertViewHas('categories', fn ($categories) => $categories->count() === 11
                && $categories->first()->name === 'Столовая'
                && $categories->last()->name === 'Другое')
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->total() === 0)
            ->assertViewHas('surveys', fn ($surveys) => $surveys === null)
            ->assertViewHas('total_appeals', 0)
            ->assertViewHas('total_reviewed_suggestions', 0)
            ->assertSee('Список предложений');
    }

    public function test_redirect(): void
    {
        $suggestion = $this->suggestion();
        $survey = $this->survey();
        $variation = $this->variation($survey);

        $this->get(route('appeals.index'))->assertRedirect(route('login'));
        $this->get(route('appeals.create'))->assertRedirect(route('login'));
        $this->post(route('appeals.suggestions.create'), $this->suggestionPayload())->assertRedirect(route('login'));
        $this->post(route('appeals.surveys.create'), $this->surveyPayload())->assertRedirect(route('login'));
        $this->get(route('appeals.suggestions.show', $suggestion->id))->assertRedirect(route('login'));
        $this->get(route('appeals.surveys.show', $survey->id))->assertRedirect(route('login'));
        $this->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $variation->id])->assertRedirect(route('login'));
        $this->post(route('appeals.suggestions.create-comment', $suggestion->id), [
            'suggestion_id' => $suggestion->id,
            'user_id' => $this->curator()->id,
            'content' => 'Комментарий от куратора',
        ])->assertRedirect(route('login'));
        $this->get(route('appelas.suggestions.delete', $suggestion->id))->assertRedirect(route('login'));
        $this->get(route('appelas.surveys.delete', $survey->id))->assertRedirect(route('login'));
        $this->get(route('appeals.surveys.pdf', $survey->id))->assertRedirect(route('login'));

        $this->assertDatabaseCount('appeal_suggestions', 1);
        $this->assertDatabaseCount('appeal_surveys', 1);
        $this->assertDatabaseCount('appeal_survey_answers', 0);
        $this->assertDatabaseCount('appeal_comments', 0);
    }

    public function test_factories_create_related_appeals_and_votes(): void
    {
        $suggestion = AppealSuggestion::factory()->for($this->student(), 'user')->create([
            'appeal_category_id' => $this->category->id,
        ]);
        $survey = AppealSurvey::factory()->for($this->curator(), 'user')->create([
            'appeal_category_id' => $this->otherCategory->id,
        ]);
        $variation = AppealSurveyVariation::factory()->for($survey, 'survey')->create();
        $answer = AppealSurveyAnswer::factory()->for($variation, 'variation')->for($this->student(), 'user')->create();
        $comment = AppealComment::factory()->for($suggestion, 'suggestion')->for($this->curator(), 'user')->create();

        $this->assertTrue($suggestion->user->is($this->student()));
        $this->assertTrue($suggestion->category->is($this->category));
        $this->assertTrue($survey->user->is($this->curator()));
        $this->assertTrue($survey->category->is($this->otherCategory));
        $this->assertTrue($survey->variations->sole()->is($variation));
        $this->assertTrue($survey->answers->sole()->is($answer));
        $this->assertTrue($suggestion->comments->sole()->is($comment));
        $this->assertTrue($answer->variation->is($variation));
        $this->assertTrue($answer->user->is($this->student()));
    }

    public function test_create_appeal_suggestion(): void
    {
        $payload = $this->suggestionPayload(['status' => 'open', 'user_id' => $this->curator()->id]);

        $this->actingAs($this->student())
            ->post(route('appeals.suggestions.create'), $payload)
            ->assertRedirect(route('appeals.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success_message', 'Предложение создано');

        $this->assertDatabaseHas('appeal_suggestions', [
            'user_id' => $this->student()->id,
            'title' => $payload['title'],
            'content' => $payload['content'],
            'appeal_category_id' => $this->category->id,
            'group_id' => null,
            'is_anonymously' => false,
            'status' => 'open',
        ]);
        $this->assertDatabaseCount('appeal_suggestions', 1);
    }

    public function test_suggestion_defaults_to_open_and_non_anonymous(): void
    {
        $payload = $this->suggestionPayload();
        unset($payload['is_anonymously'], $payload['group_id']);

        $this->actingAs($this->student())
            ->post(route('appeals.suggestions.create'), $payload)
            ->assertRedirect(route('appeals.index'))
            ->assertSessionHasNoErrors();

        $suggestion = AppealSuggestion::sole();
        $this->assertSame('open', $suggestion->status);
        $this->assertFalse((bool) $suggestion->is_anonymously);
        $this->assertNull($suggestion->group_id);
    }

    public function test_student_suggestion_uses_the_profile_group_instead_of_the_submitted_group(): void
    {
        $ownGroup = $this->group('Группа курсанта');
        $otherGroup = $this->group('Другая группа');
        $profile = StudentProfile::create(['user_id' => $this->student()->id, 'group_id' => $ownGroup->id]);
        $this->assertSame($ownGroup->id, $profile->fresh()->group_id);
        $this->assertSame($ownGroup->id, StudentProfile::where('user_id', $this->student()->id)->value('group_id'));

        $this->actingAs($this->student())
            ->post(route('appeals.suggestions.create'), $this->suggestionPayload([
                'group_id' => $otherGroup->id,
                'is_anonymously' => true,
            ]))
            ->assertRedirect(route('appeals.index'))
            ->assertSessionHasNoErrors();

        $suggestion = AppealSuggestion::sole();
        $this->assertSame($ownGroup->id, $suggestion->group_id);
        $this->assertTrue((bool) $suggestion->is_anonymously);
    }

    public function test_sergeant_suggestion_uses_the_profile_group_too(): void
    {
        $sergeant = User::factory()->create(['role' => 'sergeant']);
        $group = $this->group('Группа старшины');
        StudentProfile::create(['user_id' => $sergeant->id, 'group_id' => $group->id]);

        $this->actingAs($sergeant)
            ->post(route('appeals.suggestions.create'), $this->suggestionPayload())
            ->assertRedirect(route('appeals.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appeal_suggestions', [
            'user_id' => $sergeant->id,
            'group_id' => $group->id,
        ]);
    }

    #[DataProvider('suggestionRoles')]
    public function test_authenticated_roles_can_create_suggestions(string $role): void
    {
        $user = $role === 'user' ? $this->student() : User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->post(route('appeals.suggestions.create'), $this->suggestionPayload())
            ->assertRedirect(route('appeals.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appeal_suggestions', ['user_id' => $user->id, 'status' => 'open']);
    }

    public static function suggestionRoles(): array
    {
        return [
            'student' => ['user'],
            'sergeant' => ['sergeant'],
            'curator' => ['curator'],
            'admin' => ['admin'],
            'teacher' => ['teacher'],
            'study office' => ['study_office'],
            'dispatcher' => ['dispatcher'],
            'commander' => ['commander'],
        ];
    }

    #[DataProvider('invalidSuggestionPayloads')]
    public function test_suggestion_creation_rejects_invalid_data(array $overrides, array $errors): void
    {
        $this->actingAs($this->student())
            ->from(route('appeals.create'))
            ->post(route('appeals.suggestions.create'), $this->suggestionPayload($overrides))
            ->assertRedirect(route('appeals.create'))
            ->assertSessionHasErrors($errors);

        $this->assertDatabaseCount('appeal_suggestions', 0);
    }

    public static function invalidSuggestionPayloads(): array
    {
        return [
            'missing title' => [['title' => null], ['title']],
            'short title' => [['title' => '1234'], ['title']],
            'long title' => [['title' => str_repeat('a', 101)], ['title']],
            'missing content' => [['content' => null], ['content']],
            'short content' => [['content' => '123456789'], ['content']],
            'long content' => [['content' => str_repeat('a', 2001)], ['content']],
            'missing category' => [['appeal_category_id' => null], ['appeal_category_id']],
            'invalid category' => [['appeal_category_id' => 'invalid'], ['appeal_category_id']],
            'invalid anonymity' => [['is_anonymously' => 'invalid'], ['is_anonymously']],
            'invalid group' => [['group_id' => 'invalid'], ['group_id']],
        ];
    }

    public function test_create_appeal_survey(): void
    {
        $group = $this->group('Группа опроса', $this->curator());
        $payload = $this->surveyPayload([
            'group_id' => $group->id,
            'is_anonymously' => true,
            'user_id' => $this->student()->id,
        ]);

        $this->actingAs($this->curator())
            ->post(route('appeals.surveys.create'), $payload)
            ->assertRedirect(route('appeals.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success_message', 'Опрос создан');

        $survey = AppealSurvey::sole();
        $this->assertSame($this->curator()->id, $survey->user_id);
        $this->assertSame($payload['title'], $survey->title);
        $this->assertSame($payload['content'], $survey->content);
        $this->assertSame($this->category->id, $survey->appeal_category_id);
        $this->assertSame($group->id, $survey->group_id);
        $this->assertTrue($survey->is_anonymously);
        $this->assertSame($payload['expired_at'], $survey->expired_at->format('Y-m-d H:i:s'));
        $this->assertSame($payload['variations'], $survey->variations->pluck('content')->all());
        $this->assertDatabaseCount('appeal_survey_variations', 2);

        foreach ($payload['variations'] as $variation) {
            $this->assertDatabaseHas('appeal_survey_variations', [
                'appeal_survey_id' => $survey->id,
                'content' => $variation,
            ]);
        }
    }

    #[DataProvider('surveyCreationRoles')]
    public function test_only_authorized_roles_can_create_surveys(string $role, bool $allowed): void
    {
        $user = $role === 'curator' ? $this->curator() : User::factory()->create(['role' => $role]);
        $response = $this->actingAs($user)->post(route('appeals.surveys.create'), $this->surveyPayload());

        if ($allowed) {
            $response->assertRedirect(route('appeals.index'))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('appeal_surveys', ['user_id' => $user->id]);
            $this->assertDatabaseCount('appeal_survey_variations', 2);
        } else {
            $response->assertForbidden();
            $this->assertDatabaseCount('appeal_surveys', 0);
            $this->assertDatabaseCount('appeal_survey_variations', 0);
        }
    }

    public static function surveyCreationRoles(): array
    {
        return [
            'admin' => ['admin', true],
            'curator' => ['curator', true],
            'sergeant' => ['sergeant', true],
            'student' => ['user', false],
            'teacher' => ['teacher', false],
            'study office' => ['study_office', false],
            'dispatcher' => ['dispatcher', false],
            'commander' => ['commander', false],
        ];
    }

    #[DataProvider('surveyCreationRoles')]
    public function test_creation_form_shows_poll_controls_only_to_authorized_roles(string $role, bool $allowed): void
    {
        $user = $role === 'curator' ? $this->curator() : User::factory()->create(['role' => $role]);

        $response = $this->actingAs($user)
            ->get(route('appeals.create'))
            ->assertOk()
            ->assertViewIs('survey_and_suggestions.create')
            ->assertViewHas('categories', fn ($categories) => $categories->contains($this->category))
            ->assertSee('id="form-suggestion"', false);

        if ($allowed) {
            $response->assertSee('id="form-poll"', false);
        } else {
            $response->assertDontSee('id="form-poll"', false);
        }
    }

    public function test_survey_can_have_no_expiration_and_six_variations(): void
    {
        $variations = ['Первый', 'Второй', 'Третий', 'Четвёртый', 'Пятый', 'Шестой'];

        $this->actingAs($this->curator())
            ->post(route('appeals.surveys.create'), $this->surveyPayload([
                'expired_at' => null,
                'variations' => $variations,
            ]))
            ->assertRedirect(route('appeals.index'))
            ->assertSessionHasNoErrors();

        $survey = AppealSurvey::sole();
        $this->assertNull($survey->expired_at);
        $this->assertFalse($survey->isExpired());
        $this->assertSame($variations, $survey->variations->pluck('content')->all());
    }

    public function test_survey_defaults_to_non_anonymous_and_no_group(): void
    {
        $payload = $this->surveyPayload();
        unset($payload['is_anonymously'], $payload['group_id']);

        $this->actingAs($this->curator())
            ->post(route('appeals.surveys.create'), $payload)
            ->assertRedirect(route('appeals.index'))
            ->assertSessionHasNoErrors();

        $survey = AppealSurvey::sole();
        $this->assertFalse($survey->is_anonymously);
        $this->assertNull($survey->group_id);
    }

    #[DataProvider('invalidSurveyPayloads')]
    public function test_survey_creation_rejects_invalid_data_without_saving_variations(array $overrides, array $errors): void
    {
        $this->actingAs($this->curator())
            ->from(route('appeals.create'))
            ->post(route('appeals.surveys.create'), $this->surveyPayload($overrides))
            ->assertRedirect(route('appeals.create'))
            ->assertSessionHasErrors($errors);

        $this->assertDatabaseCount('appeal_surveys', 0);
        $this->assertDatabaseCount('appeal_survey_variations', 0);
    }

    public static function invalidSurveyPayloads(): array
    {
        return [
            'missing title' => [['title' => null], ['title']],
            'short title' => [['title' => 'a'], ['title']],
            'long title' => [['title' => str_repeat('a', 101)], ['title']],
            'missing content' => [['content' => null], ['content']],
            'short content' => [['content' => 'a'], ['content']],
            'invalid category' => [['appeal_category_id' => 'invalid'], ['appeal_category_id']],
            'invalid anonymity' => [['is_anonymously' => 'invalid'], ['is_anonymously']],
            'invalid group' => [['group_id' => 'invalid'], ['group_id']],
            'invalid date' => [['expired_at' => 'not-a-date'], ['expired_at']],
            'past date' => [['expired_at' => '2000-01-01 00:00:00'], ['expired_at']],
            'missing variations' => [['variations' => null], ['variations']],
            'not an array' => [['variations' => 'one'], ['variations']],
            'too few variations' => [['variations' => ['Один']], ['variations']],
            'too many variations' => [['variations' => ['A', 'B', 'C', 'D', 'E', 'F', 'G']], ['variations']],
            'duplicate variations' => [['variations' => ['Один', 'Один']], ['variations.0', 'variations.1']],
            'empty variation' => [['variations' => ['Один', '']], ['variations.1']],
            'long variation' => [['variations' => ['Один', str_repeat('a', 256)]], ['variations.1']],
        ];
    }

    public function test_check_filter_in_suggestions(): void
    {
        $matching = $this->suggestion(['title' => 'Подходящее предложение', 'status' => 'apply']);
        $this->suggestion(['title' => 'Другая категория', 'appeal_category_id' => $this->otherCategory->id, 'status' => 'apply']);
        $this->suggestion(['title' => 'Другой статус', 'status' => 'reject']);
        $this->survey(['title' => 'Опрос не является предложением']);

        $this->actingAs($this->student())
            ->get(route('appeals.index', ['type' => 'suggestion', 'category' => $this->category->id, 'status' => 'apply']))
            ->assertOk()
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->total() === 1 && $suggestions->getCollection()->modelKeys() === [$matching->id])
            ->assertViewHas('surveys', fn ($surveys) => $surveys === null)
            ->assertSee('Подходящее предложение')
            ->assertDontSee('Другая категория')
            ->assertDontSee('Другой статус')
            ->assertDontSee('Опрос не является предложением');
    }

    public function test_suggestions_can_be_filtered_by_each_status(): void
    {
        $suggestions = [];

        foreach (['open', 'in_progress', 'apply', 'reject'] as $status) {
            $suggestions[$status] = $this->suggestion(['status' => $status]);
        }

        foreach ($suggestions as $status => $suggestion) {
            $this->actingAs($this->student())
                ->get(route('appeals.index', ['status' => $status]))
                ->assertOk()
                ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->total() === 1 && $suggestions->getCollection()->modelKeys() === [$suggestion->id]);
        }
    }

    public function test_suggestions_can_be_filtered_by_category_alone(): void
    {
        $matching = $this->suggestion(['appeal_category_id' => $this->otherCategory->id]);
        $this->suggestion();

        $this->actingAs($this->student())
            ->get(route('appeals.index', ['category' => $this->otherCategory->id]))
            ->assertOk()
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->total() === 1 && $suggestions->getCollection()->modelKeys() === [$matching->id]);
    }

    public function test_suggestions_are_sorted_by_newest_and_paginated(): void
    {
        $suggestions = [];

        foreach (range(0, 11) as $index) {
            $suggestions[] = $this->suggestion([
                'title' => 'Предложение номер '.$index,
                'created_at' => now()->subMinutes($index + 1),
            ]);
        }

        $ids = array_map(fn (AppealSuggestion $suggestion) => $suggestion->id, $suggestions);

        $this->actingAs($this->student())
            ->get(route('appeals.index'))
            ->assertOk()
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->total() === 12 && $suggestions->perPage() === 10 && $suggestions->getCollection()->modelKeys() === array_slice($ids, 0, 10))
            ->assertSeeInOrder(['Предложение номер 0', 'Предложение номер 1'])
            ->assertDontSee('Предложение номер 10');

        $this->get(route('appeals.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->currentPage() === 2 && $suggestions->getCollection()->modelKeys() === array_slice($ids, 10));
    }

    public function test_check_filter_in_surveys(): void
    {
        $boundary = now()->addDays(5)->startOfMinute();
        $matching = $this->survey(['title' => 'Подходящий опрос', 'expired_at' => $boundary]);
        $this->survey(['title' => 'Другая категория', 'appeal_category_id' => $this->otherCategory->id, 'expired_at' => $boundary->copy()->addDay()]);
        $this->survey(['title' => 'Раньше срока', 'expired_at' => $boundary->copy()->subMinute()]);
        $this->suggestion(['title' => 'Предложение не является опросом']);

        $this->actingAs($this->student())
            ->get(route('appeals.index', [
                'type' => 'poll',
                'category' => $this->category->id,
                'expired_at' => $boundary->format('Y-m-d\TH:i'),
            ]))
            ->assertOk()
            ->assertViewHas('activeType', 'poll')
            ->assertViewHas('isPoll', true)
            ->assertViewHas('surveys', fn ($surveys) => $surveys->total() === 1 && $surveys->getCollection()->modelKeys() === [$matching->id])
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions === null)
            ->assertSee('Подходящий опрос')
            ->assertDontSee('Другая категория')
            ->assertDontSee('Раньше срока')
            ->assertDontSee('Предложение не является опросом');
    }

    public function test_surveys_can_be_filtered_by_category_alone(): void
    {
        $matching = $this->survey(['appeal_category_id' => $this->otherCategory->id]);
        $this->survey();

        $this->actingAs($this->student())
            ->get(route('appeals.index', ['type' => 'poll', 'category' => $this->otherCategory->id]))
            ->assertOk()
            ->assertViewHas('surveys', fn ($surveys) => $surveys->total() === 1 && $surveys->getCollection()->modelKeys() === [$matching->id]);
    }

    public function test_survey_expiration_filter_includes_the_boundary_and_excludes_null_and_earlier_dates(): void
    {
        $boundary = now()->addDays(5)->startOfMinute();
        $equal = $this->survey(['expired_at' => $boundary, 'created_at' => now()->subMinutes(2)]);
        $later = $this->survey(['expired_at' => $boundary->copy()->addMinute(), 'created_at' => now()->subMinute()]);
        $this->survey(['expired_at' => $boundary->copy()->subMinute()]);
        $this->survey(['expired_at' => null]);

        $this->actingAs($this->student())
            ->get(route('appeals.index', ['type' => 'poll', 'expired_at' => $boundary->format('Y-m-d\TH:i')]))
            ->assertOk()
            ->assertViewHas('surveys', fn ($surveys) => $surveys->total() === 2 && $surveys->getCollection()->modelKeys() === [$later->id, $equal->id]);
    }

    public function test_surveys_are_sorted_by_newest_and_paginated(): void
    {
        $surveys = [];

        foreach (range(0, 11) as $index) {
            $surveys[] = $this->survey([
                'title' => 'Опрос номер '.$index,
                'created_at' => now()->subMinutes($index + 1),
            ]);
        }

        $ids = array_map(fn (AppealSurvey $survey) => $survey->id, $surveys);

        $this->actingAs($this->student())
            ->get(route('appeals.index', ['type' => 'poll']))
            ->assertOk()
            ->assertViewHas('surveys', fn ($surveys) => $surveys->total() === 12 && $surveys->perPage() === 10 && $surveys->getCollection()->modelKeys() === array_slice($ids, 0, 10))
            ->assertSeeInOrder(['Опрос номер 0', 'Опрос номер 1'])
            ->assertDontSee('Опрос номер 10');

        $this->get(route('appeals.index', ['type' => 'poll', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('surveys', fn ($surveys) => $surveys->currentPage() === 2 && $surveys->getCollection()->modelKeys() === array_slice($ids, 10));
    }

    public function test_empty_filters_show_the_appropriate_empty_state(): void
    {
        $this->suggestion();
        $this->survey();
        $emptyCategory = AppealCategory::where('name', 'Кабинет')->firstOrFail();

        $this->actingAs($this->student())
            ->get(route('appeals.index', ['category' => $emptyCategory->id]))
            ->assertOk()
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->total() === 0)
            ->assertSee('Предложений по выбранным фильтрам не найдено.');

        $this->get(route('appeals.index', ['type' => 'poll', 'category' => $emptyCategory->id]))
            ->assertOk()
            ->assertViewHas('surveys', fn ($surveys) => $surveys->total() === 0)
            ->assertSee('Опросов по выбранным фильтрам не найдено.');
    }

    public function test_admin_sees_all_suggestions_including_anonymous_and_other_groups(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$public, $ownAnonymous, $otherAnonymous, $ungrouped] = $this->visibilitySuggestions();

        $this->actingAs($admin)
            ->get(route('appeals.index'))
            ->assertOk()
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->total() === 4 && $suggestions->getCollection()->modelKeys() === [$ungrouped->id, $otherAnonymous->id, $ownAnonymous->id, $public->id])
            ->assertViewHas('total_appeals', 4);
    }

    public function test_curator_sees_public_suggestions_and_anonymous_suggestions_from_their_group_only(): void
    {
        [$public, $ownAnonymous, $otherAnonymous, $ungrouped] = $this->visibilitySuggestions();

        $this->actingAs($this->curator())
            ->get(route('appeals.index'))
            ->assertOk()
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->total() === 2 && $suggestions->getCollection()->modelKeys() === [$ownAnonymous->id, $public->id])
            ->assertViewHas('total_appeals', 2)
            ->assertDontSee($otherAnonymous->title)
            ->assertDontSee($ungrouped->title);
    }

    public function test_non_moderators_see_only_non_anonymous_suggestions_even_if_they_authored_them(): void
    {
        [$public, $ownAnonymous, $otherAnonymous, $ungrouped] = $this->visibilitySuggestions();
        $sergeant = User::factory()->create(['role' => 'sergeant']);
        $teacher = User::factory()->create(['role' => 'teacher']);

        foreach ([$this->student(), $sergeant, $teacher] as $user) {
            $this->actingAs($user)
                ->get(route('appeals.index'))
                ->assertOk()
                ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->total() === 1 && $suggestions->getCollection()->modelKeys() === [$public->id])
                ->assertViewHas('total_appeals', 1)
                ->assertDontSee($ownAnonymous->title)
                ->assertDontSee($otherAnonymous->title)
                ->assertDontSee($ungrouped->title);
        }
    }

    public function test_statistics_count_only_visible_reviewed_suggestions_and_all_surveys(): void
    {
        $group = $this->group('Группа статистики', $this->curator());
        $this->suggestion(['status' => 'apply']);
        $this->suggestion(['status' => 'reject', 'is_anonymously' => true, 'group_id' => $group->id]);
        $this->suggestion(['status' => 'apply', 'is_anonymously' => true]);
        $this->suggestion(['status' => 'open']);
        $this->suggestion(['status' => 'in_progress']);
        $this->survey();

        $this->actingAs($this->curator())
            ->get(route('appeals.index'))
            ->assertOk()
            ->assertViewHas('total_appeals', 5)
            ->assertViewHas('total_reviewed_suggestions', 2);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('appeals.index'))
            ->assertOk()
            ->assertViewHas('total_appeals', 6)
            ->assertViewHas('total_reviewed_suggestions', 3);

        $this->actingAs($this->student())
            ->get(route('appeals.index'))
            ->assertOk()
            ->assertViewHas('total_appeals', 4)
            ->assertViewHas('total_reviewed_suggestions', 1);
    }

    public function test_suggestion_show_loads_comments_and_hides_anonymous_author(): void
    {
        $suggestion = $this->suggestion(['title' => 'Анонимное предложение', 'is_anonymously' => true, 'status' => 'in_progress']);
        $comment = AppealComment::factory()->for($suggestion, 'suggestion')->for($this->curator(), 'user')->create(['content' => 'Текст ответа куратора']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('appeals.suggestions.show', $suggestion->id))
            ->assertOk()
            ->assertViewIs('survey_and_suggestions.show')
            ->assertViewHas('appeal', $suggestion)
            ->assertViewHas('isPoll', false)
            ->assertViewHas('statusLabel', 'На рассмотрении')
            ->assertViewHas('comments', fn ($comments) => $comments->modelKeys() === [$comment->id])
            ->assertViewHas('canModerate', true)
            ->assertSee('Анонимное предложение')
            ->assertSee('Аноним')
            ->assertDontSee($this->student()->name)
            ->assertSee('Текст ответа куратора');
    }

    public function test_survey_show_loads_variations_and_hides_anonymous_author(): void
    {
        $survey = $this->survey(['title' => 'Анонимный опрос', 'is_anonymously' => true]);
        $variation = $this->variation($survey, 'Вариант для просмотра');

        $this->actingAs($this->student())
            ->get(route('appeals.surveys.show', $survey->id))
            ->assertOk()
            ->assertViewIs('survey_and_suggestions.show')
            ->assertViewHas('appeal', $survey)
            ->assertViewHas('isPoll', true)
            ->assertViewHas('showResults', false)
            ->assertViewHas('totalVotes', 0)
            ->assertViewHas('userVotedId', fn ($id) => $id === null)
            ->assertViewHas('variations', fn ($variations) => $variations->first()['id'] === $variation->id)
            ->assertViewHas('canModerate', false)
            ->assertSee('Анонимный опрос')
            ->assertSee('Аноним')
            ->assertDontSee($this->curator()->name)
            ->assertSee('Вариант для просмотра');
    }

    public function test_missing_suggestion_and_survey_return_not_found(): void
    {
        $this->actingAs($this->student())
            ->get(route('appeals.suggestions.show', 999999))
            ->assertNotFound();

        $this->get(route('appeals.surveys.show', 999999))->assertNotFound();
    }

    #[DataProvider('commentRoles')]
    public function test_only_authorized_roles_can_comment_and_change_suggestion_status(string $role, bool $allowed): void
    {
        $user = $role === 'curator' ? $this->curator() : User::factory()->create(['role' => $role]);
        $suggestion = $this->suggestion();
        $payload = [
            'suggestion_id' => $suggestion->id,
            'user_id' => $user->id,
            'content' => 'Комментарий от руководителя',
            'status' => 'apply',
        ];

        $response = $this->actingAs($user)->post(route('appeals.suggestions.create-comment', $suggestion->id), $payload);

        if ($allowed) {
            $response->assertRedirect(route('appeals.suggestions.show', $suggestion->id))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('appeal_comments', [
                'appeal_suggestion_id' => $suggestion->id,
                'user_id' => $user->id,
                'content' => $payload['content'],
            ]);
            $this->assertSame('apply', $suggestion->fresh()->status);
        } else {
            $response->assertForbidden();
            $this->assertDatabaseCount('appeal_comments', 0);
            $this->assertSame('open', $suggestion->fresh()->status);
        }
    }

    public static function commentRoles(): array
    {
        return [
            'admin' => ['admin', true],
            'curator' => ['curator', true],
            'sergeant' => ['sergeant', true],
            'student' => ['user', false],
            'teacher' => ['teacher', false],
        ];
    }

    public function test_comment_without_a_status_does_not_change_the_suggestion(): void
    {
        $suggestion = $this->suggestion(['status' => 'in_progress']);

        $this->actingAs($this->curator())
            ->post(route('appeals.suggestions.create-comment', $suggestion->id), [
                'suggestion_id' => $suggestion->id,
                'user_id' => $this->curator()->id,
                'content' => 'Пояснение без смены статуса',
            ])
            ->assertRedirect(route('appeals.suggestions.show', $suggestion->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('appeal_comments', 1);
        $this->assertSame('in_progress', $suggestion->fresh()->status);
    }

    public function test_invalid_comment_does_not_change_suggestion_status(): void
    {
        $suggestion = $this->suggestion();

        $this->actingAs($this->curator())
            ->from(route('appeals.suggestions.show', $suggestion->id))
            ->post(route('appeals.suggestions.create-comment', $suggestion->id), [
                'suggestion_id' => $suggestion->id,
                'user_id' => $this->curator()->id,
                'content' => 'short',
                'status' => 'invalid',
            ])
            ->assertRedirect(route('appeals.suggestions.show', $suggestion->id))
            ->assertSessionHasErrors(['content', 'status']);

        $this->assertDatabaseCount('appeal_comments', 0);
        $this->assertSame('open', $suggestion->fresh()->status);
    }

    #[DataProvider('deletionRoles')]
    public function test_only_admin_and_curator_can_delete_appeals(string $role, bool $allowed): void
    {
        $user = $role === 'curator' ? $this->curator() : User::factory()->create(['role' => $role]);
        $suggestion = $this->suggestion();
        $survey = $this->survey();
        $variation = $this->variation($survey);
        $answer = AppealSurveyAnswer::factory()->for($variation, 'variation')->for($this->student(), 'user')->create();
        $comment = AppealComment::factory()->for($suggestion, 'suggestion')->for($this->curator(), 'user')->create();

        $suggestionResponse = $this->actingAs($user)->get(route('appelas.suggestions.delete', $suggestion->id));

        if ($allowed) {
            $suggestionResponse->assertRedirect(route('appeals.index'))->assertSessionHas('success_message', 'Предложение удаленo');
        } else {
            $suggestionResponse->assertForbidden();
        }

        $surveyResponse = $this->get(route('appelas.surveys.delete', $survey->id));

        if ($allowed) {
            $surveyResponse->assertRedirect(route('appeals.index'))->assertSessionHas('success_message', 'Опрос удален');
            $this->assertDatabaseMissing('appeal_suggestions', ['id' => $suggestion->id]);
            $this->assertDatabaseMissing('appeal_comments', ['id' => $comment->id]);
            $this->assertDatabaseMissing('appeal_surveys', ['id' => $survey->id]);
            $this->assertDatabaseMissing('appeal_survey_variations', ['id' => $variation->id]);
            $this->assertDatabaseMissing('appeal_survey_answers', ['id' => $answer->id]);
        } else {
            $surveyResponse->assertForbidden();
            $this->assertDatabaseHas('appeal_suggestions', ['id' => $suggestion->id]);
            $this->assertDatabaseHas('appeal_comments', ['id' => $comment->id]);
            $this->assertDatabaseHas('appeal_surveys', ['id' => $survey->id]);
            $this->assertDatabaseHas('appeal_survey_variations', ['id' => $variation->id]);
            $this->assertDatabaseHas('appeal_survey_answers', ['id' => $answer->id]);
        }
    }

    public static function deletionRoles(): array
    {
        return [
            'admin' => ['admin', true],
            'curator' => ['curator', true],
            'sergeant' => ['sergeant', false],
            'student' => ['user', false],
            'teacher' => ['teacher', false],
        ];
    }

    public function test_authenticated_user_can_vote_and_see_results(): void
    {
        $survey = $this->survey();
        $first = $this->variation($survey, 'Первый вариант');
        $second = $this->variation($survey, 'Второй вариант');
        $showUrl = route('appeals.surveys.show', $survey->id);

        $this->actingAs($this->student())
            ->get($showUrl)
            ->assertOk()
            ->assertViewHas('showResults', false)
            ->assertSee('Выберите вариант ответа');

        $this->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => (string) $first->id])
            ->assertRedirect($showUrl)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Ваш голос учтён.');

        $this->assertDatabaseHas('appeal_survey_answers', [
            'answer_survey_variant_id' => $first->id,
            'user_id' => $this->student()->id,
        ]);
        $this->assertDatabaseCount('appeal_survey_answers', 1);
        $this->assertTrue($survey->userHasVoted($this->student()->id));
        $this->assertSame($first->id, $survey->userVoteId($this->student()->id));

        $this->get($showUrl)
            ->assertOk()
            ->assertViewHas('showResults', true)
            ->assertViewHas('totalVotes', 1)
            ->assertViewHas('userVotedId', $first->id)
            ->assertViewHas('variations', fn ($variations) => $variations->firstWhere('id', $first->id)['is_my_choice'] === true
                && $variations->firstWhere('id', $second->id)['is_my_choice'] === false)
            ->assertSee('Результаты голосования');
    }

    #[DataProvider('votingRoles')]
    public function test_all_authenticated_roles_can_vote(string $role): void
    {
        $user = match ($role) {
            'user' => $this->student(),
            'curator' => $this->curator(),
            default => User::factory()->create(['role' => $role]),
        };
        $survey = $this->survey();
        $variation = $this->variation($survey);

        $this->actingAs($user)
            ->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $variation->id])
            ->assertRedirect(route('appeals.surveys.show', $survey->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appeal_survey_answers', ['user_id' => $user->id, 'answer_survey_variant_id' => $variation->id]);
    }

    public static function votingRoles(): array
    {
        return self::suggestionRoles();
    }

    #[DataProvider('repeatedChoices')]
    public function test_user_cannot_vote_twice_in_the_same_survey(bool $sameVariation): void
    {
        $survey = $this->survey();
        $first = $this->variation($survey, 'Первый вариант');
        $second = $this->variation($survey, 'Второй вариант');
        $showUrl = route('appeals.surveys.show', $survey->id);

        $this->actingAs($this->student())
            ->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $first->id])
            ->assertRedirect($showUrl)
            ->assertSessionHasNoErrors();

        $this->from($showUrl)
            ->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $sameVariation ? $first->id : $second->id])
            ->assertRedirect($showUrl)
            ->assertSessionHas('error', 'Вы уже голосовали в этом опросе.');

        $this->assertDatabaseCount('appeal_survey_answers', 1);
        $this->assertDatabaseHas('appeal_survey_answers', ['user_id' => $this->student()->id, 'answer_survey_variant_id' => $first->id]);
        $this->assertDatabaseMissing('appeal_survey_answers', ['user_id' => $this->student()->id, 'answer_survey_variant_id' => $second->id]);
        $this->assertSame($first->id, $survey->userVoteId($this->student()->id));
    }

    public static function repeatedChoices(): array
    {
        return [
            'same variation' => [true],
            'different variation' => [false],
        ];
    }

    public function test_different_users_can_vote_in_one_survey_and_one_user_can_vote_in_different_surveys(): void
    {
        $firstSurvey = $this->survey();
        $firstVariation = $this->variation($firstSurvey);
        $secondSurvey = $this->survey();
        $secondVariation = $this->variation($secondSurvey);

        $this->actingAs($this->student())
            ->post(route('appeals.surveys.vote', $firstSurvey->id), ['answer_variant_id' => $firstVariation->id])
            ->assertRedirect(route('appeals.surveys.show', $firstSurvey->id))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->curator())
            ->post(route('appeals.surveys.vote', $firstSurvey->id), ['answer_variant_id' => $firstVariation->id])
            ->assertRedirect(route('appeals.surveys.show', $firstSurvey->id))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->student())
            ->post(route('appeals.surveys.vote', $secondSurvey->id), ['answer_variant_id' => $secondVariation->id])
            ->assertRedirect(route('appeals.surveys.show', $secondSurvey->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('appeal_survey_answers', 3);
        $this->assertSame(2, $firstSurvey->answers()->count());
        $this->assertSame(1, $secondSurvey->answers()->count());
    }

    public function test_vote_is_rejected_for_an_expired_survey_and_results_are_visible(): void
    {
        $survey = $this->survey(['expired_at' => now()->subMinute()]);
        $variation = $this->variation($survey);
        $showUrl = route('appeals.surveys.show', $survey->id);

        $this->actingAs($this->student())
            ->get($showUrl)
            ->assertOk()
            ->assertViewHas('showResults', true)
            ->assertSee('Опрос завершён');

        $this->from($showUrl)
            ->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $variation->id])
            ->assertRedirect($showUrl)
            ->assertSessionHas('error', 'Опрос уже завершён, голосование невозможно.');

        $this->assertDatabaseCount('appeal_survey_answers', 0);
    }

    public function test_voting_is_allowed_in_a_survey_without_an_expiration(): void
    {
        $survey = $this->survey(['expired_at' => null]);
        $variation = $this->variation($survey);

        $this->actingAs($this->student())
            ->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $variation->id])
            ->assertRedirect(route('appeals.surveys.show', $survey->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appeal_survey_answers', ['answer_survey_variant_id' => $variation->id, 'user_id' => $this->student()->id]);
    }

    #[DataProvider('invalidVotePayloads')]
    public function test_vote_requires_an_existing_integer_variant(array $payload): void
    {
        $survey = $this->survey();
        $this->variation($survey);
        $showUrl = route('appeals.surveys.show', $survey->id);

        $this->actingAs($this->student())
            ->from($showUrl)
            ->post(route('appeals.surveys.vote', $survey->id), $payload)
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('answer_variant_id');

        $this->assertDatabaseCount('appeal_survey_answers', 0);
    }

    public static function invalidVotePayloads(): array
    {
        return [
            'missing' => [[]],
            'empty' => [['answer_variant_id' => null]],
            'nonexistent' => [['answer_variant_id' => 999999]],
            'nonexistent numeric string' => [['answer_variant_id' => '999999']],
        ];
    }

    public function test_vote_cannot_use_a_variation_from_another_survey(): void
    {
        $survey = $this->survey();
        $otherSurvey = $this->survey();
        $this->variation($survey);
        $foreignVariation = $this->variation($otherSurvey);
        $showUrl = route('appeals.surveys.show', $survey->id);

        $this->actingAs($this->student())
            ->from($showUrl)
            ->post(route('appeals.surveys.vote', $survey->id), ['answer_variant_id' => $foreignVariation->id])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors(['answer_variant_id' => 'Выбранный вариант ответа не относится к этому опросу.']);

        $this->assertDatabaseCount('appeal_survey_answers', 0);
    }

    public function test_vote_for_a_missing_survey_returns_not_found(): void
    {
        $this->actingAs($this->student())
            ->post(route('appeals.surveys.vote', 999999), ['answer_variant_id' => 999999])
            ->assertNotFound();

        $this->assertDatabaseCount('appeal_survey_answers', 0);
    }

    public function test_results_show_vote_counts_and_percentages_for_each_variation(): void
    {
        $survey = $this->survey();
        $first = $this->variation($survey, 'Первый вариант');
        $second = $this->variation($survey, 'Второй вариант');
        $third = $this->variation($survey, 'Третий вариант');
        $otherUser = User::factory()->create(['role' => 'teacher']);
        AppealSurveyAnswer::factory()->for($first, 'variation')->for($this->curator(), 'user')->create();
        AppealSurveyAnswer::factory()->for($first, 'variation')->for($otherUser, 'user')->create();
        AppealSurveyAnswer::factory()->for($second, 'variation')->for($this->student(), 'user')->create();

        $this->actingAs($this->student())
            ->get(route('appeals.surveys.show', $survey->id))
            ->assertOk()
            ->assertViewHas('showResults', true)
            ->assertViewHas('totalVotes', 3)
            ->assertViewHas('variations', fn ($variations) => $variations->firstWhere('id', $first->id)['votes_count'] === 2
                && $variations->firstWhere('id', $first->id)['percent'] === 67.0
                && $variations->firstWhere('id', $second->id)['votes_count'] === 1
                && $variations->firstWhere('id', $second->id)['percent'] === 33.0
                && $variations->firstWhere('id', $second->id)['is_my_choice'] === true
                && $variations->firstWhere('id', $third->id)['votes_count'] === 0
                && $variations->firstWhere('id', $third->id)['percent'] === 0.0);
    }

    public function test_survey_can_be_exported_as_pdf(): void
    {
        config([
            'dompdf.options.font_dir' => storage_path('framework/testing'),
            'dompdf.options.font_cache' => storage_path('framework/testing'),
        ]);

        $survey = $this->survey(['title' => 'Опрос для экспорта']);
        $this->variation($survey);

        $response = $this->actingAs($this->student())
            ->get(route('appeals.surveys.pdf', $survey->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringContainsString('inline; filename=survey_and_suggestions.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    private function student(): User
    {
        return $this->student ??= User::factory()->create(['role' => 'user', 'name' => 'Тестовый курсант']);
    }

    private function curator(): User
    {
        return $this->curator ??= User::factory()->create(['role' => 'curator', 'name' => 'Тестовый куратор']);
    }

    private function suggestionPayload(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Предложение по улучшению',
            'content' => 'Описание предложения по улучшению столовой.',
            'appeal_category_id' => $this->category->id,
            'group_id' => null,
            'is_anonymously' => false,
        ], $overrides);
    }

    private function surveyPayload(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Опрос по улучшению',
            'content' => 'Выберите вариант улучшения столовой.',
            'appeal_category_id' => $this->category->id,
            'group_id' => null,
            'is_anonymously' => false,
            'expired_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'variations' => ['Первый вариант', 'Второй вариант'],
        ], $overrides);
    }

    private function suggestion(array $attributes = []): AppealSuggestion
    {
        return AppealSuggestion::factory()->create(array_replace([
            'user_id' => $this->student()->id,
            'appeal_category_id' => $this->category->id,
            'group_id' => null,
            'is_anonymously' => false,
            'status' => 'open',
        ], $attributes));
    }

    private function survey(array $attributes = []): AppealSurvey
    {
        return AppealSurvey::factory()->create(array_replace([
            'user_id' => $this->curator()->id,
            'appeal_category_id' => $this->category->id,
            'group_id' => null,
            'is_anonymously' => false,
            'expired_at' => now()->addDays(3),
        ], $attributes));
    }

    private function variation(AppealSurvey $survey, string $content = 'Вариант ответа'): AppealSurveyVariation
    {
        return AppealSurveyVariation::factory()->for($survey, 'survey')->create(['content' => $content]);
    }

    private function group(string $name, ?User $curator = null): Group
    {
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

        return Group::factory()->create([
            'company_id' => $companyId,
            'name' => $name,
            'curator_id' => $curator?->id,
        ]);
    }

    private function visibilitySuggestions(): array
    {
        $ownGroup = $this->group('Своя группа', $this->curator());
        $otherCurator = User::factory()->create(['role' => 'curator']);
        $otherGroup = $this->group('Чужая группа', $otherCurator);

        return [
            $this->suggestion(['title' => 'Публичное предложение', 'created_at' => now()->subMinutes(4)]),
            $this->suggestion(['title' => 'Анонимное своей группы', 'is_anonymously' => true, 'group_id' => $ownGroup->id, 'created_at' => now()->subMinutes(3)]),
            $this->suggestion(['title' => 'Анонимное чужой группы', 'is_anonymously' => true, 'group_id' => $otherGroup->id, 'created_at' => now()->subMinutes(2)]),
            $this->suggestion(['title' => 'Анонимное без группы', 'is_anonymously' => true, 'created_at' => now()->subMinute()]),
        ];
    }
}
