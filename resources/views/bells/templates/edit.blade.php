<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование шаблона</title>
</head>
<body style="font-family: sans-serif; padding: 20px;">
    <h1>Редактирование: {{ $template->name }}</h1>
    <a href="{{ route('bells.templates.index') }}">← Назад к списку</a>

    <!-- Форма обновления названия -->
    <form action="{{ route('bells.templates.update', $template) }}" method="POST" style="margin-top: 20px; border: 1px solid #ccc; padding: 10px;">
        @csrf
        @method('PUT')
        <div style="margin-bottom: 10px;">
            <label>Название:</label><br>
            <input type="text" name="name" value="{{ $template->name }}" required>
        </div>
        <div style="margin-bottom: 10px;">
            <label>
                <input type="checkbox" name="is_default" value="1" {{ $template->is_default ? 'checked' : '' }}>
                По умолчанию
            </label>
        </div>
        <button type="submit">Обновить шаблон</button>
    </form>

    <h2>Звонки в этом шаблоне:</h2>
    <table border="1" cellpadding="5" style="border-collapse: collapse; margin-bottom: 20px;">
        <tr>
            <th>Пара</th>
            <th>Начало</th>
            <th>Конец</th>
            <th>Перерыв (мин)</th>
            <th>Действие</th>
        </tr>
        @foreach($template->slots as $slot)
        <tr>
            <td>{{ $slot->pair_number }}</td>
            <td>{{ $slot->start_time }}</td>
            <td>{{ $slot->end_time }}</td>
            <td>{{ $slot->break_minutes }}</td>
            <td>
                <form action="{{ route('bells.slots.destroy', $slot) }}" method="POST" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" onclick="return confirm('Удалить?')">Удалить</button>
                </form>
            </td>
        </tr>
        @endforeach
    </table>

    <!-- Форма добавления нового звонка -->
    <h3>Добавить звонок</h3>
    <form action="{{ route('bells.slots.store', $template) }}" method="POST">
        @csrf
        <div>
            <label>Номер пары:</label>
            <input type="number" name="pair_number" required min="1" value="{{ old('pair_number') }}">
        </div>
        <div>
            <label>Время начала (ЧЧ:ММ):</label>
            <input type="text" name="start_time" placeholder="08:30" required value="{{ old('start_time') }}">
        </div>
        <div>
            <label>Время конца (ЧЧ:ММ):</label>
            <input type="text" name="end_time" placeholder="10:00" required value="{{ old('end_time') }}">
        </div>
        <div>
            <label>Перерыв (мин):</label>
            <input type="number" name="break_minutes" value="10" min="0">
        </div>
        <button type="submit">Добавить звонок</button>
    </form>
</body>
</html>