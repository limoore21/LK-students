<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SurveyAndSuggestionsTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic feature test example.
     */
    public function test_response(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('suggestions.index'));

        $response->assertStatus(200);
    }

    //public function test_add_appeal_poll(): void {
    //    $user = User::factory()->create();

    //    $response = $this
        
    //}

    // public function test_add_appeal_post(): void {

    // }
}
