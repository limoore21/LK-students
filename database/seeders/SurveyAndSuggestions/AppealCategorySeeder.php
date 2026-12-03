<?php

namespace Database\Seeders\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealCategories;
use App\Models\SurveyAndSuggestions\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AppealCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoriesName = [
            [ 'name' => 'Столовая' ],
            [ 'name'=> 'Общежитие' ],
            [ 'name' => 'Кабинет' ],
            [ 'name'=> 'Учебный процесс' ],
            [ 'name'=> 'Другое' ],
        ];
        AppealCategories::insert($categoriesName);
    }
}
