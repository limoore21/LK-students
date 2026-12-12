<?php


namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Опросы и предложения по улучшению,
        // базовые категории
        $this->call([
            \Database\Seeders\StatusSeeder::class,
            \Database\Seeders\Appeals\AppealCategorySeeder::class,
            \Database\Seeders\Documents\DocumentTypeSeeder::class,
            \Database\Seeders\Achievements\AchievementCategorySeeder::class,
            \Database\Seeders\Achievements\AchievementLevelSeeder::class,
            \Database\Seeders\Schedule\BellScheduleTemplateSeeder::class,
        ]);

        \App\Models\User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        // Справочники и демо-расписание на две недели.
        // Временно отключено для чистой установки — включите при необходимости:
        // $this->call(ScheduleDemoSeeder::class);
    }
}
