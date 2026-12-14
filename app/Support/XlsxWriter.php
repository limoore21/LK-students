<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Запись файлов .xlsx без внешних библиотек.
 *
 * .xlsx — это ZIP-архив с XML внутри, поэтому достаточно расширения zip
 * (того же, что нужно XlsxReader). PhpSpreadsheet не нужен.
 *
 * Пример:
 *   $content = XlsxWriter::make([
 *       [
 *           'name' => 'Журнал',
 *           'rows' => [['Курсант', 'Отметка'], ['Иванов Иван', 'Н']],
 *           'widths' => [30, 12],   // ширина столбцов
 *           'header_rows' => 1,     // сколько верхних строк закрепить и выделить
 *           'bold_rows' => [2],     // номера строк (с нуля), которые нужно выделить жирным
 *       ],
 *   ]);
 */
class XlsxWriter
{
    /** Пространство имён SpreadsheetML */
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /** Пространство имён связей между частями документа */
    private const RELS_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';

    /** Базовый адрес типов связей Office Open XML */
    private const OFFICE_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * Собрать файл .xlsx и вернуть его содержимое.
     *
     * @param  array<int, array{
     *     name: string,
     *     rows: array<int, array<int, string|int|float|null>>,
     *     widths?: array<int, int|float>,
     *     header_rows?: int,
     *     bold_rows?: array<int, int>
     * }>  $sheets
     */
    public static function make(array $sheets): string
    {
        $sheets = array_values($sheets);

        if ($sheets === []) {
            throw new RuntimeException('Для выгрузки нужен хотя бы один лист.');
        }

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(
                'Для выгрузки в Excel нужно расширение PHP: zip. Включите его в php.ini (extension=zip).'
            );
        }

        $sharedIndex = [];    // текст => номер строки в sharedStrings
        $sharedStrings = [];  // список текстов
        $sheetXmls = [];

        foreach ($sheets as $sheet) {
            $sheetXmls[] = self::sheetXml(
                $sheet['rows'] ?? [],
                $sheet['widths'] ?? [],
                (int) ($sheet['header_rows'] ?? 1),
                $sheet['bold_rows'] ?? [],
                $sharedIndex,
                $sharedStrings,
            );
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx_export_');

        if ($path === false) {
            throw new RuntimeException('Не удалось создать временный файл для выгрузки.');
        }

        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            throw new RuntimeException('Не удалось собрать файл Excel.');
        }

        try {
            $add = function (string $name, string $xml) use ($zip): void {
                if ($zip->addFromString($name, $xml) !== true) {
                    throw new RuntimeException('Не удалось записать часть файла Excel: '.$name);
                }
            };

            $add('[Content_Types].xml', self::contentTypesXml(count($sheetXmls)));
            $add('_rels/.rels', self::rootRelsXml());
            $add('xl/workbook.xml', self::workbookXml($sheets));
            $add('xl/_rels/workbook.xml.rels', self::workbookRelsXml(count($sheetXmls)));
            $add('xl/styles.xml', self::stylesXml());
            $add('xl/sharedStrings.xml', self::sharedStringsXml($sharedStrings));

            foreach ($sheetXmls as $number => $xml) {
                $add('xl/worksheets/sheet'.($number + 1).'.xml', $xml);
            }
        } finally {
            $zip->close();
        }

        $content = file_get_contents($path);

        @unlink($path);

        if ($content === false) {
            throw new RuntimeException('Не удалось прочитать собранный файл Excel.');
        }

        return $content;
    }

    /**
     * XML одного листа.
     *
     * @param  array<int, array<int, string|int|float|null>>  $rows
     * @param  array<int, int|float>  $widths
     * @param  array<int, int>  $boldRows
     * @param  array<string, int>  $sharedIndex
     * @param  array<int, string>  $sharedStrings
     */
    private static function sheetXml(
        array $rows,
        array $widths,
        int $headerRows,
        array $boldRows,
        array &$sharedIndex,
        array &$sharedStrings,
    ): string {
        $boldRows = array_flip($boldRows);

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="'.self::NS.'">';

        // Закрепляем верхние строки с заголовками
        if ($headerRows > 0) {
            $xml .= '<sheetViews><sheetView workbookViewId="0">'
                .'<pane ySplit="'.$headerRows.'" topLeftCell="A'.($headerRows + 1).'" activePane="bottomLeft" state="frozen"/>'
                .'</sheetView></sheetViews>';
        }

        if ($widths !== []) {
            $xml .= '<cols>';

            foreach (array_values($widths) as $column => $width) {
                $number = $column + 1;
                $xml .= '<col min="'.$number.'" max="'.$number.'" width="'.$width.'" customWidth="1"/>';
            }

            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';

        foreach (array_values($rows) as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;

            $style = match (true) {
                $rowIndex < $headerRows => ' s="1"',
                isset($boldRows[$rowIndex]) => ' s="2"',
                default => '',
            };

            $cells = '';

            foreach (array_values($row) as $columnIndex => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $ref = self::columnLetter($columnIndex).$rowNumber;

                if (is_int($value) || is_float($value)) {
                    $cells .= '<c r="'.$ref.'"'.$style.'><v>'.$value.'</v></c>';

                    continue;
                }

                $text = self::cleanText((string) $value);

                if ($text === '') {
                    continue;
                }

                if (! isset($sharedIndex[$text])) {
                    $sharedIndex[$text] = count($sharedStrings);
                    $sharedStrings[] = $text;
                }

                $cells .= '<c r="'.$ref.'"'.$style.' t="s"><v>'.$sharedIndex[$text].'</v></c>';
            }

            if ($cells === '') {
                continue;
            }

            $xml .= '<row r="'.$rowNumber.'">'.$cells.'</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    /** Список частей файла и их типов */
    private static function contentTypesXml(int $sheetCount): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>';

        for ($number = 1; $number <= $sheetCount; $number++) {
            $xml .= '<Override PartName="/xl/worksheets/sheet'.$number.'.xml"'
                .' ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $xml.'</Types>';
    }

    /** Связь пакета с книгой */
    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="'.self::RELS_NS.'">'
            .'<Relationship Id="rId1" Type="'.self::OFFICE_REL.'/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * Книга: список листов.
     *
     * @param  array<int, array{name: string}>  $sheets
     */
    private static function workbookXml(array $sheets): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="'.self::NS.'" xmlns:r="'.self::OFFICE_REL.'">'
            .'<sheets>';

        foreach ($sheets as $number => $sheet) {
            $name = self::sheetName((string) ($sheet['name'] ?? ''), $number);
            $xml .= '<sheet name="'.self::escape($name).'" sheetId="'.($number + 1).'" r:id="rId'.($number + 1).'"/>';
        }

        return $xml.'</sheets></workbook>';
    }

    /** Связи книги: листы, стили, общие строки */
    private static function workbookRelsXml(int $sheetCount): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="'.self::RELS_NS.'">';

        for ($number = 1; $number <= $sheetCount; $number++) {
            $xml .= '<Relationship Id="rId'.$number.'" Type="'.self::OFFICE_REL.'/worksheet"'
                .' Target="worksheets/sheet'.$number.'.xml"/>';
        }

        $xml .= '<Relationship Id="rIdStyles" Type="'.self::OFFICE_REL.'/styles" Target="styles.xml"/>';
        $xml .= '<Relationship Id="rIdStrings" Type="'.self::OFFICE_REL.'/sharedStrings" Target="sharedStrings.xml"/>';

        return $xml.'</Relationships>';
    }

    /** Стили: 0 — обычный, 1 — заголовок (жирный на сером), 2 — жирный */
    private static function stylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>
<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE5E7EB"/><bgColor indexed="64"/></patternFill></fill></fills>
<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>
<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML;
    }

    /**
     * Общие строки книги.
     *
     * @param  array<int, string>  $strings
     */
    private static function sharedStringsXml(array $strings): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<sst xmlns="'.self::NS.'" count="'.count($strings).'" uniqueCount="'.count($strings).'">';

        foreach ($strings as $text) {
            $xml .= '<si><t xml:space="preserve">'.self::escape($text).'</t></si>';
        }

        return $xml.'</sst>';
    }

    /** Имя листа: не длиннее 31 символа и без \ / ? * : [ ] */
    private static function sheetName(string $name, int $number): string
    {
        $name = preg_replace('#[\\\\/?*:\[\]]#', '', $name) ?? $name;
        $name = trim($name);

        if ($name === '') {
            $name = 'Лист'.($number + 1);
        }

        return mb_substr($name, 0, 31);
    }

    /** Буквы столбца по его номеру (с нуля): 0 => A, 25 => Z, 26 => AA */
    private static function columnLetter(int $index): string
    {
        $letters = '';

        do {
            $letters = chr(ord('A') + $index % 26).$letters;
            $index = intdiv($index, 26) - 1;
        } while ($index >= 0);

        return $letters;
    }

    /** Убрать управляющие символы, которые нельзя записать в XML */
    private static function cleanText(string $text): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text) ?? $text;
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    }
}