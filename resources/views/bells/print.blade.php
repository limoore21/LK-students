<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Расписание звонков</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; font-size: 14px; color: #000; }
        h1 { text-align: center; font-size: 20px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #000; padding: 8px; text-align: center; }
        th { background-color: #f2f2f2; }
        .template-name { font-size: 16px; font-weight: bold; margin-top: 20px; margin-bottom: 10px; }
        .print-btn { margin-bottom: 16px; padding: 8px 16px; background: #1e293b; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .print-btn:hover { background: #000; }
        @page { margin: 0.8cm; size: A4; }
        @media print {
            body { margin: 0; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">Печать</button>

    <h1>Расписание звонков КИМРТ</h1>

    @foreach($templates as $template)
        @php
            $title = $template->name;
            if ($template->is_default) {
                $title = 'Основное расписание Вт–Сб';
            } elseif (mb_stripos($template->name, 'понедельник') !== false) {
                $title = 'Расписание на понедельник (с 8:50)';
            }
        @endphp
        <div class="template-name">{{ $title }}</div>
        <table>
            <thead>
                <tr>
                    <th>Пара</th>
                    <th>Начало</th>
                    <th>Конец</th>
                    <th>Перерыв (мин)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($template->slots->sortBy('start_time') as $slot)
                <tr>
                    <td>{{ $slot->pair_number == 0 ? 'Классный час' : $slot->pair_number }}</td>
                    <td>{{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }}</td>
                    <td>{{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}</td>
                    <td>{{ $slot->break_minutes }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4">Звонки не добавлены</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
</body>
</html>