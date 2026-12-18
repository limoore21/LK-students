<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Расписание экзаменов и диф. зачётов
                </h2>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('dashboard') }}"
                       class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md hover:bg-gray-300">
                        ← На главную
                    </a>

                    @php $role = auth()->user()?->role; @endphp

                    @if (in_array($role, ['admin', 'dispatcher'], true))
                        <a href="{{ route('examSchedules.create') }}"
                           class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                            + Добавить запись
                        </a>
                    @elseif ($role === 'teacher')
                        <a href="{{ route('examSchedules.create') }}"
                           class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                            + Добавить консультацию
                        </a>
                    @endif
                </div>
            </div>

            {{-- Вкладки --}}
            <div class="flex items-center gap-2">
                <a href="{{ route('examSchedules.index', array_merge(request()->except(['type', 'page']), ['type' => 'exam'])) }}"
                   class="px-4 py-2 text-sm rounded-md {{ $activeType === 'exam' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    Экзамены
                </a>

                @if (auth()->user()?->role !== 'teacher')
                    <a href="{{ route('examSchedules.index', array_merge(request()->except(['type', 'page']), ['type' => 'diff_cert'])) }}"
                       class="px-4 py-2 text-sm rounded-md {{ $activeType === 'diff_cert' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                        Диф. зачёты
                    </a>
                @endif
            </div>

            {{-- Фильтры только для admin и dispatcher --}}
            @if ($showFilters)
                <form method="GET" action="{{ route('examSchedules.index') }}">
                    <input type="hidden" name="type" value="{{ $activeType }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <select name="is_consultation" class="border-gray-300 rounded-md shadow-sm text-sm">
                            <option value="">Консультация: все</option>
                            <option value="0" @selected(request('is_consultation') === '0')>Нет</option>
                            <option value="1" @selected(request('is_consultation') === '1')>Да</option>
                        </select>

                        <select name="format_type" class="border-gray-300 rounded-md shadow-sm text-sm">
                            <option value="">Формат: все</option>
                            @foreach ($formatLabels as $value => $label)
                                <option value="{{ $value }}" @selected(request('format_type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>

                        <select name="subject_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                            <option value="">Предмет: все</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected(request('subject_id') == $subject->id)>{{ $subject->name }}</option>
                            @endforeach
                        </select>

                        <select name="group_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                            <option value="">Группа: все</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </select>

                        <select name="teacher_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                            <option value="">Преподаватель: все</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected(request('teacher_id') == $teacher->id)>{{ $teacher->full_name }}</option>
                            @endforeach
                        </select>

                        <select name="room_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                            <option value="">Аудитория: все</option>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}" @selected(request('room_id') == $room->id)>{{ $room->number }}</option>
                            @endforeach
                        </select>

                        <input type="number" name="semester" min="1" max="10"
                               value="{{ request('semester') }}" placeholder="Семестр (1–10)"
                               class="border-gray-300 rounded-md shadow-sm text-sm">

                        <div class="flex gap-2">
                            <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm rounded-md">Применить</button>
                            <a href="{{ route('examSchedules.index', ['type' => $activeType]) }}"
                               class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md">Сбросить</a>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded">{{ session('success') }}</div>
            @endif

            <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Тип</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Начало</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Конец</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Формат</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Предмет</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Группа</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Преподаватель</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Аудитория</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Семестр</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Консультация</th>
                        @if ($canManageAny || $isTeacher)
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Действия</th>
                        @endif
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($examSchedules as $schedule)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->type_label }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->starts_at_formatted }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->ends_at_formatted }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->format_label }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->subject?->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->group?->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->teacher?->full_name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->room?->number }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->semester }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $schedule->consultation_label }}</td>

                            @if ($canManageAny || $isTeacher)
                                <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                    @php
                                        $userRole = auth()->user()?->role;
                                        $canEdit = false;

                                        if (in_array($userRole, ['admin', 'dispatcher'], true)) {
                                            $canEdit = true;
                                        } elseif (
                                            $userRole === 'teacher'
                                            && $currentTeacherId
                                            && (int) $schedule->teacher_id === (int) $currentTeacherId
                                        ) {
                                            $canEdit = true;
                                        }
                                    @endphp

                                    @if ($canEdit)
                                        <a href="{{ route('examSchedules.edit', $schedule) }}" class="text-yellow-600 hover:underline">Редактировать</a>
                                    @endif

                                    @if ($canManageAny)
                                        <form action="{{ route('examSchedules.destroy', $schedule) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Удалить запись?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-700 hover:underline">Удалить</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($canManageAny || $isTeacher) ? 11 : 10 }}" class="px-6 py-4 text-center text-sm text-gray-500">
                                Записей нет
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $examSchedules->links() }}</div>
        </div>
    </div>
</x-app-layout>
