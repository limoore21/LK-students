<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                @if ($currentTeacher)
                    Создание даты дифференцированного зачёта
                @else
                    Добавление записи в расписание экзаменов
                @endif
            </h2>

            <div class="flex flex-wrap items-center gap-2">

                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md hover:bg-gray-300">← На главную</a>
                <a href="{{ route('examSchedules.index') }}" class="px-4 py-2 bg-blue-100 text-blue-800 text-sm rounded-md hover:bg-blue-200">К списку расписания</a>
                <a href="{{ route('dashboard') }}"
                   class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md hover:bg-gray-300">
                    ← На главную
                </a>
                <a href="{{ route('schedules.index') }}"
                   class="px-4 py-2 bg-indigo-50 text-indigo-700 text-sm rounded-md hover:bg-indigo-100">
                    К списку расписания
                </a>

            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if ($currentTeacher)
                <div class="mb-4 p-4 bg-slate-50 border border-slate-200 text-slate-800 rounded">
                    Режим преподавателя: можно добавить только <strong>дифференцированный зачёт</strong>.
                    Преподаватель: <strong>{{ $currentTeacher->full_name }}</strong>.
                </div>
            @else
                <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded">
                    Режим администратора: доступны все типы записей (экзамен, диф. зачёт, консультация) и любой преподаватель.
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('examSchedules.store') }}" method="POST">
                @csrf

                <table class="min-w-full divide-y divide-gray-200 bg-white">
                    <tbody class="divide-y divide-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Тип</th>
                        <td class="px-6 py-4 text-sm">
                            @if ($currentTeacher)
                                <input type="hidden" name="type" value="diff_cert">
                                <span class="font-medium">Диф. зачёт</span>
                            @else
                                <select name="type" required class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                    @foreach ($typeLabels as $value => $label)
                                        <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Начало</th>
                        <td class="px-6 py-4 text-sm">
                            <input type="datetime-local" name="starts_at" required value="{{ old('starts_at') }}"
                                   class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Конец</th>
                        <td class="px-6 py-4 text-sm">
                            <input type="datetime-local" name="ends_at" required value="{{ old('ends_at') }}"
                                   class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Формат</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="format_type" required class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                @foreach ($formatLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('format_type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Предмет</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="subject_id" required class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                <option value="">Выберите предмет</option>
                                @foreach ($subjects as $subject)
                                    <option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>{{ $subject->name }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Группа</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="group_id" required class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                <option value="">Выберите группу</option>
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}" @selected(old('group_id') == $group->id)>{{ $group->name }}</option>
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
                                <select name="teacher_id" required class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                    <option value="">Выберите преподавателя</option>
                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>{{ $teacher->full_name }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Аудитория</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="room_id" required class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                <option value="">Выберите аудиторию</option>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->number }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Семестр</th>
                        <td class="px-6 py-4 text-sm">

                            <input type="number" name="semester" min="1" max="12" required value="{{ old('semester', 5) }}">
                            <input type="number" name="semester" min="1" max="12" required
                                   value="{{ old('semester', 5) }}"
                                   class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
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

                                <input type="checkbox" name="is_consultation" value="1" @checked(old('is_consultation'))>

                                <input type="checkbox" name="is_consultation" value="1"
                                    @checked(old('is_consultation'))
                                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 shadow-sm">

                            @endif
                        </td>
                    </tr>
                    </tbody>
                </table>

                <div class="mt-4 space-x-2">

                    <button type="submit" class="px-4 py-2 bg-green-600 text-white text-sm rounded-md">Сохранить</button>
                    <a href="{{ route('examSchedules.index') }}" class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md">Отмена</a>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                        {{ $currentTeacher ? 'Добавить дату диф. зачёта' : 'Добавить запись' }}
                    </button>
                    <a href="{{ route('schedules.index') }}"
                       class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md hover:bg-gray-300">
                        Отмена
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
