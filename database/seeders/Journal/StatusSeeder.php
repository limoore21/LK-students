<?php

namespace Database\Seeders\Journal;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            [
                'code' => 'Н',
                'name' => 'Наряд',
                'is_excused' => true,
            ],
            [
                'code' => 'Б',
                'name' => 'Болезнь',
                'is_excused' => true,
            ],
            [
                'code' => 'Р',
                'name' => 'Рапорт',
                'is_excused' => true,
            ],
            [
                'code' => 'П',
                'name' => 'Прогул',
                'is_excused' => false,
            ],
        ];

        foreach ($statuses as $status) {
            DB::table('statuses')->updateOrInsert(
                ['code' => $status['code']],
                [
                    'name' => $status['name'],
                    'is_excused' => $status['is_excused'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}