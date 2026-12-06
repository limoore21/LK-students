<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Новый шаблон</title>
</head>
<body style="font-family: sans-serif; padding: 20px;">
    <h1>Создание шаблона</h1>
    <a href="{{ route('bells.templates.index') }}">← Назад к списку</a>

    <form action="{{ route('bells.templates.store') }}" method="POST" style="margin-top: 20px;">
        @csrf
        <div style="margin-bottom: 10px;">
            <label>Название шаблона:</label><br>
            <input type="text" name="name" required value="{{ old('name') }}">
            @error('name') <span style="color:red">{{ $message }}</span> @enderror
        </div>

        <div style="margin-bottom: 10px;">
            <label>
                <input type="checkbox" name="is_default" value="1" {{ old('is_default') ? 'checked' : '' }}>
                Сделать шаблоном по умолчанию
            </label>
        </div>

        <button type="submit">Сохранить</button>
    </form>
</body>
</html>