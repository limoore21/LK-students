<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Achievements\AchievementCategorySeeder;
use Database\Seeders\Achievements\AchievementLevelSeeder;
use Database\Seeders\SurveyAndSuggestions\AppealCategorySeeder;

use Database\Seeders\Reports\ReportDocumentTypeSeeder;

use Database\Seeders\Structure\TestEnvironmentSeeder;

use Database\Seeders\NewGroupSeeder;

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
         $this->call(AppealCategorySeeder::class);

        // Достижения курсанта: справочники категорий и уровней
        // (без них списки в форме подачи заявки пустые)
        $this->call([
            AchievementCategorySeeder::class,
            AchievementLevelSeeder::class,
        ]);

        $this->call(TestEnvironmentSeeder::class);
        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        // Справочники и демо-расписание на две недели.
        // Временно отключено для чистой установки — включите при необходимости:
        // $this->call(ScheduleDemoSeeder::class);

         $this->call(ReportDocumentTypeSeeder::class);

        // Новая группа: 22 курсанта + 7 преподавателей
        $this->call(NewGroupSeeder::class);
    }
}
