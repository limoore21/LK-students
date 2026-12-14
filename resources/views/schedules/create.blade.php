<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                @if ($currentTeacher)
                    Создание даты дифференцированного зачёта
                @elseif (auth()->user()?->role === 'sergeant')
                    Добавление записи в расписание экзаменов (полный доступ)
                @else
                    Добавление экзамена в расписание
                @endif
            </h2>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboard') }}"
                   class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md hover:bg-gray-300">
                    ← На главную
                </a>
                <a href="{{ route('schedules.index') }}"
                   class="px-4 py-2 bg-blue-100 text-blue-800 text-sm rounded-md hover:bg-blue-200">
                    К списку расписания
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if ($currentTeacher)
                <div class="mb-4 p-4 bg-blue-50 border border-blue-200 text-blue-800 rounded">
                    Режим преподавателя: создаётся только дифференцированный зачёт.
                    Преподаватель: <strong>{{ $currentTeacher->full_name }}</strong>.
                </div>
            @elseif (auth()->user()?->role === 'sergeant')
                <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded">
                    Режим старшины: доступны все типы записей (экзамен, диф. зачёт, консультация) и любой преподаватель.
                </div>
            @else
                <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 text-yellow-800 rounded">
                    Доступно создание только экзаменов и консультаций.
                    Дифференцированный зачёт назначает преподаватель или старшина.
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-4 bg-red-100 text-red-800 rounded">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('schedules.store') }}" method="POST">
                @csrf

                <table class="min-w-full divide-y divide-gray-200 bg-white">
                    <tbody class="divide-y divide-gray-200">

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Тип</th>
                        <td class="px-6 py-4 text-sm">
                            @if ($currentTeacher)
                                <input type="hidden" name="type" value="diff_cert">
                                <span class="font-medium">Диф. зачёт</span>
                            @elseif (auth()->user()?->role === 'sergeant')
                                <select name="type" required>
                                    @foreach ($typeLabels as $value => $label)
                                        <option value="{{ $value }}" @selected(old('type') === $value)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <select name="type" required>
                                    <option value="exam" @selected(old('type', 'exam') === 'exam')>Экзамен</option>
                                </select>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Начало</th>
                        <td class="px-6 py-4 text-sm">
                            <input type="datetime-local" name="starts_at" required
                                   value="{{ old('starts_at') }}">
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Конец</th>
                        <td class="px-6 py-4 text-sm">
                            <input type="datetime-local" name="ends_at" required
                                   value="{{ old('ends_at') }}">
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Формат</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="format_type" required>
                                @foreach ($formatLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('format_type') === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Предмет</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="subject_id" required>
                                <option value="">Выберите предмет</option>
                                @foreach ($subjects as $subject)
                                    <option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>
                                        {{ $subject->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Группа</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="group_id" required>
                                <option value="">Выберите группу</option>
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}" @selected(old('group_id') == $group->id)>
                                        {{ $group->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Преподаватель</th>
                        <td class="px-6 py-4 text-sm">
                            @if ($currentTeacher)
                                <input type="hidden" name="teacher_id" value="{{ $currentTeacher->id }}">
                                <span class="font-medium">{{ $currentTeacher->full_name }}</span>
                            @else
                                <select name="teacher_id" required>
                                    <option value="">Выберите преподавателя</option>
                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>
                                            {{ $teacher->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Аудитория</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="room_id" required>
                                <option value="">Выберите аудиторию</option>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>
                                        {{ $room->number }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Семестр</th>
                        <td class="px-6 py-4 text-sm">
                            <input type="number" name="semester" min="1" max="12" required
                                   value="{{ old('semester', 5) }}">
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Консультация</th>
                        <td class="px-6 py-4 text-sm">
                            @if ($currentTeacher)
                                <input type="hidden" name="is_consultation" value="0">
                                <span>Нет</span>
                            @else
                                <input type="hidden" name="is_consultation" value="0">
                                <input type="checkbox" name="is_consultation" value="1"
                                    @checked(old('is_consultation'))>
                            @endif
                        </td>
                    </tr>

                    </tbody>
                </table>

                <div class="mt-4 space-x-2">
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white text-sm rounded-md">
                        {{ $currentTeacher ? 'Добавить дату диф. зачёта' : 'Добавить запись' }}
                    </button>
                    <a href="{{ route('schedules.index') }}"
                       class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md">
                        Отмена
                    </a>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
