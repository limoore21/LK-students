<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\Room;
use App\Models\ScheduleLesson;
use App\Models\Subject;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Демонстрационное расписание на две недели (текущая + следующая),
 * повторяющее примеры из макетов UI.
 */
class ScheduleDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ScheduleDirectorySeeder::class);

        $groups = [
            ['name' => 'ИС-31', 'course' => 3],
            ['name' => 'ИС-32', 'course' => 3],
        ];

        foreach ($groups as $groupData) {
            Group::firstOrCreate(['name' => $groupData['name']], ['course' => $groupData['course']]);
        }

        // Понедельник текущей недели; если сегодня воскресенье — следующая неделя.
        $start = now()->startOfWeek(Carbon::MONDAY);

        // Шаблон недели: день (1=Пн) => [пара => [предмет, преподаватель, кабинет|null]]
        $template = [
            1 => [
                1 => ['Математика', 'Волков И.И.'],
                2 => ['История', 'Соколова М.А.'],
                3 => ['Иностранный язык', 'Белова Н.В.'],
            ],
            2 => [
                1 => ['Базы данных и СУБД', 'Иванова Е.П.'],
                2 => ['Разработка программных модулей', 'Смирнов А.В.'],
            ],
            3 => [
                1 => ['Операционные системы и среды', 'Кузнецов Д.Н.'],
                2 => ['Физическая культура', 'Орлов П.П.'],
            ],
            4 => [
                1 => ['Разработка программных модулей', 'Смирнов А.В.'],
                2 => ['Базы данных и СУБД', 'Иванова Е.П.'],
                3 => ['Операционные системы и среды', 'Кузнецов Д.Н.'],
            ],
            5 => [
                1 => ['Инженерная графика', 'Петрова О.С.'],
                2 => ['Математика', 'Волков И.И.'],
            ],
            6 => [
                1 => ['Базы данных и СУБД', 'Иванова Е.П.'],
            ],
        ];

        $isFirstGroup = true;

        foreach (['ИС-31', 'ИС-32'] as $groupName) {
            $group = Group::query()->where('name', $groupName)->first();

            if ($group === null) {
                continue;
            }

            // Вторая группа имеет смещённые пары, чтобы не конфликтовать по преподавателям.
            $offset = $isFirstGroup ? 0 : 3;

            for ($day = 0; $day < 12; $day++) {
                $date = $start->copy()->addDays($day);

                if ($date->dayOfWeekIso === 7) {
                    continue;
                }

                $dayTemplate = $template[$date->dayOfWeekIso] ?? [];

                foreach ($dayTemplate as $pair => $lessonData) {
                    [$subjectName, $teacherName] = $lessonData;

                    if (! $isFirstGroup) {
                        // Сдвигаем пары второй группы, чтобы занятия не дублировались
                        $pair = max(1, $pair - 1) + $offset;
                    }

                    $subject = Subject::query()->where('name', $subjectName)->first();
                    $teacher = Teacher::query()->where('full_name', $teacherName)->first();

                    if ($subject === null || $teacher === null) {
                        continue;
                    }

                    // Половина занятий преподавателей без кабинета остаётся без аудитории —
                    // это демонстрирует режим «Требуют ежедневного назначения».
                    $roomId = $teacher->default_room_id;

                    if ($roomId === null && $date->isAfter(now()->startOfDay())) {
                        $roomId = null;
                    } elseif ($roomId === null) {
                        $roomId = Room::query()->where('number', '215')->value('id');
                    }

                    ScheduleLesson::updateOrCreate(
                        [
                            'group_id' => $group->id,
                            'date' => $date->toDateString(),
                            'pair_number' => $pair,
                            'subgroup' => 0,
                        ],
                        [
                            'subject_id' => $subject->id,
                            'teacher_id' => $teacher->id,
                            'room_id' => $roomId,
                            'source' => 'manual',
                        ]
                    );
                }
            }

            $isFirstGroup = false;
        }
    }
}
