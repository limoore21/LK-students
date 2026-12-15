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
            ['name' => 'Столовая',              'sort_order' => 10      ],
            ['name' => 'Общежитие',             'sort_order' => 20      ],
            ['name' => 'Кабинет',               'sort_order' => 20      ],
            ['name' => 'Учебный процесс',       'sort_order' => 30      ],
            ['name' => 'Стипендия и выплаты',   'sort_order' => 40      ],
            ['name' => 'Документы и справки',   'sort_order' => 50      ],
            ['name' => 'IT и личный кабинет',   'sort_order' => 60      ],
            ['name' => 'Спорт и мероприятия',   'sort_order' => 70      ],
            ['name' => 'Библиотека',            'sort_order' => 80      ],
            ['name' => 'Пропускной режим',      'sort_order' => 90      ],
            ['name' => 'Другое',                'sort_order' => 1000    ],
        ];

        foreach ($categoriesName as $category) {
            AppealCategory::updateOrCreate(
                ['name' => $category['name']],
                ['sort_order' => $category['sort_order']]
            );
}

    }
}
