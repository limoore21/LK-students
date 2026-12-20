<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Чтение файлов .xlsx без внешних библиотек.
 *
 * .xlsx — это ZIP-архив с XML внутри. Для чтения нужно только расширение zip
 * (zip и dom есть в стандартной сборке PHP для Windows, PhpSpreadsheet не нужен).
 *
 * Почему разбор на регулярных выражениях, а не DOM: файл листа Excel
 * устроен регулярно и просто, а так код можно проверить тестами
 * без установленного расширения dom. Для расписаний этого достаточно.
 */
class XlsxReader
{
    /** Дата, от которой Excel считает дни (с учётом високосного бага 1900 года). */
    private const EXCEL_EPOCH = '1899-12-30';

    /**
     * Прочитать первый лист файла .xlsx.
     *
     * @return array<int, array<int, string>>  Строки; значения приведены к строкам.
     *
     * @throws RuntimeException  Если файл повреждён или это не .xlsx.
     */
    public static function read(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(
                'Для чтения Excel нужно расширение PHP: zip. Включите его в php.ini (extension=zip).'
            );
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Не удалось открыть файл Excel. Возможно, он повреждён.');
        }

        try {
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            $sheetPath = self::firstSheetPath($zip) ?? 'xl/worksheets/sheet1.xml';
            $sheetXml = $zip->getFromName($sheetPath);
        } finally {
            $zip->close();
        }

        if ($sheetXml === false) {
            throw new RuntimeException('В файле Excel не найден ни один лист.');
        }

        $shared = $sharedXml === false ? [] : self::parseSharedStrings($sharedXml);
        $rows = self::parseSheet($sheetXml, $shared);

        if ($rows === []) {
            throw new RuntimeException('В файле Excel не найдено данных на первом листе.');
        }

        return $rows;
    }

    /**
     * Найти путь к XML первого листа по workbook.xml и списку связей.
     */
    private static function firstSheetPath(ZipArchive $zip): ?string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbook === false || $rels === false) {
            return null;
        }

        if (! preg_match('#<sheet\b[^>]*\br:id="([^"]+)"#u', $workbook, $m)) {
            return null;
        }

        $sheetId = $m[1];

        $pattern = '#<Relationship\b(?=[^>]*\bId="'.preg_quote($sheetId, '#').'")(?=[^>]*\bTarget="([^"]+)")#u';

        if (! preg_match($pattern, $rels, $target)) {
            return null;
        }

        $path = ltrim($target[1], '/');

        return str_starts_with($path, 'xl/') ? $path : 'xl/'.$path;
    }

    /**
     * Разобрать xl/sharedStrings.xml в список строк.
     *
     * @return array<int, string>
     */
    public static function parseSharedStrings(string $xml): array
    {
        // Каждый <si> — одна строка. Внутри может быть <t> или несколько <r><t>.
        preg_match_all('#<si>(.*?)</si>#su', $xml, $items);

        $strings = [];

        foreach ($items[1] as $item) {
            // Убираем блоки фонетической подсказки <rPh>, иначе текст дублируется.
            $item = preg_replace('#<rPh\b.*?</rPh>#su', '', $item) ?? $item;

            preg_match_all('#<t\b[^>]*>(.*?)</t>#su', $item, $texts);

            $strings[] = html_entity_decode(implode('', $texts[1]), ENT_QUOTES | ENT_XML1, 'UTF-8');
        }

        return $strings;
    }

    /**
     * Разобрать XML листа в двумерный массив.
     *
     * @param  array<int, string>  $sharedStrings
     * @return array<int, array<int, string>>
     */
    public static function parseSheet(string $xml, array $sharedStrings = []): array
    {
        preg_match_all('#<row\b[^>]*>(.*?)</row>#su', $xml, $rowMatches);

        $rows = [];

        foreach ($rowMatches[1] as $rowXml) {
            preg_match_all(
                '#<c\b([^>]*?)(?:/>|>(.*?)</c>)#su',
                $rowXml,
                $cellMatches,
                PREG_SET_ORDER
            );

            $values = [];

            foreach ($cellMatches as $cell) {
                $attributes = $cell[1];
                $inner = $cell[2] ?? '';

                if (! preg_match('#\br="([A-Z]+[0-9]+)"#u', $attributes, $ref)) {
                    continue;
                }

                $columnIndex = self::columnIndex($ref[1]);

                if ($columnIndex === null) {
                    continue;
                }

                if (! preg_match('#\bt="([^"]+)"#u', $attributes, $typeMatch)) {
                    $type = 'n';
                } else {
                    $type = $typeMatch[1];
                }

                $values[$columnIndex] = self::cellValue($inner, $type, $sharedStrings);
            }

            if ($values === []) {
                continue;
            }

            // Пустые ячейки заполняем явно, иначе значения съедут влево.
            ksort($values);
            $lastColumn = max(array_keys($values));
            $normalized = [];

            for ($i = 0; $i <= $lastColumn; $i++) {
                $normalized[] = $values[$i] ?? '';
            }

            $rows[] = $normalized;
        }

        return $rows;
    }

    /**
     * Преобразовать ссылку вида "AB12" в индекс столбца (0-based).
     */
    public static function columnIndex(string $cellRef): ?int
    {
        if (! preg_match('#^([A-Z]+)#u', strtoupper($cellRef), $match)) {
            return null;
        }

        $index = 0;

        foreach (str_split($match[1]) as $letter) {
            $index = $index * 26 + (ord($letter) - ord('A') + 1);
        }

        return $index - 1;
    }

    /**
     * Значение ячейки по её типу.
     *
     * @param  array<int, string>  $sharedStrings
     */
    private static function cellValue(string $inner, string $type, array $sharedStrings): string
    {
        // Формула: <f>...</f><v>результат</v> — берём результат.
        $hasValue = preg_match('#<v\b[^>]*>(.*?)</v>#su', $inner, $valueMatch);
        $raw = $hasValue ? $valueMatch[1] : '';

        // Встроенный текст (t="inlineStr") хранится в <is><t>.
        if ($raw === '' || $type === 'inlineStr') {
            if (preg_match('#<t\b[^>]*>(.*?)</t>#su', $inner, $textMatch)) {
                return html_entity_decode($textMatch[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }

        if ($raw === '') {
            return '';
        }

        return match ($type) {
            's' => $sharedStrings[(int) $raw] ?? '',
            'str', 'inlineStr' => html_entity_decode($raw, ENT_QUOTES | ENT_XML1, 'UTF-8'),
            'b' => $raw === '1' ? '1' : '0',
            'e' => '', // ошибка Excel -> пусто
            default => self::numberToText($raw),
        };
    }

    /**
     * Числовое значение: целые без «.0», даты — в «ДД.ММ.ГГГГ».
     *
     * Excel не помечает даты в самом листе — признак лежит в styles.xml.
     * Поэтому определяем дату по величине: диапазон 2000–2100 годов
     * (36526–73415). Номер пары (1–12) сюда не попадает.
     */
    private static function numberToText(string $raw): string
    {
        if (! is_numeric($raw)) {
            return html_entity_decode($raw, ENT_QUOTES | ENT_XML1, 'UTF-8');
        }

        $number = (float) $raw;

        if ($number >= 32874 && $number <= 73415) {
            $date = self::excelDate($number);

            if ($date !== null) {
                return $date;
            }
        }

        if ($number == (int) $number) {
            return (string) (int) $number;
        }

        return $raw;
    }

    /**
     * Число Excel (дни от 30.12.1899) -> дата «ДД.ММ.ГГГГ».
     */
    public static function excelDate(float $serial): ?string
    {
        if ($serial < 1) {
            return null;
        }

        $timestamp = strtotime(self::EXCEL_EPOCH.' +'.(int) floor($serial).' days');

        return $timestamp === false ? null : date('d.m.Y', $timestamp);
    }
}
