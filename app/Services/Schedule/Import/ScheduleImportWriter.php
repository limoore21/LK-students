<?php

namespace App\Services\Schedule\Import;

use App\Models\Room;
use App\Models\Schedule\ScheduleLesson;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Проверка конфликтов и запись разобранных занятий в базу.
 */
class ScheduleImportWriter
{
    /**
     * Конфликты с уже существующими занятиями.
     *
     * Преподаватель не может вести две пары одновременно — это ошибка, импорт не выполняется.
     * Пересечение кабинетов — предупреждение: в реальных файлах учебной части
     * две группы бывают поставлены в один кабинет, импорт это останавливать не должен.
     *
     * Занятия групп из файла на даты из файла при замене ($replace = true) будут
     * обновлены или удалены — конфликтом они не считаются, иначе повторная загрузка
     * того же файла конфликтовала бы сама с собой.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, int>  $groupIdsInFile
     * @param  array<int, string>  $dates
     * @return array{errors: array<int, string>, warnings: array<int, string>}
     */
    public function checkDbConflicts(array $items, array $groupIdsInFile = [], array $dates = [], bool $replace = true): array
    {
        $errors = [];
        $warnings = [];

        $existingKeys = [];

        foreach (ScheduleLesson::query()->get(['id', 'group_id', 'date', 'pair_number', 'subgroup']) as $lesson) {
            $date = $lesson->date instanceof \DateTimeInterface ? $lesson->date->format('Y-m-d') : (string) $lesson->date;
            $existingKeys[$lesson->group_id . '|' . $date . '|' . $lesson->pair_number . '|' . $lesson->subgroup] = $lesson;
        }

        $teachersByName = Teacher::query()->get()->keyBy(fn (Teacher $t) => $this->normalizeTeacherName($t->full_name));
        $roomsByNumber = Room::query()->get()->keyBy(fn (Room $r) => mb_strtolower(trim($r->number)));

        $replaceGroupsAndDates = $replace && $groupIdsInFile !== [] && $dates !== [];
        $teacherSlotsInFile = [];

        foreach ($items as $item) {
            $key = $item['group_id'] . '|' . $item['date'] . '|' . $item['pair_number'] . '|' . $item['subgroup'];
            $existing = $existingKeys[$key] ?? null;

            // Проверяем занятость преподавателя и внутри самого импортируемого файла.
            // Это особенно важно для файла-сетки: в отличие от плоского списка,
            // его парсер не проверяет пересечения между группами.
            $teacherName = $this->normalizeTeacherName((string) $item['teacher_name']);
            $teacherSlotKey = $teacherName . '|' . $item['date'] . '|' . $item['pair_number'];

            if (isset($teacherSlotsInFile[$teacherSlotKey])) {
                $errors[] = "Строка №{$item['excel_row']}: преподаватель «{$item['teacher_name']}» уже занят в эту дату и пару (строка №{$teacherSlotsInFile[$teacherSlotKey]}).";
            } else {
                $teacherSlotsInFile[$teacherSlotKey] = $item['excel_row'];
            }

            $teacher = $teachersByName->get($teacherName);
            $teacherId = $teacher?->id;

            if ($teacherId !== null) {
                $query = ScheduleLesson::query()
                    ->where('teacher_id', $teacherId)
                    ->whereDate('date', $item['date'])
                    ->where('pair_number', $item['pair_number']);

                $this->excludeUpdatedAndReplaced($query, $existing, $replaceGroupsAndDates, $groupIdsInFile, $dates);

                if ($query->exists()) {
                    $errors[] = "Строка №{$item['excel_row']}: преподаватель «{$item['teacher_name']}» уже занят в эту дату и пару.";
                }
            }

            if ($item['room_number'] !== null) {
                $room = $roomsByNumber->get(mb_strtolower($item['room_number']));

                if ($room !== null) {
                    $query = ScheduleLesson::query()
                        ->where('room_id', $room->id)
                        ->whereDate('date', $item['date'])
                        ->where('pair_number', $item['pair_number']);

                    $this->excludeUpdatedAndReplaced($query, $existing, $replaceGroupsAndDates, $groupIdsInFile, $dates);

                    if ($query->exists()) {
                        $warnings[] = "Строка №{$item['excel_row']}: кабинет «{$item['room_number']}» уже занят в эту дату и пару другим занятием.";
                    }
                }
            }
        }

        return [
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    private function normalizeTeacherName(string $name): string
    {
        $normalized = trim((string) preg_replace('/\s+/u', ' ', $name));

        return mb_strtolower($normalized);
    }

    /**
     * Не считать конфликтом занятие, обновляемое по ключу, и (при замене)
     * занятия групп из файла на даты из файла — их импорт перезапишет или удалит.
     *
     * @param  array<int, int>  $groupIdsInFile
     * @param  array<int, string>  $dates
     */
    private function excludeUpdatedAndReplaced(
        Builder $query,
        ?ScheduleLesson $existing,
        bool $replaceGroupsAndDates,
        array $groupIdsInFile,
        array $dates,
    ): void {
        if ($existing === null && ! $replaceGroupsAndDates) {
            return;
        }

        $query->where(function ($group) use ($existing, $replaceGroupsAndDates, $groupIdsInFile, $dates) {
            if ($existing !== null) {
                $group->where('id', '!=', $existing->id);
            }

            if ($replaceGroupsAndDates) {
                $group->where(function ($q) use ($groupIdsInFile, $dates) {
                    $q->whereNotIn('group_id', $groupIdsInFile)
                        ->orWhere(function ($inner) use ($dates) {
                            foreach ($dates as $day) {
                                $inner->whereDate('date', '!=', $day);
                            }
                        });
                });
            }
        });
    }

    /**
     * Пересечения кабинетов внутри файла: несколько групп в одном кабинете
     * на одну дату и пару. Не блокируют импорт — возвращаются как предупреждения.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, string>
     */
    public function roomOverlaps(array $items): array
    {
        $slots = [];

        foreach ($items as $item) {
            if ($item['room_number'] === null || $item['room_number'] === '') {
                continue;
            }

            $room = (string) $item['room_number'];
            $key = $item['date'] . '|' . $item['pair_number'] . '|' . mb_strtolower(trim($room));

            $slots[$key]['date'] = $item['date'];
            $slots[$key]['pair'] = $item['pair_number'];
            $slots[$key]['room'] = $room;
            $slots[$key]['groups'][(int) $item['group_id']] = $item['group_name'];
        }

        $warnings = [];

        foreach ($slots as $slot) {
            if (count($slot['groups']) < 2) {
                continue;
            }

            $date = Carbon::parse($slot['date'])->format('d.m.Y');
            $warnings[] = "{$date}, пара {$slot['pair']}, кабинет «{$slot['room']}»: "
                .implode(', ', array_values($slot['groups']));
        }

        return $warnings;
    }

    /**
     * Записать разобранные занятия в базу одной транзакцией.
     *
     * @param  array<int, array<string, mixed>>  $items  разобранные занятия
     * @param  bool  $replace  удалять ли занятия на даты из файла, которых в файле нет
     * @param  array<int, string>|null  $dates  даты из файла (Y-m-d); null — вычислить из $items
     * @return array{created: int, updated: int, removed: int, permanent_rooms: int, need_assignment: int, groups_count: int}
     */
    public function persist(User $actor, array $items, bool $replace, ?array $dates): array
    {
        if ($dates === null) {
            $dates = array_values(array_unique(array_map(fn ($i) => $i['date'], $items)));
        }

        $groupIdsInFile = array_values(array_unique(array_map(fn ($i) => (int) $i['group_id'], $items)));

        $created = 0;
        $updated = 0;
        $removed = 0;
        $permanentRooms = 0;
        $needAssignment = 0;

        DB::transaction(function () use ($actor, $items, $replace, $dates, $groupIdsInFile, &$created, &$updated, &$removed, &$permanentRooms, &$needAssignment) {
            // Справочники ищем без учёта регистра, чтобы «математика» и «Математика»
            // не создавали дубли в subjects/teachers.
            $subjects = Subject::query()->get()->keyBy(fn (Subject $s) => mb_strtolower(trim($s->name)));
            $teachers = Teacher::query()->get()->keyBy(fn (Teacher $t) => mb_strtolower(trim($t->full_name)));
            $rooms = Room::query()->get()->keyBy(fn (Room $r) => mb_strtolower(trim($r->number)));

            $keptKeys = [];

            foreach ($items as $item) {
                $subjectKey = mb_strtolower(trim($item['subject_name']));
                $teacherKey = mb_strtolower(trim($item['teacher_name']));

                $subject = $subjects->get($subjectKey)
                    ?? Subject::create(['name' => $item['subject_name']]);

                if (! $subjects->has($subjectKey)) {
                    $subjects->put($subjectKey, $subject);
                }

                $teacher = $teachers->get($teacherKey)
                    ?? Teacher::create(['full_name' => $item['teacher_name']]);

                if (! $teachers->has($teacherKey)) {
                    $teachers->put($teacherKey, $teacher);
                }

                $roomId = null;

                if ($item['room_number'] !== null && $item['room_number'] !== '') {
                    $roomKey = mb_strtolower(trim($item['room_number']));
                    $room = $rooms->get($roomKey) ?? Room::create(['number' => $item['room_number']]);

                    if (! $rooms->has($roomKey)) {
                        $rooms->put($roomKey, $room);
                    }

                    $roomId = $room->id;
                } elseif ($teacher->default_room_id !== null) {
                    $roomId = $teacher->default_room_id;
                    $permanentRooms++;
                } else {
                    $needAssignment++;
                }

                // updateOrCreate ищет точным совпадением строки, а в колонке date
                // лежит «ГГГГ-ММ-ДД 00:00:00». Поэтому ищем через whereDate,
                // иначе повторный импорт падает на уникальном индексе.
                $lesson = ScheduleLesson::query()
                    ->where('group_id', $item['group_id'])
                    ->whereDate('date', $item['date'])
                    ->where('pair_number', $item['pair_number'])
                    ->where('subgroup', $item['subgroup'])
                    ->first()
                    ?? new ScheduleLesson([
                        'group_id' => $item['group_id'],
                        'date' => $item['date'],
                        'pair_number' => $item['pair_number'],
                        'subgroup' => $item['subgroup'],
                    ]);

                $lesson->fill([
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacher->id,
                    'room_id' => $roomId,
                    'source' => 'excel_import',
                    'updated_by' => $actor->id,
                ])->save();

                if ($lesson->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }

                $keptKeys[$item['group_id'].'|'.$item['date'].'|'.$item['pair_number'].'|'.$item['subgroup']] = true;
            }

            // Замена: на даты из файла остаётся только то, что в файле и было.
            // Удаляем лишь занятия тех групп, которые в файле присутствуют, —
            // чужое расписание не трогаем.
            if ($replace && $dates !== [] && $groupIdsInFile !== []) {
                // whereIn по дате здесь не работает: в колонке лежит
                // «ГГГГ-ММ-ДД 00:00:00», а $dates — «ГГГГ-ММ-ДД».
                // Сравниваем через whereDate по каждому дню файла.
                $stale = ScheduleLesson::query()
                    ->whereIn('group_id', $groupIdsInFile)
                    ->where(function ($query) use ($dates) {
                        foreach ($dates as $day) {
                            $query->orWhereDate('date', $day);
                        }
                    })
                    ->get();

                foreach ($stale as $lesson) {
                    $date = $lesson->date instanceof \DateTimeInterface
                        ? $lesson->date->format('Y-m-d')
                        : (string) $lesson->date;

                    $key = $lesson->group_id.'|'.$date.'|'.$lesson->pair_number.'|'.$lesson->subgroup;

                    if (isset($keptKeys[$key])) {
                        continue;
                    }

                    $lesson->delete();
                    $removed++;
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'removed' => $removed,
            'permanent_rooms' => $permanentRooms,
            'need_assignment' => $needAssignment,
            'groups_count' => count($groupIdsInFile),
        ];
    }
}
