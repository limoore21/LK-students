<?php

namespace Tests\Browser;

use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\SurveyAndSuggestions\AppealSurveyVariation;
use App\Models\User;
use Database\Factories\SurveyAndSuggestions\AppealSurveyVariationFactory;
use Database\Seeders\SurveyAndSuggestions\AppealCategorySeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleAppealsTest extends DuskTestCase
{
    use DatabaseTruncation;
    /**
     * A basic browser test example.
     */
    public function test_user_can_navigate() {
        //
    }


    public function test_visit_page_as_curator(): void
    {
        $user = User::factory()->create(['role' => 'curator'])->fresh();
        $title = fake()->text(50);

        $this->seed(AppealCategorySeeder::class);

        $this->browse(function (Browser $browser) use ($user, $title) {
            $browser->loginAs($user)
                ->visit('/')
                ->click('@open-appeals-index-btn')
                ->assertRouteIs('appeals.index')
                ->click('@create-appeal-btn')
                ->assertRouteIs('appeals.create')
                ->waitFor('@create-survey-btn')
                ->click('@create-survey-btn')
                ->type('@create-appeal-title', $title)
                ->select('@create-appeal-category', "3")
                ->type('@create-appeal-content', fake()->text(300))
                ->type('@create-appeal-type-variation-0', fake()->text(30))
                ->type('@create-appeal-type-variation-1', fake()->text(30))
                ->screenshot('create-appeal-done-form')
                ->press('@create-appeal-submit')
                ->waitForRoute('appeals.index')
                ->click('@appeals-survey-list-btn')
                ->screenshot('create-appeal-view');
        });

        $this->assertDatabaseHas('appeal_surveys', [
            'user_id' => $user->id,
            'title' => $title,
        ]);
    }

    public function test_user_can_vote_in_survey(): void {
        $curator = User::factory()->create(['role' => 'curator']);

        $this->seed(AppealCategorySeeder::class);

        $survey = AppealSurvey::factory()->create([
            'user_id' => $curator->id, 
            'is_anonymously' => false,
        ]);
        $variation = AppealSurveyVariation::factory()
            ->count(2)
            ->create(['appeal_survey_id' => $survey->id])
            ->first();
        $user = User::factory()->create(['role'=> 'user']);

        $this->browse(function (Browser $browser) use ($user, $survey, $variation) {
            $browser->loginAs($user)
                ->visit('/')
                ->click('@open-appeals-index-btn')
                ->assertRouteIs('appeals.index')
                ->press('@appeals-survey-list-btn')
                ->assertQueryStringHas('type', 'poll')
                ->press('@survey-card-1')
                ->press("@select-survey-answer-{$variation->id}")
                ->press('@survey-vote-submit')
                ->waitForRoute('appeals.surveys.show', $survey->id)
                // ->press('@survey-card-1')
                ->screenshot('appeal-view-after-vote');
        });

        $this->assertDatabaseHas('appeal_survey_answers',
           [
            'user_id' => $user->id,
            'answer_survey_variant_id' => $variation->id,
           ]
        );
    }
}
