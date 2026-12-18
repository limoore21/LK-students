<?php

namespace App\Exports\JournalGradesAndAttendance;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class JournalMonthlyExport implements FromArray, WithEvents
{
    private const TOTAL_COLS = 6;

    /**
     * @param  array<int, array{name:string, total_lessons:int, total_missed:int, excused:int, unexcused:int}>  $report
     */
    public function __construct(
        private readonly array $report,
        private readonly string $groupName,
        private readonly string $monthName,
    ) {
    }

    public function array(): array
    {
        $rows = [];
        $cadetCount = count($this->report);
        $firstDataRow = 7;
        $lastDataRow = 6 + $cadetCount;

        // Шапка бланка (строки 1–4)
        $rows[] = $this->pad('ФГБОУ ВО «ВГУВТ» / Каспийский институт (филиал)');
        $rows[] = $this->pad('Учет посещаемости');
        $rows[] = $this->pad($this->monthName);
        $rows[] = $this->pad("Группа: {$this->groupName}");

        // Пустая строка (5)
        $rows[] = array_fill(0, self::TOTAL_COLS, null);

        // Заголовки столбцов (6)
        $rows[] = [
            '№ П/П',
            'Ф.И.О. курсанта',
            'Всего занятий',
            'Всего пропущено',
            'По уважительной причине',
            'По неуважительной причине',
        ];

        // Данные
        foreach (array_values($this->report) as $i => $row) {
            $rows[] = [
                $i + 1,
                $row['name'],
                $row['total_lessons'],
                $row['total_missed'],
                $row['excused'],
                $row['unexcused'],
            ];
        }

        // Итого (SUM-формулы)
        $rows[] = [
            'Итого',
            '',
            $cadetCount > 0 ? "=SUM(C{$firstDataRow}:C{$lastDataRow})" : 0,
            $cadetCount > 0 ? "=SUM(D{$firstDataRow}:D{$lastDataRow})" : 0,
            $cadetCount > 0 ? "=SUM(E{$firstDataRow}:E{$lastDataRow})" : 0,
            $cadetCount > 0 ? "=SUM(F{$firstDataRow}:F{$lastDataRow})" : 0,
        ];

        // Пустая строка
        $rows[] = array_fill(0, self::TOTAL_COLS, null);

        // Подписи
        $rows[] = $this->pad('Классный руководитель группы _______________');
        $rows[] = $this->pad('Заведующий отделением эксплуатации и технологий _______________');

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastCol = 'F';
                $cadetCount = count($this->report);
                $headerRow = 6;
                $firstDataRow = 7;
                $lastDataRow = 6 + $cadetCount;
                $totalRow = 7 + $cadetCount;

                // Шапка бланка (1–4)
                for ($r = 1; $r <= 4; $r++) {
                    $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
                    $style = $sheet->getStyle("A{$r}");
                    $style->getFont()->setBold(true)->setSize($r === 1 ? 14 : 12);
                    $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Заголовки столбцов
                $hStyle = $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}");
                $hStyle->getFont()->setBold(true);
                $hStyle->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('D9E2F3');
                $hStyle->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                // Границы таблицы$sheet->getStyle("A{$headerRow}:{$lastCol}{$totalRow}")
             $sheet->getStyle("A{$headerRow}:{$lastCol}{$totalRow}")   
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                // Строка «Итого»
                $totalStyle = $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}");
                $totalStyle->getFont()->setBold(true);
                $totalStyle->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E2EFDA');

                // Центрирование
                if ($cadetCount > 0) {
                    $sheet->getStyle("A{$firstDataRow}:A{$totalRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("C{$firstDataRow}:F{$totalRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Ширина колонок
                $sheet->getColumnDimension('A')->setWidth(8);
                $sheet->getColumnDimension('B')->setWidth(30);
                $sheet->getColumnDimension('C')->setWidth(14);
                $sheet->getColumnDimension('D')->setWidth(14);
                $sheet->getColumnDimension('E')->setWidth(22);
                $sheet->getColumnDimension('F')->setWidth(22);

                // Подписи
                $sigRow1 = $totalRow + 2;
                $sigRow2 = $totalRow + 3;
                $sheet->mergeCells("A{$sigRow1}:{$lastCol}{$sigRow1}");
                $sheet->mergeCells("A{$sigRow2}:{$lastCol}{$sigRow2}");
            },
        ];
    }

    private function pad(string $text): array
    {
        return array_pad([$text], self::TOTAL_COLS, null);
    }
}