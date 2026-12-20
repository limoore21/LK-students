<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Structure\Group;
use App\Models\Structure\Company;
use App\Models\StudentProfile;
use App\Models\Teacher;

class NewGroupSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Куратор
        $curator = User::where('email', 'curator_test@test.com')->first()
            ?? User::where('role', 'curator')->first();
        if (!$curator) {
            $this->command->warn('Куратор не найден — группа будет без куратора');
        }

        // 2. Компания (или создаём с department_id + commander_id)
        $company = Company::first();
        if (!$company) {
            $department = \DB::table('departments')->first();
            if (!$department) {
                $departmentId = \DB::table('departments')->insertGetId([
                    'name'       => 'Эксплуатация и технологии',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $departmentId = $department->id;
            }

            $commander = User::where('role', 'commander')->first();

            $company = Company::create([
                'department_id' => $departmentId,
                'commander_id'  => $commander?->id,
            ]);
        }
        $this->command->info("Компания: id={$company->id}");

        // 3. Группа
        $group = Group::firstOrCreate(
            ['name' => '22 ИСП'],
            [
                'company_id' => $company->id,
                'curator_id' => $curator?->id,
            ]
        );
        $this->command->info("Группа: id={$group->id} ({$group->name})");

        // 4. 22 курсанта
        $cadets = [
            ['Виктор Рахманин',      'rakhmanin@test.ru',     'RakhmaninViktor2026!'],
            ['Иван Столяренко',      'stolyarenko@test.ru',   'StolyarenkoIvan2026!'],
            ['Вероника Сальникова',  'salnikova@test.ru',     'salnikova@test.ru'],
            ['Ольга Скоробогатова',  'skorobogatova@test.ru', 'SkorobogatovaOlga2026!'],
            ['Томирис Кульсейтова',  'kulseytova@test.ru',    'KulseytovaTomiris2026!'],
            ['Даниял Умеров',        'umerov@test.ru',        'UmerovDaniyal2026!'],
            ['Виолета Емикова',      'emikova_v@test.ru',     'EmikovaVioletta2026!'],
            ['Ульяна Емикова',       'emikova_u@test.ru',     'EmikovaUlyana2026!'],
            ['Елизавета Сухорукова', 'sukhorukova@test.ru',   'SukhorukovaElizaveta2026!'],
            ['Влада Брянцева',       'bryantseva@test.ru',    'BryantsevaVlada2026!'],
            ['Ульяна Цикулова',      'tsikulova@test.ru',     'TsikulovaUlyana2026!'],
            ['Илья Костенко',        'kostenko@test.ru',      'KostenkoIlya2026!'],
            ['Рамина Нургалиева',    'nurgalieva@test.ru',    'NurgalievaRamina2026!'],
            ['Ильфат Сайфулин',      'sayfulin@test.ru',      'SayfulinIlfat2026!'],
            ['Федор Потемкин',       'potemkin@test.ru',      'PotemkinFedor2026!'],
            ['Виктория Лебединская', 'lebedinskaya@test.ru',  'LebedinskayaViktoriya2026!'],
            ['Андрей Житков',        'zhitkov@test.ru',       'ZhitkovAndrey2026!'],
            ['Никита Грибинюк',      'gribinyuk@test.ru',     'GribinyukNikita2026!'],
            ['Екатерина Акишина',    'akishina@test.ru',      'AkishinaEkaterina2026!'],
            ['Виталий Нарвойт',      'narvoyt@test.ru',       'NarvoytVitaliy2026!'],
            ['Елена Казаренко',      'kazarenko@test.ru',     'KazarenkoElena2026!'],
            ['Тимофей Тюнин',        'tyunin@test.ru',        'TyuninTimofey2026!'],
        ];

        foreach ($cadets as [$name, $email, $password]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name'     => $name,
                    'role'     => 'user',
                    'password' => Hash::make($password),
                ]
            );

            StudentProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['group_id' => $group->id]
            );
        }
        $this->command->info('Курсанты: 22');

        // 5. Преподаватели
        $teachers = [
            ['Шейн Александр Николаевич',  'shein@test.ru',      'SheinAleksandr2026!'],
            ['Тющева Александра Юрьевна',  'tyushcheva@test.ru', 'TyushchevaAleksandra2026!'],
            ['Соловьева',                  'soloveva@test.ru',   'Soloveva2026!'],
            ['Ермагамбетова',              'ermagambetova@test.ru','Ermagambetova2026!'],
            ['Долгая Анастасия Андреевна', 'dolgaya@test.ru',    'DolgayaAnastasiya2026!'],
            ['Белкина Алиса Евгеньевна',   'belkina@test.ru',    'BelkinaAlisa2026!'],
            ['Степанова Мария Васильевна', 'stepanova@test.ru',  'StepanovaMariya2026!'],
        ];

        foreach ($teachers as [$name, $email, $password]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name'     => $name,
                    'role'     => 'teacher',
                    'password' => Hash::make($password),
                ]
            );

            Teacher::firstOrCreate(
                ['user_id' => $user->id],
                ['full_name' => $name, 'default_room_id' => null]
            );
        }
        $this->command->info('Преподаватели: 7');
    }
}
