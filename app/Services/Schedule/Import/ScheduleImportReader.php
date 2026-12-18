<?php

namespace App\Services\Schedule\Import;

use App\Support\XlsxReader;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

/**
 * Чтение загруженного файла расписания в строки: ['header' => [...], 'data' => [[...], ...]].
 */
class ScheduleImportReader
{
    private const MAX_UPLOAD_SIZE_BYTES = 10 * 1024 * 1024;

    private const MAX_ARCHIVE_ENTRIES = 512;

    private const MAX_XLSX_XML_BYTES = 8 * 1024 * 1024;

    public function read(UploadedFile $file, string $extension): array
    {
        $size = $file->getSize();

        if ($size === false || $size > self::MAX_UPLOAD_SIZE_BYTES) {
            throw new RuntimeException('Файл слишком большой (максимум 10 МБ).');
        }

        return match ($extension) {
            'csv' => $this->readCsv($file),
            'xlsx' => $this->readExcel($file),
            default => throw new RuntimeException('Поддерживаются только файлы .xlsx и .csv.'),
        };
    }

    private function readCsv(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('Не удалось открыть CSV-файл.');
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

        $header = array_map(fn ($c) => trim((string) $c), $rows[0]);
        // Убираем BOM из первой колонки
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }

        $data = array_slice($rows, 1);

        return ['header' => $header, 'data' => $data];
    }

    /**
     * Проверить ZIP-контейнер до распаковки XML в память.
     * XLSX ограничен по размеру загрузки, количеству записей и размеру XML,
     * который реально читает парсер.
     */
    private function assertSafeXlsxArchive(string $path): void
    {
        // XlsxReader выдаст понятную ошибку, если расширение zip отсутствует.
        if (! class_exists(ZipArchive::class)) {
            return;
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Файл с расширением .xlsx не является корректным Excel-архивом.');
        }

        try {
            if ($zip->numFiles > self::MAX_ARCHIVE_ENTRIES) {
                throw new RuntimeException('В Excel-файле слишком много элементов.');
            }

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);

                if ($entry === false) {
                    throw new RuntimeException('Не удалось проверить содержимое Excel-файла.');
                }

                $name = strtolower((string) ($entry['name'] ?? ''));
                $readsAsXml = str_starts_with($name, 'xl/')
                    && (str_ends_with($name, '.xml') || str_ends_with($name, '.rels'));

                if ($readsAsXml && (int) ($entry['size'] ?? 0) > self::MAX_XLSX_XML_BYTES) {
                    throw new RuntimeException('XML-данные в Excel-файле превышают допустимый размер.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * Прочитать .xlsx без внешних библиотек.
     *
     * .xlsx — это ZIP с XML внутри, поэтому достаточно расширения zip.
     * Раньше здесь требовался phpoffice/phpspreadsheet, из-за чего импорт
     * Excel не работал ни у кого, пока пакет не установлен.
     */
    private function readExcel(UploadedFile $file): array
    {
        $path = $file->getRealPath();

        if ($path === false) {
            throw new RuntimeException('Не удалось получить путь к загруженному файлу.');
        }

        $this->assertSafeXlsxArchive($path);
        $values = XlsxReader::read($path);

        if (empty($values)) {
            return ['header' => [], 'data' => []];
        }

        $header = array_map(fn ($c) => trim((string) $c), $values[0]);
        $data = array_slice($values, 1);

        return ['header' => $header, 'data' => $data];
    }
}
