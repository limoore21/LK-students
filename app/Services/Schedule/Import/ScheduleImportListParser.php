<?php

namespace App\Services\Schedule\Import;

use App\Models\Group;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Разбор файла-списка: одна строка = одно занятие.
 *
 * Возвращает разобранные занятия и список ошибок по строкам.
 * В базу ничего не пишет.
 */
class ScheduleImportListParser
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
     * @param  array{header: array, data: array}  $rows
     * @param  Collection<string, Group>  $groupsByName  группы, ключ — имя в нижнем регистре
     * @return array{items: array<int, array<string, mixed>>, errors: array<int, string>, fatal: bool}
     */
    public function parse(array $rows, Collection $groupsByName): array
    {
        $columnMap = $this->mapColumns($rows['header']);
        $missing = array_values(array_diff(self::REQUIRED_COLUMNS, array_keys($columnMap)));

        if (! empty($missing)) {
            $names = [
                'date' => 'Дата',
                'pair_number' => 'Номер пары',
                'subject' => 'Предмет',
                'teacher' => 'Преподаватель',
                'group' => 'Группа',
            ];
            $missingNames = implode(', ', array_map(fn ($c) => $names[$c] ?? $c, $missing));
            $message = 'Не найдены обязательные колонки: '.$missingNames
                .'. Ожидаются: Дата, Номер пары, Предмет, Преподаватель, Кабинет, Группа.';

            return ['items' => [], 'errors' => [$message], 'fatal' => true];
        }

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

        return ['items' => $parsed, 'errors' => $errors, 'fatal' => false];
    }

    /**
     * @return array<string, int> поле => индекс колонки
     */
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

    private function normalizeHeader(string $title): string
    {
        $title = mb_strtolower(trim($title));

        return preg_replace('/\s+/', ' ', $title);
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
}
