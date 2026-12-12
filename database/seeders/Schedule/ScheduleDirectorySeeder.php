<?php

namespace Database\Seeders\Schedule;

use App\Models\EducationalProcess\Subject;
use App\Models\EducationalProcess\Teacher;
use App\Models\Room;
use Illuminate\Database\Seeder;

/**
 * Базовые справочники для учебного расписания: кабинеты, предметы, преподаватели.
 * Используется для демонстрации и тестов; безопасен для повторного запуска.
 */
class ScheduleDirectorySeeder extends Seeder
{
    public function run(): void
    {
        $rooms = ['201', '108', '112', '214', '215', '304', '309', '410'];

        foreach ($rooms as $number) {
            Room::firstOrCreate(['number' => $number]);
        }

        $subjects = [
            'Математика',
            'История',
            'Иностранный язык',
            'Базы данных и СУБД',
            'Разработка программных модулей',
            'Операционные системы и среды',
            'Инженерная графика',
            'Физическая культура',
        ];

        foreach ($subjects as $name) {
            Subject::firstOrCreate(['name' => $name]);
        }

        $teachers = [
            ['full_name' => 'Волков И.И.', 'room' => '201'],
            ['full_name' => 'Соколова М.А.', 'room' => '112'],
            ['full_name' => 'Белова Н.В.', 'room' => '309'],
            ['full_name' => 'Смирнов А.В.', 'room' => '304'],
            ['full_name' => 'Кузнецов Д.Н.', 'room' => '410'],
            // Эти преподаватели без постоянного кабинета — их занятия требуют
            // ежедневного назначения аудитории.
            ['full_name' => 'Иванова Е.П.', 'room' => null],
            ['full_name' => 'Петрова О.С.', 'room' => null],
            ['full_name' => 'Орлов П.П.', 'room' => null],
        ];

        foreach ($teachers as $teacher) {
            $defaultRoomId = $teacher['room'] !== null
                ? Room::query()->where('number', $teacher['room'])->value('id')
                : null;

            Teacher::firstOrCreate(
                ['full_name' => $teacher['full_name']],
                ['default_room_id' => $defaultRoomId]
            );
        }
    }
}
