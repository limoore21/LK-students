<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Изменение звонков на дату</title>
</head>
<body style="font-family: sans-serif; padding: 20px;">
    <h1>Изменение расписания звонков на конкретную дату</h1>
    <a href="{{ route('bells.templates.index') }}">← Назад к списку шаблонов</a>

    <form action="{{ route('bells.changes.store') }}" method="POST" style="margin-top: 20px;">
        @csrf
        <div style="margin-bottom: 10px;">
            <label>Дата:</label><br>
            <input type="date" name="change_date" required value="{{ old('change_date') }}">
            @error('change_date') <span style="color:red">{{ $message }}</span> @enderror
        </div>

        <div style="margin-bottom: 10px;">
            <label>Выберите шаблон звонков:</label><br>
            <select name="template_id" required>
                <option value="">-- Выберите --</option>
                @foreach($templates as $template)
                    <option value="{{ $template->id }}" {{ old('template_id') == $template->id ? 'selected' : '' }}>
                        {{ $template->name }}
                    </option>
                @endforeach
            </select>
            @error('template_id') <span style="color:red">{{ $message }}</span> @enderror
        </div>

        <div style="margin-bottom: 10px;">
            <label>Причина изменения:</label><br>
            <input type="text" name="reason" required value="{{ old('reason') }}">
            @error('reason') <span style="color:red">{{ $message }}</span> @enderror
        </div>

        <button type="submit">Сохранить изменение</button>
    </form>
</body>
</html>