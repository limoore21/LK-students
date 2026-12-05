<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Справка об обучении (общая форма)',
                'description' => 'Стандартная справка для предъявления по месту требования.',
                'processing_time' => 3,
            ],
            [
                'name' => 'Справка об обучении для военкомата (Приложение №4)',
                'description' => 'Для предоставления в военный комиссариат.',
                'processing_time' => 3,
            ],
            [
                'name' => 'Справка об обучении для банка / соцзащиты',
                'description' => 'Для оформления льгот, пособий или банковских продуктов.',
                'processing_time' => 3,
            ],
            [
                'name' => 'Справка о размере стипендии',
                'description' => 'Выписка о начисленной стипендии за последние 3 месяца.',
                'processing_time' => 5,
            ],
            [
                'name' => 'Выписка из зачетной книжки (академическая справка)',
                'description' => 'Справка об успеваемости и пройденных дисциплинах.',
                'processing_time' => 5,
            ],
        ];

        foreach ($types as $type) {
            DocumentType::firstOrCreate(
                ['name' => $type['name']],
                $type
            );
        }
    }
}
