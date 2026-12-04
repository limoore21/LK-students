<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отметить посещаемость</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">

    <div class="max-w-2xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Отметить посещаемость</h1>
            <a href="{{ route('journal-grades.journal.index') }}" class="text-blue-600 hover:underline">
                &larr; Назад к журналу
            </a>
        </div>

        @if ($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white shadow-md rounded-lg p-6">
            <form action="{{ route('journal-grades.journal.store') }}" method="POST">
                @csrf

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <!-- Дата -->
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Дата</label>
                        <input type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" class="w-full border rounded px-3 py-2 @error('date') border-red-500 @enderror">
                        @error('date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Номер пары -->
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Номер пары</label>
                        <input type="number" name="lesson_number" value="{{ old('lesson_number') }}" min="1" max="6" class="w-full border rounded px-3 py-2 @error('lesson_number') border-red-500 @enderror">
                        @error('lesson_number') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Группа -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Группа</label>
                    <select name="group_id" class="w-full border rounded px-3 py-2 @error('group_id') border-red-500 @enderror">
                        <option value="">-- Выберите группу --</option>
                        @foreach($groups as $group)
                            <option value="{{ $group->id }}" {{ old('group_id') == $group->id ? 'selected' : '' }}>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('group_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Студент -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Курсант</label>
                    <select name="user_id" class="w-full border rounded px-3 py-2 @error('user_id') border-red-500 @enderror">
                        <option value="">-- Выберите курсанта --</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" {{ old('user_id') == $student->id ? 'selected' : '' }}>
                                {{ $student->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('user_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Предмет (текстом) -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Название предмета</label>
                    <input type="text" name="subject_name" value="{{ old('subject_name') }}" class="w-full border rounded px-3 py-2 @error('subject_name') border-red-500 @enderror" placeholder="Например: Математика">
                    @error('subject_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Статус -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Статус</label>
                    <select name="status_id" class="w-full border rounded px-3 py-2 @error('status_id') border-red-500 @enderror">
                        <option value="">-- Выберите статус --</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->id }}" {{ old('status_id') == $status->id ? 'selected' : '' }}>
                                {{ $status->code }} - {{ $status->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('status_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between mt-6">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                        Сохранить запись
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>