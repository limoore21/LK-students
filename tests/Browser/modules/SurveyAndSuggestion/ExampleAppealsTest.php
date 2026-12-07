<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleAppealsTest extends DuskTestCase
{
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
                ->select('@create-appeal-category')
                ->type('@create-appeal-content', fake()->text(300))
                ->type('@create-appeal-type-variation-0', fake()->text(30))
                ->type('@create-appeal-type-variation-1', fake()->text(30))
                ->screenshot('create-appeal-done-form')
                ->press('@create-appeal-submit')
                ->waitForRoute('appeals.index')
                ->click('@appeals-survey-list-btn')
                ->screenshot('create-appeal-view');
        });
    }
}
