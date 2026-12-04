<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Выставить оценку</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">

    <div class="max-w-2xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Выставить оценку</h1>
            <a href="{{ route('journal-grades.grades.index') }}" class="text-blue-600 hover:underline">
                &larr; Назад к ведомости
            </a>
        </div>

        <!-- Вывод ошибок валидации -->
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
            <form action="{{ route('journal-grades.grades.store') }}" method="POST">
                @csrf

                <!-- Выбор курсанта -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Курсант</label>
                    <select name="student_id" class="w-full border rounded px-3 py-2 @error('student_id') border-red-500 @enderror">
                        <option value="">-- Выберите курсанта --</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" {{ old('student_id') == $student->id ? 'selected' : '' }}>
                                {{ $student->name }} (ID: {{ $student->id }})
                            </option>
                        @endforeach
                    </select>
                    @error('student_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Выбор предмета -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Предмет</label>
                    <select name="subject_id" class="w-full border rounded px-3 py-2 @error('subject_id') border-red-500 @enderror">
                        <option value="">-- Выберите предмет --</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" {{ old('subject_id') == $subject->id ? 'selected' : '' }}>
                                {{ $subject->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('subject_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <!-- Оценка -->
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Оценка (2-5)</label>
                        <input type="number" name="grade_value" value="{{ old('grade_value') }}" min="2" max="5" class="w-full border rounded px-3 py-2 @error('grade_value') border-red-500 @enderror">
                        @error('grade_value') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Семестр -->
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Семестр</label>
                        <input type="number" name="semester" value="{{ old('semester', 1) }}" min="1" max="8" class="w-full border rounded px-3 py-2 @error('semester') border-red-500 @enderror">
                        @error('semester') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Тип оценки -->
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Тип оценки</label>
                    <select name="grade_type" class="w-full border rounded px-3 py-2 @error('grade_type') border-red-500 @enderror">
                        <option value="current" {{ old('grade_type') == 'current' ? 'selected' : '' }}>Текущая</option>
                        <option value="semester" {{ old('grade_type') == 'semester' ? 'selected' : '' }}>Семестровая</option>
                    </select>
                    @error('grade_type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Скрытые поля (пока ставим ID 1, так как нет авторизации) -->
                <input type="hidden" name="entered_by" value="{{ auth()->id() ?? 1 }}">
                <input type="hidden" name="academic_year" value="2026/2027">

                <div class="flex items-center justify-between mt-6">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                        Сохранить оценку
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>