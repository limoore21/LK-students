<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Шаблоны звонков</title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        .success { color: green; margin-bottom: 15px; }
    </style>
</head>
<body>
    <h1>Шаблоны расписания звонков</h1>

    @if(session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif

    <a href="{{ route('bells.templates.create') }}">+ Добавить новый шаблон</a> | 
    <a href="{{ route('bells.changes.create') }}">Изменить звонки на дату</a>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Название</th>
                <th>По умолчанию</th>
                <th>Кол-во звонков</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @forelse($templates as $template)
                <tr>
                    <td>{{ $template->id }}</td>
                    <td>{{ $template->name }}</td>
                    <td>{{ $template->is_default ? 'Да' : 'Нет' }}</td>
                    <td>{{ $template->slots->count() }}</td>
                    <td>
                        <a href="{{ route('bells.templates.edit', $template) }}">Редактировать</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Шаблонов пока нет.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>