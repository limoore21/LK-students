<?php

namespace Database\Seeders\Reports;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReportDocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $departmentId = DB::table('departments')->value('id');

        if (! $departmentId) {
            return;
        }

        $types = [
            [
                'name' => 'Рапорт на увольнение',
                'code' => 'LEAVE',
                'description' => 'Рапорт на увольнение из учебного заведения',
                'processing_time' => 5,
                'is_active' => true,
                'department_id' => $departmentId,
                'is_explanatory' => false,
            ],
            [
                'name' => 'Рапорт о пересдаче',
                'code' => 'RETAKE',
                'description' => 'Рапорт о допуске к пересдаче',
                'processing_time' => 3,
                'is_active' => true,
                'department_id' => $departmentId,
                'is_explanatory' => false,
            ],
            [
                'name' => 'Рапорт о материальной помощи',
                'code' => 'FINANCIAL_AID',
                'description' => 'Рапорт о выделении материальной помощи',
                'processing_time' => 7,
                'is_active' => true,
                'department_id' => $departmentId,
                'is_explanatory' => false,
            ],
            [
                'name' => 'Заявление на проживание в общежитии',
                'code' => 'DORMITORY',
                'description' => 'Заявление на предоставление места в общежитии',
                'processing_time' => 5,
                'is_active' => true,
                'department_id' => $departmentId,
                'is_explanatory' => false,
            ],
            [
                'name' => 'Объяснительная записка',
                'code' => 'EXPLANATORY',
                'description' => 'Объяснительная записка по факту нарушения',
                'processing_time' => 3,
                'is_active' => true,
                'department_id' => $departmentId,
                'is_explanatory' => true,
            ],
            [
                'name' => 'Запрос на выдачу характеристики',
                'code' => 'CHARACTER_REF',
                'description' => 'Запрос на выдачу характеристики с места учебы',
                'processing_time' => 5,
                'is_active' => true,
                'department_id' => $departmentId,
                'is_explanatory' => false,
            ],
        ];

        foreach ($types as $type) {
            DB::table('report_document_types')->updateOrInsert(
                [
                    'department_id' => $type['department_id'],
                    'code' => $type['code'],
                ],
                array_merge($type, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}