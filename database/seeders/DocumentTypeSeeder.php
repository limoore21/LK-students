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
                'name' => 'Справка об обучении для военкомата',
                'description' => 'Для предоставления в военный комиссариат.',
                'processing_time' => 3,
            ],
            [
                'name' => 'Справка об обучении для банка',
                'description' => 'Для предоставления в банковские учреждения.',
                'processing_time' => 3,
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
