<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\Room;
use App\Models\Schedule\ScheduleLesson;
use App\Models\Subject;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Демонстрационное расписание на две недели (текущая + следующая),
 * повторяющее примеры из макетов UI.
 */
class ScheduleDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ScheduleDirectorySeeder::class);

        // study_groups.company_id — NOT NULL, поэтому сначала гарантируем
        // наличие отделения и роты, иначе сидер падает на чистой базе.
        $companyId = $this->ensureCompany();

        $groups = [
            ['name' => 'ИС-31', 'course' => 3],
            ['name' => 'ИС-32', 'course' => 3],
        ];

        foreach ($groups as $groupData) {
            Group::firstOrCreate(
                ['name' => $groupData['name']],
                ['course' => $groupData['course'], 'company_id' => $companyId]
            );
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
                        $pair += $offset;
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

                    // Compare dates as dates: SQLite may store cast dates with a time component.
                    $lesson = ScheduleLesson::query()
                        ->where('group_id', $group->id)
                        ->whereDate('date', $date->toDateString())
                        ->where('pair_number', $pair)
                        ->where('subgroup', 0)
                        ->first() ?? new ScheduleLesson([
                            'group_id' => $group->id,
                            'date' => $date->toDateString(),
                            'pair_number' => $pair,
                            'subgroup' => 0,
                        ]);

                    $lesson->fill([
                        'subject_id' => $subject->id,
                        'teacher_id' => $teacher->id,
                        'room_id' => $roomId,
                        'source' => 'manual',
                    ])->save();
                }
            }

            $isFirstGroup = false;
        }
    }

    /**
     * Отделение + рота, к которым привязываются демо-группы.
     * На чистой базе создаются, на существующей — берётся первая доступная.
     */
    private function ensureCompany(): int
    {
        $departmentId = DB::table('departments')->orderBy('id')->value('id');

        if ($departmentId === null) {
            $departmentId = DB::table('departments')->insertGetId([
                'name' => 'Учебное отделение',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $companyId = DB::table('companies')->where('department_id', $departmentId)->orderBy('id')->value('id');

        if ($companyId === null) {
            $companyId = DB::table('companies')->insertGetId([
                'department_id' => $departmentId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return (int) $companyId;
    }
}
