<?php

namespace Database\Seeders\Structure;

use App\Models\SurveyAndSuggestions\AppealCategory;
use App\Models\Bells\BellScheduleSlot;
use App\Models\Bells\BellScheduleTemplate;
use App\Models\DocumentType;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Journal\Status;
use App\Models\Structure\Company;
use App\Models\Structure\Department;
use App\Models\Structure\Group;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestEnvironmentSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Статусы посещаемости
        $statuses =
            [
                ['code' => 'П', 'name' => 'Присутствует', 'is_excused' => 1],
                ['code' => 'Н', 'name' => 'Отсутствует', 'is_excused' => 0],
                ['code' => 'Б', 'name' => 'Болеет', 'is_excused' => 1],
                ['code' => 'У', 'name' => 'Уважительная причина', 'is_excused' => 1]
            ];

        foreach ($statuses as $status)
        {
            Status::updateOrCreate(['code' => $status['code']], $status);
        }

        // 2. Категории обращений
        $categories =
            [
                ['name' => 'Столовая', 'sort_order' => 10],
                ['name' => 'Общежитие', 'sort_order' => 20],
                ['name' => 'Кабинет', 'sort_order' => 30],
                ['name' => 'Учебный процесс', 'sort_order' => 40],
                ['name' => 'Стипендия и выплаты', 'sort_order' => 50],
                ['name' => 'Документы и справки', 'sort_order' => 60],
                ['name' => 'IT и личный кабинет', 'sort_order' => 70],
                ['name' => 'Спорт и мероприятия', 'sort_order' => 80],
                ['name' => 'Библиотека', 'sort_order' => 90],
                ['name' => 'Пропускной режим', 'sort_order' => 100],
                ['name' => 'Другое', 'sort_order' => 110]
            ];

        foreach ($categories as $category)
        {
            AppealCategory::updateOrCreate(['name' => $category['name']], $category);
        }

        // 3. Типы документов
        $docTypes =
            [
                ['name' => 'Справка о болезни', 'description' => 'Медицинская справка формы 095/у', 'processing_time' => 3],
                ['name' => 'Заявление на отпуск', 'description' => 'Рапорт на предоставление отпуска', 'processing_time' => 5],
                ['name' => 'Заявление на материальную помощь', 'description' => 'Рапорт на получение матпомощи', 'processing_time' => 7]
            ];

        foreach ($docTypes as $docType)
        {
            DocumentType::updateOrCreate(['name' => $docType['name']], $docType);
        }

        // 4. Аудитории
        $rooms =
            [
                'КабБ/К', 'Каб№278', 'Каб№276', 'Каб №138', 'Каб№225И', 'Каб№223И',
                'Каб102Ж', 'Каббк3', 'Каб№210И', 'Каб№226И', 'Кабб/к37', 'Кабб/к36',
                'Кабб/к35', 'Каб№104Р', 'Каб№306Б', 'Каб№395', 'Каб№319Б', 'Каббк14',
                'Каб№315Б', 'Каб№542Б', 'Каб№101Р', 'Каббк7', 'Каб№208К', 'Каб№101К',
                'Каб№263', 'Каб№430Б', 'Каб№214И', 'Кабб/к30', 'Каб№101И', 'Каб№302Б',
                'Каб№435Б', 'Каб№424Б', 'Каб№137', 'Каб№102Л/1', 'Каб№209К', 'Каб№393',
                'Каб№128', 'Каб№111К', 'Каб №113', 'Каб№386', 'Каб№130', 'Каббк11',
                'Каб№277', '3196'
            ];

        foreach ($rooms as $roomNumber)
        {
            Room::updateOrCreate(['number' => $roomNumber]);
        }

        // 5. Предметы
        $subjects =
            [
                'Разработка кода информационных систем',
                'Стандартизация, сертификация и техническое документоведение',
                'Инструментальные средства разработки программного обеспечения',
                'Иностранный язык в профессиональной деятельности',
                'Внедрение ИС',
                'Тестирование информационных систем',
                'Проектирование и дизайн информационных систем',
                'Безопасность жизнедеятельности',
                'Дискретная математика с элементами математической логики',
                'Управление проектами',
                'Физическая культура',
                'Инженерно-техническая поддержка сопровождения ИС'
            ];

        foreach ($subjects as $subjectName)
        {
            Subject::updateOrCreate(['name' => $subjectName]);
        }

        // 6. Структура и пользователи
        $admin = User::updateOrCreate(
            ['email' => 'khangeldieva@eit.ru'],
            [
                'name' => 'Хангельдиева Е. А.',
                'password' => bcrypt('ZavEiT2026!'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $commander = User::updateOrCreate(
            ['email' => 'commander@eit.ru'],
            [
                'name' => 'Василий Васильевич',
                'password' => bcrypt('CommanderEiT2026!'),
                'role' => 'commander',
                'email_verified_at' => now(),
            ]
        );

        $dept = Department::updateOrCreate(
            ['name' => 'Эксплуатация и технологии'],
            ['head_user_id' => $admin->id]
        );

        $company = Company::updateOrCreate(
            ['department_id' => $dept->id],
            ['commander_id' => $commander->id]
        );

        $curator = User::updateOrCreate(
            ['email' => 'kabbasova@eit.ru'],
            [
                'name' => 'Каббасова Лидия Рахметуллаевна',
                'password' => bcrypt('Curator31ISP!'),
                'role' => 'curator',
                'email_verified_at' => now(),
            ]
        );

        $group = Group::updateOrCreate(
            ['company_id' => $company->id, 'name' => '31 ИСП'],
            ['course' => 3, 'curator_id' => $curator->id]
        );

        // 7. Преподаватели
        $teachersData =
            [
                ['Рахманин С. В.', 'rakhmanin@eit.ru', 'TeacherRakh!', 'Каб№319Б'],
                ['Шишманова М. Д.', 'shishmanova@eit.ru', 'TeacherShish!', 'КабБ/К'],
                ['Омельченко С. И.', 'omelchenko@eit.ru', 'TeacherOmel!', 'Каб№315Б'],
                ['Суринова Н. С.', 'surinova@eit.ru', 'TeacherSur!', 'Каб№542Б'],
                ['Овсянкин А. С.', 'ovsyankin@eit.ru', 'TeacherOvs!', 'Каб№101Р'],
            ];

        foreach ($teachersData as [$fullName, $email, $pass, $roomNum])
        {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $fullName, 'password' => bcrypt($pass), 'role' => 'teacher', 'email_verified_at' => now()]
            );
            $room = Room::where('number', $roomNum)->first();
            Teacher::updateOrCreate(
                ['full_name' => $fullName],
                ['user_id' => $user->id, 'default_room_id' => $room?->id]
            );
        }

        // 8. Студенты группы 31 ИСП
        $students =
            [
                ['Арунов Андрей Дмитриевич', 'arunov@test.com', 'Arunov2026!'],
                ['Ахаев Даулет Асхатович', 'akhaev@test.com', 'Akhaev2026!'],
                ['Бердиев Азат Румилевич', 'berdiev@test.com', 'Berdiev2026!'],
                ['Бурнов Максим Николаевич', 'burnov@test.com', 'Burnov2026!'],
                ['Вернер Владислава Анатольевна', 'verner_v@test.com', 'VernerV2026!'],
                ['Вернер Елизавета Анатольевна', 'verner_e@test.com', 'VernerE2026!'],
                ['Жуков Кирилл Николаевич', 'zhukov_k@test.com', 'ZhukovK2026!'],
                ['Зеленский Даниил Валерьевич', 'zelenskiy@test.com', 'Zelenskiy2026!'],
                ['Исянов Ильяс Исмаилович', 'isyanov@test.com', 'Isyanov2026!'],
                ['Кундикеров Тимур Уразбекович', 'kundikerov@test.com', 'Kundikerov2026!'],
                ['Кутлалиев Ренальд Ильнурович', 'kutlaliev@test.com', 'Kutlaliev2026!'],
                ['Ланцетов Ярослав Андреевич', 'lancetov@test.com', 'Lancetov2026!'],
                ['Лидер Никита Владимирович', 'lider@test.com', 'Lider2026!'],
                ['Покрованина Диана Артуровна', 'pokrovanina@test.com', 'Pokrovanina2026!'],
                ['Сапралиева Альмира Амировна', 'sapralieva@test.com', 'Sapralieva2026!'],
                ['Сатенов Тимур Бауржанович', 'satenov@test.com', 'Satenov2026!'],
                ['Столбовая Дарья Александровна', 'stolbovaya@test.com', 'Stolbovaya2026!'],
                ['Тюкапаев Артур Махпурович', 'tyukapaev@test.com', 'Tyukapaev2026!'],
                ['Урэгалиев Миржан Нурбулатович', 'uregaliev@test.com', 'Uregaliev2026!'],
                ['Фролова Анастасия Ивановна', 'frolova@test.com', 'Frolova2026!'],
                ['Хидирова Марина Константиновна', 'khidirova@test.com', 'Khidirova2026!'],
                ['Ходанова Анеля Жаскаиновна', 'khodanova@test.com', 'Khodanova2026!'],
            ];

        foreach ($students as [$fullName, $email, $pass])
        {
            $parts = explode(' ', $fullName);
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $fullName, 'password' => bcrypt($pass), 'role' => 'user', 'email_verified_at' => now()]
            );
            StudentProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'group_id' => $group->id,
                    'last_name' => $parts[0] ?? '',
                    'first_name' => $parts[1] ?? '',
                    'middle_name' => $parts[2] ?? '',
                    'course' => 3,
                    'subgroup' => 1,
                    'group_name' => '31 ИСП',
                ]
            );
        }

        // 9. Расписание звонков
        $template = BellScheduleTemplate::updateOrCreate(
            ['name' => 'Основное расписание ЭиТ'],
            ['is_default' => true]
        );

        $slots =
            [
                [0, '08:00:00', '08:45:00', 5],
                [1, '08:50:00', '09:35:00', 5],
                [2, '09:40:00', '10:25:00', 10],
                [3, '10:35:00', '11:20:00', 5],
                [4, '11:25:00', '12:10:00', 20],
                [5, '12:30:00', '13:15:00', 60],
                [6, '14:15:00', '15:00:00', 10],
                [7, '15:10:00', '15:55:00', 5],
                [8, '16:00:00', '16:45:00', 0],
            ];

        foreach ($slots as [$pair, $start, $end, $break])
        {
            BellScheduleSlot::updateOrCreate(
                ['template_id' => $template->id, 'pair_number' => $pair],
                ['start_time' => $start, 'end_time' => $end, 'break_minutes' => $break]
            );
        }

        // 10. Экзамены декабрь 2026
        $rakhmanin = Teacher::where('full_name', 'Рахманин С. В.')->first();
        $room3196 = Room::where('number', '3196')->first();
        $subjInstr = Subject::where('name', 'Инструментальные средства разработки программного обеспечения')->first();
        $subjTest = Subject::where('name', 'Тестирование информационных систем')->first();

        $exams =
            [
                ['type' => 'exam', 'starts_at' => '2026-12-21 14:00:00', 'ends_at' => '2026-12-21 14:45:00', 'format_type' => 'oral', 'subject_id' => $subjInstr->id, 'group_id' => $group->id, 'teacher_id' => $rakhmanin->id, 'room_id' => $room3196->id, 'semester' => 5, 'is_consultation' => true],
                ['type' => 'exam', 'starts_at' => '2026-12-22 09:00:00', 'ends_at' => '2026-12-22 09:45:00', 'format_type' => 'oral', 'subject_id' => $subjInstr->id, 'group_id' => $group->id, 'teacher_id' => $rakhmanin->id, 'room_id' => $room3196->id, 'semester' => 5, 'is_consultation' => false],
                ['type' => 'exam', 'starts_at' => '2026-12-25 09:00:00', 'ends_at' => '2026-12-25 09:45:00', 'format_type' => 'oral', 'subject_id' => $subjTest->id, 'group_id' => $group->id, 'teacher_id' => $rakhmanin->id, 'room_id' => $room3196->id, 'semester' => 5, 'is_consultation' => true],
                ['type' => 'exam', 'starts_at' => '2026-12-26 09:00:00', 'ends_at' => '2026-12-26 09:45:00', 'format_type' => 'oral', 'subject_id' => $subjTest->id, 'group_id' => $group->id, 'teacher_id' => $rakhmanin->id, 'room_id' => $room3196->id, 'semester' => 5, 'is_consultation' => false],
            ];

        foreach ($exams as $exam)
        {
            Schedule::updateOrCreate([
                'subject_id' => $exam['subject_id'],
                'group_id' => $exam['group_id'],
                'starts_at' => $exam['starts_at'],
                'is_consultation' => $exam['is_consultation']
            ], $exam);
        }
    }
}
