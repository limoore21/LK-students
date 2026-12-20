<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Расписание звонков</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 13px; color: #000; margin: 0; }
        h1 { text-align: center; font-size: 18px; margin: 0 0 16px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: center; }
        th { background-color: #f2f2f2; }
        .template-name { font-size: 15px; font-weight: bold; margin: 14px 0 8px 0; }
    </style>
</head>
<body>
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