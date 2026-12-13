<?php

namespace Tests\Feature;

use App\Models\AchievementCategory;
use App\Models\AchievementLevel;
use Database\Seeders\AchievementCategorySeeder;
use Database\Seeders\AchievementLevelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AchievementSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_fills_achievement_dictionaries(): void
    {
        $this->seed();

        $this->assertGreaterThan(0, AchievementCategory::count());
        $this->assertGreaterThan(0, AchievementLevel::count());
        $this->assertDatabaseHas('achievement_categories', ['code' => 'academic']);
    }

    public function test_achievement_seeders_can_be_run_twice_without_duplicates(): void
    {
        $this->seed();
        $categories = AchievementCategory::count();
        $levels = AchievementLevel::count();

        $this->seed([
            AchievementCategorySeeder::class,
            AchievementLevelSeeder::class,
        ]);

        $this->assertSame($categories, AchievementCategory::count());
        $this->assertSame($levels, AchievementLevel::count());
    }
}