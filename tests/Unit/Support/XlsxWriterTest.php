<?php

namespace Tests\Unit\Support;

use App\Support\XlsxReader;
use App\Support\XlsxWriter;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class XlsxWriterTest extends TestCase
{
    /** Прочитать первый лист файла через XlsxReader */
    private function readFirstSheet(string $content): array
    {
        $path = $this->save($content);

        try {
            return XlsxReader::read($path);
        } finally {
            @unlink($path);
        }
    }

    /**
     * Прочитать части файла .xlsx по именам.
     *
     * @param  array<int, string>  $names
     * @return array<string, string>
     */
    private function parts(string $content, array $names): array
    {
        $path = $this->save($content);

        $zip = new ZipArchive();
        $opened = $zip->open($path);
        $parts = [];

        if ($opened === true) {
            foreach ($names as $name) {
                $parts[$name] = (string) $zip->getFromName($name);
            }

            $zip->close();
        }

        @unlink($path);

        $this->assertTrue($opened === true, 'Файл должен открываться как ZIP-архив');

        foreach ($names as $name) {
            $this->assertNotSame('', $parts[$name] ?? '', "В файле нет части {$name}");
        }

        return $parts;
    }

    /** Сохранить содержимое во временный файл и вернуть путь */
    private function save(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx_writer_test_');
        file_put_contents($path, $content);

        return $path;
    }

    public function test_writer_creates_file_readable_by_reader(): void
    {
        $content = XlsxWriter::make([
            [
                'name' => 'Журнал',
                'rows' => [
                    ['Курсант', 'Отметка', 'Пара'],
                    ['Иванов Иван', 'Н', 1],
                    ['Петров Пётр', '', 2],
                ],
            ],
        ]);

        $this->assertStringStartsWith('PK', $content);

        $this->assertSame([
            ['Курсант', 'Отметка', 'Пара'],
            ['Иванов Иван', 'Н', '1'],
            ['Петров Пётр', '', '2'],
        ], $this->readFirstSheet($content));
    }

    public function test_writer_escapes_special_characters(): void
    {
        $text = 'А & Б < 5 > 3 "кавычки" \'апостроф\'';

        $content = XlsxWriter::make([
            [
                'name' => 'Лист',
                'rows' => [['Текст'], [$text], ["Строка\nс переносом"]],
            ],
        ]);

        $rows = $this->readFirstSheet($content);

        $this->assertSame($text, $rows[1][0]);
        $this->assertSame("Строка\nс переносом", $rows[2][0]);
    }

    public function test_writer_supports_many_columns_and_several_sheets(): void
    {
        $row = [];

        for ($i = 0; $i < 30; $i++) {
            $row[] = 'C' . $i;
        }

        $content = XlsxWriter::make([
            ['name' => 'Первый', 'rows' => [['A1']]],
            ['name' => 'Второй', 'rows' => [$row]],
        ]);

        $parts = $this->parts($content, ['xl/sharedStrings.xml', 'xl/worksheets/sheet2.xml']);

        $shared = XlsxReader::parseSharedStrings($parts['xl/sharedStrings.xml']);
        $rows = XlsxReader::parseSheet($parts['xl/worksheets/sheet2.xml'], $shared);

        // 30 столбцов: A — Z, затем AA — AD
        $this->assertCount(30, $rows[0]);
        $this->assertSame('C0', $rows[0][0]);
        $this->assertSame('C25', $rows[0][25]);
        $this->assertSame('C29', $rows[0][29]);
    }

    public function test_writer_freezes_and_highlights_header_rows(): void
    {
        $content = XlsxWriter::make([
            [
                'name' => 'Сводка',
                'rows' => [['Заголовок'], ['Строка'], ['Итого']],
                'widths' => [20],
                'header_rows' => 1,
                'bold_rows' => [2],
            ],
        ]);

        $xml = $this->parts($content, ['xl/worksheets/sheet1.xml'])['xl/worksheets/sheet1.xml'];

        $this->assertStringContainsString('<pane ySplit="1" topLeftCell="A2"', $xml);
        $this->assertStringContainsString('<col min="1" max="1" width="20" customWidth="1"/>', $xml);

        $this->assertMatchesRegularExpression('/<c r="A1"[^>]*\bs="1"/', $xml);
        $this->assertMatchesRegularExpression('/<c r="A2"(?![^>]*\bs=")/', $xml);
        $this->assertMatchesRegularExpression('/<c r="A3"[^>]*\bs="2"/', $xml);
    }

    public function test_writer_cleans_sheet_name(): void
    {
        $content = XlsxWriter::make([
            ['name' => 'Журнал/2026: [ИС-21]', 'rows' => [['A']]],
        ]);

        $workbook = $this->parts($content, ['xl/workbook.xml'])['xl/workbook.xml'];

        $this->assertStringContainsString('name="Журнал2026 ИС-21"', $workbook);
    }
}