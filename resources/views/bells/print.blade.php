<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Расписание звонков на печать</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; font-size: 14px; color: #0f172a; }
        h1 { text-align: center; font-size: 20px; color: #1e3a8a; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: center; }
        th { background-color: #f8fafc; color: #0f172a; }
        .template-name { font-size: 16px; font-weight: bold; margin-top: 20px; margin-bottom: 10px; color: #0f172a; }
        @media print {
            @page { margin: 1cm; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <h1>Расписание звонков КИМРТ</h1>

    @foreach($templates as $template)
        <div class="template-name">{{ $template->name }} {{ $template->is_default ? '(Основное)' : '' }}</div>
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
                @forelse($template->slots as $slot)
                <tr>
                    <td>{{ $slot->pair_number }}</td>
                    <td>{{ $slot->start_time }}</td>
                    <td>{{ $slot->end_time }}</td>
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

    <div style="text-align: center; margin-top: 40px; font-size: 12px; color: #475569;">
        Сгенерировано: {{ date('d.m.Y H:i') }}
    </div>

    <script>
        // Автоматически открываем окно печати при загрузке страницы
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>