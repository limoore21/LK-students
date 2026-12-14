<?php

namespace App\Services\Schedule\Import;

use App\Support\XlsxReader;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Чтение загруженного файла расписания в строки: ['header' => [...], 'data' => [[...], ...]].
 */
class ScheduleImportReader
{
    public function read(UploadedFile $file, string $extension): array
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
     * Прочитать .xlsx без внешних библиотек.
     *
     * .xlsx — это ZIP с XML внутри, поэтому достаточно расширения zip.
     * Раньше здесь требовался phpoffice/phpspreadsheet, из-за чего импорт
     * Excel не работал ни у кого, пока пакет не установлен.
     */
    private function readExcel(UploadedFile $file): array
    {
        $values = XlsxReader::read($file->getRealPath());

        if (empty($values)) {
            return ['header' => [], 'data' => []];
        }

        $header = array_map(fn ($c) => trim((string) $c), $values[0]);
        $data = array_slice($values, 1);

        return ['header' => $header, 'data' => $data];
    }
}
