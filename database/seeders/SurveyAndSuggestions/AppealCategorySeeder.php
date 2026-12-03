<?php

namespace Database\Seeders\SurveyAndSuggestions;

use App\Models\SurveyAndSuggestions\AppealCategory;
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
        AppealCategory::insert($categoriesName);
    }
}
