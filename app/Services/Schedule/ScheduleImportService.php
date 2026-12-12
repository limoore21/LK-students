<?php

namespace App\Services\Schedule;

use App\Models\EducationalProcess\ScheduleLesson;
use App\Models\EducationalProcess\Subject;
use App\Models\EducationalProcess\Teacher;
use App\Models\Room;
use App\Models\Schedule\ScheduleImport;
use App\Models\Structure\Group;
use App\Models\User;
use App\Support\ScheduleGridParser;
use App\Support\XlsxReader;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ScheduleImportService
{
    /**
     * Обязательные колонки файла (по концепции: дата, пара, предмет, преподаватель, группа).
     * Кабинет может быть пустым — назначается позже.
     */
    private const REQUIRED_COLUMNS = ['date', 'pair_number', 'subject', 'teacher', 'group'];

    private const HEADER_ALIASES = [
        'date' => ['дата', 'date', 'день'],
        'pair_number' => ['номер пары', 'пара', 'pair', 'pair_number', 'номер_пары', '№ пары', '№пары', 'номерпары'],
        'subject' => ['предмет', 'дисциплина', 'subject', 'название предмета', 'дисциплина/предмет'],
        'teacher' => ['преподаватель', 'teacher', 'фио преподавателя', 'преподаватель фио'],
        'room' => ['кабинет', 'аудитория', 'room', 'каб.', 'кабинет/аудитория', 'аудитория/кабинет'],
        'group' => ['группа', 'group', 'учебная группа'],
        'subgroup' => ['подгруппа', 'subgroup', 'подгр.', 'подгруппа №'],
    ];

    /**
     * Импорт файла расписания на две недели.
     * Возвращает результат: success, created, updated, permanentRooms, needAssignment, groupsCount, errors, message.
     *
     * Поддерживаются два вида файлов:
     *  - «сетка» (дни по строкам, группы по столбцам) — как в реальных файлах учебной части;
     *  - плоский список (одна строка = одно занятие) — прежний формат.
     *
     * @param  bool  $replace  Заменять расписание на даты из файла (удалять занятия,
     *                         которых в файле нет). Иначе только добавлять и обновлять.
     */
    public function import(User $actor, UploadedFile $file, bool $replace = true, bool $createMissingGroups = false): array
    {
        $fileName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        try {
            $rows = $this->readRows($file, $extension);
        } catch (\Throwable $e) {
            $message = 'Не удалось прочитать файл: ' . $e->getMessage();
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        if (empty($rows['header'])) {
            $message = 'Файл пустой или не содержит заголовков.';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        if (ScheduleGridParser::looksLikeGrid($rows['data'] === [] ? [$rows['header']] : array_merge([$rows['header']], $rows['data']))) {
            return $this->importGrid($actor, $fileName, $rows, $replace, $createMissingGroups);
        }

        return $this->importList($actor, $fileName, $rows, $replace);
    }

    /**
     * Импорт файла-«сетки»: дни по строкам, группы по столбцам.
     *
     * @param  array{header: array, data: array}  $rows
     */
    private function importGrid(User $actor, string $fileName, array $rows, bool $replace, bool $createMissing = false): array
    {
        $table = array_merge([$rows['header']], $rows['data']);
        $parsed = ScheduleGridParser::parse($table);

        if ($parsed['lessons'] === []) {
            $message = 'В файле не найдено ни одного занятия. Проверьте, что в первой строке — названия групп, '
                .'во втором столбце — номера пар, а в первом — даты вида «Пн 09.11.26».';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        $groupNames = $parsed['groups'];
        $existing = Group::query()
            ->get()
            ->keyBy(fn (Group $g) => mb_strtolower(trim($g->name)));

        $missing = array_values(array_filter(
            $groupNames,
            fn ($name) => ! $existing->has(mb_strtolower(trim($name)))
        ));

        if ($missing !== []) {
            if (! $createMissing) {
                $message = 'В файле есть группы, которых нет в системе: '
                    .implode(', ', array_slice($missing, 0, 15))
                    .(count($missing) > 15 ? ' и ещё '.count($missing) - 15 : '')
                    .'. Поставьте галочку «Создать отсутствующие группы» и загрузите файл снова.';

                $this->logImport($actor, $fileName, 'error', $message);

                $result = $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
                $result['missing_groups'] = $missing;

                return $result;
            }

            // Группы учебной части постоянны: создаём их один раз, дальше
            // каждый год меняется только состав курсантов.
            $companyId = $this->defaultCompanyId();

            DB::transaction(function () use ($missing, $companyId, &$existing) {
                foreach ($missing as $name) {
                    $group = Group::create([
                        'name' => trim($name),
                        'course' => self::courseFromName($name),
                        'company_id' => $companyId,
                    ]);

                    $existing->put(mb_strtolower(trim($name)), $group);
                }
            });
        }

        $errors = $parsed['errors'];
        $items = [];
        $seen = [];

        foreach ($parsed['lessons'] as $lesson) {
            $group = $existing->get(mb_strtolower(trim($lesson['group'])));

            if ($group === null) {
                continue;
            }

            $key = $group->id.'|'.$lesson['date'].'|'.$lesson['pair_number'].'|'.$lesson['subgroup'];

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;

            $items[] = [
                'excel_row' => $lesson['row'],
                'group_id' => $group->id,
                'group_name' => $group->name,
                'date' => $lesson['date'],
                'pair_number' => $lesson['pair_number'],
                'subject_name' => $lesson['subject'],
                'teacher_name' => $lesson['teacher'],
                'room_number' => $lesson['room'],
                'subgroup' => $lesson['subgroup'],
            ];
        }

        if ($errors !== []) {
            $message = 'В файле есть строки, которые не удалось разобрать ('.count($errors).'). '
                .'Исправьте их и загрузите файл снова.';

            $this->logImport($actor, $fileName, 'error', $message.' '.implode(' ', array_slice($errors, 0, 20)));

            return $this->result(false, 0, 0, 0, 0, 0, $errors, $message);
        }

        return $this->save($actor, $fileName, $items, $replace, $parsed['dates']);
    }

    /**
     * Импорт файла-списка: одна строка = одно занятие.
     *
     * @param  array{header: array, data: array}  $rows
     */
    private function importList(User $actor, string $fileName, array $rows, bool $replace): array
    {
        $columnMap = $this->mapColumns($rows['header']);
        $missing = array_values(array_diff(self::REQUIRED_COLUMNS, array_keys($columnMap)));

        if (! empty($missing)) {
            $names = ['date' => 'Дата', 'pair_number' => 'Номер пары', 'subject' => 'Предмет', 'teacher' => 'Преподаватель', 'group' => 'Группа'];
            $missingNames = implode(', ', array_map(fn ($c) => $names[$c] ?? $c, $missing));
            $message = 'Не найдены обязательные колонки: '.$missingNames.'. Ожидаются: Дата, Номер пары, Предмет, Преподаватель, Кабинет, Группа.';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        $groupsByName = Group::query()->get()->keyBy(fn (Group $g) => mb_strtolower(trim($g->name)));
        $errors = [];
        $parsed = [];
        $seenKeys = [];
        $teacherSlots = [];
        $roomSlots = [];

        foreach ($rows['data'] as $index => $rawRow) {
            $excelRow = $index + 2; // заголовок — строка 1

            if ($this->isEmptyRow($rawRow)) {
                continue;
            }

            $row = $this->normalizeRow($rawRow, $columnMap);

            $date = $this->parseDate($row['date'] ?? null);
            $pair = $this->parsePair($row['pair_number'] ?? null);
            $subjectName = trim((string) ($row['subject'] ?? ''));
            $teacherName = trim((string) ($row['teacher'] ?? ''));
            $groupName = trim((string) ($row['group'] ?? ''));
            $roomNumber = trim((string) ($row['room'] ?? ''));
            $subgroup = $this->parseSubgroup($row['subgroup'] ?? null);

            if ($date === null) {
                $errors[] = "Строка №{$excelRow}: неверный формат даты «" . ($row['date'] ?? '') . '». Ожидается ДД.ММ.ГГГГ или ГГГГ-ММ-ДД.';
                continue;
            }

            if ($pair === null) {
                $errors[] = "Строка №{$excelRow}: неверный номер пары «" . ($row['pair_number'] ?? '') . '». Укажите число от 1 до 12.';
                continue;
            }

            if ($subjectName === '') {
                $errors[] = "Строка №{$excelRow}: не заполнено обязательное поле «Предмет».";
                continue;
            }

            if ($teacherName === '') {
                $errors[] = "Строка №{$excelRow}: не заполнено обязательное поле «Преподаватель».";
                continue;
            }

            if ($groupName === '') {
                $errors[] = "Строка №{$excelRow}: не заполнено обязательное поле «Группа».";
                continue;
            }

            $group = $groupsByName->get(mb_strtolower($groupName));

            if ($group === null) {
                $errors[] = "Строка №{$excelRow}: группа «{$groupName}» не найдена в системе. Создайте группу заранее.";
                continue;
            }

            if ($subgroup === null) {
                $errors[] = "Строка №{$excelRow}: неверная подгруппа «" . ($row['subgroup'] ?? '') . '». Допустимо 0 (вся группа), 1 или 2.';
                continue;
            }

            $dateString = $date->toDateString();
            $key = $group->id . '|' . $dateString . '|' . $pair . '|' . $subgroup;

            if (isset($seenKeys[$key])) {
                $errors[] = "Строка №{$excelRow}: дубль занятия (группа {$group->name}, {$date->format('d.m.Y')}, пара {$pair}).";
                continue;
            }

            $seenKeys[$key] = true;

            $teacherKey = mb_strtolower($teacherName) . '|' . $dateString . '|' . $pair;

            if (isset($teacherSlots[$teacherKey])) {
                $errors[] = "Строка №{$excelRow}: преподаватель «{$teacherName}» уже занят в эту дату и пару (строка №{$teacherSlots[$teacherKey]}).";
                continue;
            }

            $teacherSlots[$teacherKey] = $excelRow;

            if ($roomNumber !== '') {
                $roomKey = mb_strtolower($roomNumber) . '|' . $dateString . '|' . $pair;

                if (isset($roomSlots[$roomKey])) {
                    $errors[] = "Строка №{$excelRow}: кабинет «{$roomNumber}» уже занят в эту дату и пару (строка №{$roomSlots[$roomKey]}).";
                    continue;
                }

                $roomSlots[$roomKey] = $excelRow;
            }

            $parsed[] = [
                'excel_row' => $excelRow,
                'group_id' => $group->id,
                'group_name' => $group->name,
                'date' => $dateString,
                'pair_number' => $pair,
                'subject_name' => $subjectName,
                'teacher_name' => $teacherName,
                'room_number' => $roomNumber !== '' ? $roomNumber : null,
                'subgroup' => $subgroup,
            ];
        }

        if (! empty($errors)) {
            $message = 'Обнаружены ошибки в файле. Исправьте строки и повторите загрузку. ' . implode(' ', $errors);
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, $errors, $message);
        }

        if (empty($parsed)) {
            $message = 'В файле нет строк с данными.';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        return $this->save($actor, $fileName, $parsed, $replace, null);
    }

    /**
     * Записать разобранные занятия в базу.
     *
     * @param  array<int, array<string, mixed>>  $items  разобранные занятия
     * @param  bool  $replace  удалять ли занятия на даты из файла, которых в файле нет
     * @param  array<int, string>|null  $dates  даты из файла (Y-m-d); null — вычислить из $items
     */
    private function save(User $actor, string $fileName, array $items, bool $replace, ?array $dates): array
    {
        if ($items === []) {
            $message = 'В файле нет строк с данными.';
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, [$message], $message);
        }

        // Проверка конфликтов с уже существующими занятиями (кроме обновляемых по ключу).
        $conflictErrors = $this->checkDbConflicts($items);

        if (! empty($conflictErrors)) {
            $message = 'Обнаружены конфликты с текущим расписанием. '.implode(' ', $conflictErrors);
            $this->logImport($actor, $fileName, 'error', $message);

            return $this->result(false, 0, 0, 0, 0, 0, $conflictErrors, $message);
        }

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

                $lesson->fill(
                    [
                        'subject_id' => $subject->id,
                        'teacher_id' => $teacher->id,
                        'room_id' => $roomId,
                        'source' => 'excel_import',
                        'updated_by' => $actor->id,
                    ]
                )->save();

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

        $groupsCount = count($groupIdsInFile);
        $message = "Файл {$fileName} успешно импортирован. Загружено ".($created + $updated)
            ." занятий для {$groupsCount} учебных групп (новых: {$created}, обновлено: {$updated}).";

        if ($replace) {
            $message .= " Удалено устаревших занятий: {$removed}.";
        }

        $message .= " Назначено постоянных кабинетов: {$permanentRooms}. Требуют ежедневного назначения: {$needAssignment}.";

        $this->logImport($actor, $fileName, 'success', $message);

        return $this->result(true, $created, $updated, $permanentRooms, $needAssignment, $groupsCount, [], $message, $removed);
    }

    /**
     * Прочитать строки файла: ['header' => [...], 'data' => [[...], ...]]
     */
    private function readRows(UploadedFile $file, string $extension): array
    {
        if ($extension === 'csv') {
            return $this->readCsv($file);
        }

        return $this->readExcel($file);
    }

    private function readCsv(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new \RuntimeException('Не удалось открыть CSV-файл.');
        }

        // Определяем разделитель по первой строке: запятая или точка с запятой
        // (в русской локали Excel по умолчанию сохраняет CSV через «;»).
        $firstLine = fgets($handle);
        $delimiter = $firstLine !== false && substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $rows[] = $row;
        }

        fclose($handle);

        if (empty($rows)) {
            return ['header' => [], 'data' => []];
        }

        $header = array_map(fn ($c) => $this->cleanCell($c), $rows[0]);
        // Убираем BOM из первой колонки
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }

        $data = array_slice($rows, 1);

        return ['header' => $header, 'data' => $data];
    }

    /**
     * Прочитать .xlsx без внешних библиотек.
     *
     * .xlsx — это ZIP с XML внутри, поэтому хватает расширений zip и dom.
     * Раньше здесь требовался phpoffice/phpspreadsheet, из-за чего импорт
     * Excel не работал ни у кого, пока пакет не установлен.
     */
    private function readExcel(UploadedFile $file): array
    {
        $values = XlsxReader::read($file->getRealPath());

        if (empty($values)) {
            return ['header' => [], 'data' => []];
        }

        $header = array_map(fn ($c) => $this->cleanCell($c), $values[0]);
        $data = array_slice($values, 1);

        return ['header' => $header, 'data' => $data];
    }

    private function mapColumns(array $header): array
    {
        $map = [];

        foreach ($header as $index => $title) {
            $normalized = $this->normalizeHeader((string) $title);

            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (in_array($normalized, $aliases, true) && ! isset($map[$field])) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        return $map;
    }

    private function normalizeRow(array $rawRow, array $columnMap): array
    {
        $row = [];

        foreach ($columnMap as $field => $index) {
            $row[$field] = $rawRow[$index] ?? null;
        }

        return $row;
    }

    private function isEmptyRow(array $rawRow): bool
    {
        foreach ($rawRow as $cell) {
            if ($cell !== null && trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        // Excel-сериал: количество дней с 30.12.1899 (учитывает «високосную» ошибку 1900 года).
        if (is_numeric($value) && (float) $value > 30000 && (float) $value < 60000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $value)->startOfDay();
        }

        $string = trim((string) $value);

        // Отбрасываем время, если оно пришло вместе с датой.
        $string = preg_replace('/\s+\d{1,2}:\d{2}(:\d{2})?$/', '', $string);

        // Приводим разделители к точке: 03/12/2026 и 03-12-2026 → 03.12.2026
        $normalized = preg_replace('#^([0-9]{1,2})[./-]([0-9]{1,2})[./-]([0-9]{2}|[0-9]{4})$#', '$1.$2.$3', $string);

        if ($normalized !== null && preg_match('#^(\d{1,2})\.(\d{1,2})\.(\d{2}|\d{4})$#', $normalized, $m)) {
            $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            $year = strlen($m[3]) === 2 ? '20' . $m[3] : $m[3];

            $padded = "{$day}.{$month}.{$year}";

            if (Carbon::hasFormat($padded, 'd.m.Y')) {
                return Carbon::createFromFormat('d.m.Y', $padded)->startOfDay();
            }

            return null;
        }

        // ISO-формат ГГГГ-ММ-ДД.
        if (Carbon::hasFormat($string, 'Y-m-d')) {
            return Carbon::createFromFormat('Y-m-d', $string)->startOfDay();
        }

        // Последняя попытка — стандартный парсер Carbon.
        try {
            return Carbon::parse($string)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parsePair(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $string = trim((string) $value);
        // Допускаем «1 пара», «№1» и т.п.
        if (preg_match('/(\d+)/', $string, $matches)) {
            $pair = (int) $matches[1];

            return ($pair >= 1 && $pair <= 12) ? $pair : null;
        }

        return null;
    }

    private function parseSubgroup(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return 0;
        }

        $string = trim((string) $value);

        if (preg_match('/(\d+)/', $string, $matches)) {
            $subgroup = (int) $matches[1];

            return in_array($subgroup, [0, 1, 2], true) ? $subgroup : null;
        }

        return null;
    }

    private function checkDbConflicts(array $parsed): array
    {
        $errors = [];
        $existingKeys = [];

        foreach (ScheduleLesson::query()->get(['id', 'group_id', 'date', 'pair_number', 'subgroup', 'teacher_id', 'room_id']) as $lesson) {
            $date = $lesson->date instanceof \DateTimeInterface ? $lesson->date->format('Y-m-d') : (string) $lesson->date;
            $existingKeys[$lesson->group_id . '|' . $date . '|' . $lesson->pair_number . '|' . $lesson->subgroup] = $lesson;
        }

        $teachersByName = Teacher::query()->get()->keyBy(fn (Teacher $t) => mb_strtolower(trim($t->full_name)));
        $roomsByNumber = Room::query()->get()->keyBy(fn (Room $r) => mb_strtolower(trim($r->number)));

        foreach ($parsed as $item) {
            $key = $item['group_id'] . '|' . $item['date'] . '|' . $item['pair_number'] . '|' . $item['subgroup'];
            $existing = $existingKeys[$key] ?? null;

            // Если занятие с таким ключом уже есть — это обновление, конфликты проверяем без него.
            $teacher = $teachersByName->get(mb_strtolower($item['teacher_name']));
            $teacherId = $teacher?->id;

            if ($teacherId !== null) {
                $busy = ScheduleLesson::query()
                    ->where('teacher_id', $teacherId)
                    ->whereDate('date', $item['date'])
                    ->where('pair_number', $item['pair_number'])
                    ->when($existing !== null, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->exists();

                if ($busy) {
                    $errors[] = "Строка №{$item['excel_row']}: преподаватель «{$item['teacher_name']}» уже занят в эту дату и пару.";
                }
            }

            if ($item['room_number'] !== null) {
                $room = $roomsByNumber->get(mb_strtolower($item['room_number']));

                if ($room !== null) {
                    $busy = ScheduleLesson::query()
                        ->where('room_id', $room->id)
                        ->whereDate('date', $item['date'])
                        ->where('pair_number', $item['pair_number'])
                        ->when($existing !== null, fn ($q) => $q->where('id', '!=', $existing->id))
                        ->exists();

                    if ($busy) {
                        $errors[] = "Строка №{$item['excel_row']}: кабинет «{$item['room_number']}» уже занят в эту дату и пару.";
                    }
                }
            }
        }

        return $errors;
    }

    private function normalizeHeader(string $title): string
    {
        $title = mb_strtolower(trim($title));
        $title = preg_replace('/\s+/', ' ', $title);

        return $title;
    }

    private function cleanCell(mixed $cell): string
    {
        if ($cell === null) {
            return '';
        }

        return trim((string) $cell);
    }

    private function logImport(User $actor, string $fileName, string $status, string $message): void
    {
        ScheduleImport::create([
            'group_id' => null,
            'uploaded_by' => $actor->id,
            'file_name' => $fileName,
            'status' => $status,
            'message' => mb_substr($message, 0, 5000),
            'imported_at' => now(),
        ]);
    }

    /**
     * Отделение и рота по умолчанию — для групп, созданных при импорте.
     *
     * study_groups.company_id обязателен (NOT NULL), поэтому перед созданием
     * группы нужна хотя бы одна рота. Если справочники пусты — создаём.
     */
    private function defaultCompanyId(): int
    {
        $departmentId = DB::table('departments')->orderBy('id')->value('id');

        if ($departmentId === null) {
            $departmentId = DB::table('departments')->insertGetId([
                'name' => 'Учебное отделение',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $companyId = DB::table('companies')
            ->where('department_id', $departmentId)
            ->orderBy('id')
            ->value('id');

        if ($companyId === null) {
            $companyId = DB::table('companies')->insertGetId([
                'department_id' => $departmentId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return (int) $companyId;
    }

    /**
     * Курс из названия группы: «11 ММ» -> 1, «31 ИСП» -> 3.
     *
     * Группы постоянны, меняется только состав: первая цифра — курс.
     * Если название не по шаблону — курс не заполняем.
     */
    public static function courseFromName(string $name): ?int
    {
        if (! preg_match('#^\s*([1-6])\d#u', trim($name), $match)) {
            return null;
        }

        return (int) $match[1];
    }

    private function result(bool $success, int $created, int $updated, int $permanentRooms, int $needAssignment, int $groupsCount, array $errors, string $message, int $removed = 0): array
    {
        return [
            'success' => $success,
            'created' => $created,
            'updated' => $updated,
            'removed' => $removed,
            'permanent_rooms' => $permanentRooms,
            'need_assignment' => $needAssignment,
            'groups_count' => $groupsCount,
            'errors' => $errors,
            'message' => $message,
        ];
    }
}
