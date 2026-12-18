<?php

namespace Database\Seeders\Achievements;

use App\Models\Achievements\AchievementLevel;
use Illuminate\Database\Seeder;

class AchievementLevelSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            ['code' => 'institute', 'name' => 'Институтский', 'rank' => 1, 'is_active' => true],
            ['code' => 'city', 'name' => 'Городской', 'rank' => 2, 'is_active' => true],
            ['code' => 'regional', 'name' => 'Региональный', 'rank' => 3, 'is_active' => true],
            ['code' => 'national', 'name' => 'Всероссийский', 'rank' => 4, 'is_active' => true],
            ['code' => 'international', 'name' => 'Международный', 'rank' => 5, 'is_active' => true],
        ];

        foreach ($levels as $level) {
            AchievementLevel::firstOrCreate(['code' => $level['code']], $level);
        }
    }
}
