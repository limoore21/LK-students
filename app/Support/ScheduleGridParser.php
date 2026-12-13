<?php

namespace App\Support;

/**
 * Разбор «сетки» расписания.
 *
 * Реальные файлы учебной части устроены не списком, а таблицей:
 *
 *      День        | Урок          | 21 ИСП        | 22 ММ | ...
 *      Пн 09.11.26 | 1 пара        | Математика ...| ...   |
 *      (пусто)     | 2 пара        | История ...   | ...   |
 *
 * Класс превращает такую таблицу в плоский список занятий.
 * Он намеренно не зависит ни от Laravel, ни от Carbon, ни от mbstring —
 * чтобы его можно было проверять отдельно от приложения.
 */
class ScheduleGridParser
{
    /**
     * Названия видов занятий, которые в ячейке стоят между предметом и кабинетом.
     * Список намеренно широкий: в разных файлах пишут по-разному.
     */
    private const KIND_PATTERN = '(?:Лекции|Лекция|Практическ\S*|Практичес\S*|Лабораторн\S*|Лаборатор\S*'
        .'|Индивидуальн\S*|Индивидуа\S*|Консультац\S*|Экзамен\S*|Зач[её]т\S*)';

    /**
     * Кабинет: «№319Б», «№102Л/1», «б/к14», «Б/К», реже — просто «102Ж».
     * Разделитель шаблона — «#», чтобы не экранировать косые черты в «б/к».
     */
    private const ROOM_PATTERN = '(?:№\s?\d+[\p{L}\d]*(?:/\d+)?|[Бб][/\\\\][Кк]\s?\d*'
        .'|(?<![\p{L}\d])\d{2,4}[\p{L}]?(?:/\d+)?(?![\p{L}\d]))';

    /**
     * Похож ли набор строк на «сетку»: во втором столбце должны идти «1 пара», «2 пара».
     */
    public static function looksLikeGrid(array $rows): bool
    {
        $header = $rows[0] ?? [];

        // В сетке всегда есть минимум два столбца (день и урок) плюс столбец группы.
        if (count($header) < 3) {
            return false;
        }

        // Первый столбец подписан «День»/«Дата», второй — «Урок»/«Пара».
        // Это и есть надёжный признак: в плоском списке второй столбец — не название.
        $first = self::normalizeHeader((string) ($header[0] ?? ''));
        $second = self::normalizeHeader((string) ($header[1] ?? ''));

        // ВАЖНО: «Номер пары» — заголовок ПЛОСКОГО списка, его здесь быть не должно.
        $dayHeader = in_array($first, ['день', 'дата', 'date', 'day'], true);
        $lessonHeader = in_array($second, ['урок', 'lesson'], true);

        if ($dayHeader && $lessonHeader) {
            return true;
        }

        // Если шапка названа иначе, смотрим на данные: должен встретиться
        // хотя бы один номер пары вида «1 пара» во втором столбце.
        foreach (array_slice($rows, 1) as $row) {
            if (isset($row[1]) && preg_match('/^\s*\d+\s*пара/iu', (string) $row[1])) {
                return true;
            }
        }

        return false;
    }

    private static function normalizeHeader(string $title): string
    {
        $title = trim($title);

        if (function_exists('mb_strtolower')) {
            return mb_strtolower($title);
        }

        return strtolower($title);
    }

    /**
     * Названия групп из заголовка: все столбцы, начиная с третьего.
     *
     * @return array<int, string> индекс столбца => название группы
     */
    public static function groupColumns(array $header): array
    {
        $groups = [];

        foreach ($header as $index => $title) {
            if ($index < 2) {
                continue;
            }

            $name = trim(preg_replace('/\s+/u', ' ', (string) $title));

            if ($name !== '') {
                $groups[$index] = $name;
            }
        }

        return $groups;
    }

    /**
     * Разобрать сетку в список занятий.
     *
     * @return array{
     *     lessons: array<int, array{date: string, pair_number: int, subject: string, teacher: string, room: ?string, group: string, subgroup: int, row: int}>,
     *     errors: array<int, string>,
     *     groups: array<int, string>,
     *     dates: array<int, string>
     * }
     */
    public static function parse(array $rows): array
    {
        $header = $rows[0] ?? [];
        $groupColumns = self::groupColumns($header);

        $lessons = [];
        $errors = [];
        $groups = [];
        $dates = [];

        $currentDate = null;
        $currentDayLabel = '';

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 0) {
                continue; // заголовок
            }

            $rowNumber = $rowIndex + 1;

            // Столбец «День»: заполнен только в первой строке дня, остальные пустые.
            $dayCell = trim((string) ($row[0] ?? ''));

            if ($dayCell !== '') {
                $parsedDate = self::parseDate($dayCell);

                if ($parsedDate !== null) {
                    $currentDate = $parsedDate;
                    $currentDayLabel = $dayCell;
                } else {
                    // «Расшифровка» и подобные служебные строки — дальше данных нет.
                    $currentDate = null;
                }
            }

            // Столбец «Урок»: «1 пара», «2 пара понедельник» и т.п.
            $lessonCell = trim((string) ($row[1] ?? ''));

            if (! preg_match('/^\s*(\d+)\s*пара/iu', $lessonCell, $pairMatch)) {
                continue;
            }

            if ($currentDate === null) {
                continue;
            }

            $pair = (int) $pairMatch[1];

            foreach ($groupColumns as $columnIndex => $groupName) {
                $cell = trim((string) ($row[$columnIndex] ?? ''));

                if ($cell === '') {
                    continue;
                }

                // В одной ячейке может лежать два занятия — это подгруппы.
                $segments = self::splitSegments($cell);

                foreach ($segments as $segmentIndex => $segment) {
                    $parsed = self::parseEntry($segment);

                    if ($parsed === null) {
                        $errors[] = sprintf(
                            'Строка №%d, %s, пара %d: не удалось разобрать «%s». Нужен формат «Предмет Вид Кабинет Фамилия И. О.».',
                            $rowNumber,
                            $groupName,
                            $pair,
                            self::shorten($segment)
                        );

                        continue;
                    }

                    [$subject, $room, $teacher] = $parsed;

                    $lessons[] = [
                        'date' => $currentDate,
                        'pair_number' => $pair,
                        'subject' => $subject,
                        'teacher' => $teacher,
                        'room' => $room,
                        'group' => $groupName,
                        'subgroup' => count($segments) === 1 ? 0 : $segmentIndex + 1,
                        'row' => $rowNumber,
                    ];

                    $groups[$groupName] = $groupName;
                    $dates[$currentDate] = $currentDate;
                }
            }
        }

        return [
            'lessons' => $lessons,
            'errors' => $errors,
            'groups' => array_values($groups),
            'dates' => array_values($dates),
        ];
    }

    /**
     * Разделить содержимое ячейки на отдельные занятия.
     * В файлах, выгруженных из Excel, они разделены переводом строки.
     *
     * @return array<int, string>
     */
    public static function splitSegments(string $cell): array
    {
        $parts = preg_split('/[\r\n]+/u', $cell);

        if ($parts === false) {
            return [$cell];
        }

        $parts = array_values(array_filter(
            array_map(fn ($part) => trim(preg_replace('/\s+/u', ' ', $part)), $parts),
            fn ($part) => $part !== ''
        ));

        return $parts === [] ? [$cell] : $parts;
    }

    /**
     * Разобрать одну запись «Предмет Вид Кабинет Фамилия И. О.».
     *
     * @return array{0: string, 1: ?string, 2: string}|null [предмет, кабинет, преподаватель]
     */
    public static function parseEntry(string $text): ?array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        if ($text === '') {
            return null;
        }

        $room = null;
        $subjectPart = $text;
        $teacher = '';

        // Кабинет ищем как последнее совпадение: в названии предмета тоже бывают цифры
        // («МДК 02.01»), поэтому «последнее» надёжнее, чем «первое».
        if (preg_match_all('#'.self::ROOM_PATTERN.'#u', $text, $matches, PREG_OFFSET_CAPTURE) && $matches[0] !== []) {
            [$roomText, $offset] = end($matches[0]);

            $subjectPart = substr($text, 0, $offset);
            $teacher = substr($text, $offset + strlen($roomText));

            $roomText = trim(preg_replace('/\s+/u', ' ', $roomText));

            // «Б/К», «б\к7» — это не кабинет, а «без конкретного кабинета».
            if (! preg_match('#^[Бб][/\\\\][Кк]#u', $roomText)) {
                $room = trim(preg_replace('/^№\s?/u', '', $roomText));
            }
        }

        // Отрезаем вид занятия в конце названия предмета.
        $subject = $subjectPart;

        while (true) {
            $stripped = preg_replace('#\s+'.self::KIND_PATTERN.'\s*$#iu', '', $subject);

            if ($stripped === null || $stripped === $subject) {
                break;
            }

            $subject = $stripped;
        }

        $subject = trim(preg_replace('/\s+/u', ' ', $subject));
        $teacher = trim(preg_replace('/\s+/u', ' ', $teacher));

        if ($subject === '' || $teacher === '') {
            return null;
        }

        return [$subject, $room, $teacher];
    }

    /**
     * Вытащить дату из подписи дня: «Пн 09.11.26», «Понедельник 09.11.2026».
     */
    public static function parseDate(string $text): ?string
    {
        if (! preg_match('/(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{2,4})/u', $text, $m)) {
            return null;
        }

        $day = (int) $m[1];
        $month = (int) $m[2];
        $year = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    private static function shorten(string $text, int $limit = 80): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        if (strlen($text) <= $limit) {
            return $text;
        }

        // Обрезаем по границе символа, чтобы не порвать кириллицу.
        $cut = substr($text, 0, $limit);

        return preg_replace('/[\x80-\xBF]+$/u', '', $cut).'…';
    }
}
