<?php

namespace Database\Seeders\Achievements;

use App\Models\Achievements\AchievementCategory;
use Illuminate\Database\Seeder;

class AchievementCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['code' => 'academic', 'name' => 'Учебное', 'sort_order' => 1, 'is_active' => true],
            ['code' => 'sport', 'name' => 'Спортивное', 'sort_order' => 2, 'is_active' => true],
            ['code' => 'science', 'name' => 'Научное', 'sort_order' => 3, 'is_active' => true],
            ['code' => 'creative', 'name' => 'Творческое', 'sort_order' => 4, 'is_active' => true],
            ['code' => 'volunteering', 'name' => 'Волонтёрство', 'sort_order' => 5, 'is_active' => true],
            ['code' => 'patriotic', 'name' => 'Военно-патриотическое', 'sort_order' => 6, 'is_active' => true],
            ['code' => 'institute_life', 'name' => 'Жизнь института', 'sort_order' => 7, 'is_active' => true],
            ['code' => 'other', 'name' => 'Другое', 'sort_order' => 8, 'is_active' => true],
        ];

        foreach ($categories as $category) {
            AchievementCategory::firstOrCreate(['code' => $category['code']], $category);
        }
    }
}
