<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                    Расписание экзаменов и диф. зачётов
                </h2>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('dashboard') }}"
                       class="px-4 py-2 bg-white border border-slate-300 text-slate-800 text-sm rounded-md hover:bg-slate-50">
                        ← На главную
                    </a>

                    @php $role = auth()->user()?->role; @endphp

                    @if ($role === 'teacher')
                        <a href="{{ route('examSchedules.create') }}"
                           class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">
                            + Добавить дату диф. зачёта
                        </a>
                    @elseif ($role === 'admin')
                        <a href="{{ route('examSchedules.create') }}"
                           class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">
                            + Добавить запись
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('examSchedules.index', array_merge(request()->except(['is_consultation', 'page']), ['is_consultation' => 0])) }}"
                   class="px-4 py-2 text-sm rounded-md {{ $consultationFilter === '0' ? 'bg-blue-900 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}">
                    Экзамены
                </a>
                <a href="{{ route('examSchedules.index', array_merge(request()->except(['is_consultation', 'page']), ['is_consultation' => 1])) }}"
                   class="px-4 py-2 text-sm rounded-md {{ $consultationFilter === '1' ? 'bg-blue-900 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}">
                    Консультации
                </a>
            </div>

            <form method="GET" action="{{ route('examSchedules.index') }}">
                <input type="hidden" name="is_consultation" value="{{ $consultationFilter }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <select name="type" class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                        <option value="">Тип: все</option>
                        @foreach ($typeLabels as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="format_type" class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                        <option value="">Формат: все</option>
                        @foreach ($formatLabels as $value => $label)
                            <option value="{{ $value }}" @selected(request('format_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="subject_id" class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                        <option value="">Предмет: все</option>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected(request('subject_id') == $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>

                    <select name="group_id" class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                        <option value="">Группа: все</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name }}</option>
                        @endforeach
                    </select>

                    <select name="teacher_id" class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                        <option value="">Преподаватель: все</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected(request('teacher_id') == $teacher->id)>{{ $teacher->full_name }}</option>
                        @endforeach
                    </select>

                    <select name="room_id" class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                        <option value="">Аудитория: все</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected(request('room_id') == $room->id)>{{ $room->number }}</option>
                        @endforeach
                    </select>

                    <input type="number" name="semester" min="1" max="12"
                           value="{{ request('semester') }}" placeholder="Семестр"
                           class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">

                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">Применить</button>
                        <a href="{{ route('examSchedules.index', ['is_consultation' => $consultationFilter]) }}"
                           class="px-4 py-2 bg-white border border-slate-300 text-slate-800 text-sm rounded-md hover:bg-slate-50">Сбросить</a>
                    </div>
                </div>
            </form>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded">{{ session('success') }}</div>
            @endif

            <div class="overflow-x-auto bg-white border border-slate-200 shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Тип</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Начало</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Конец</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Формат</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Предмет</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Группа</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Преподаватель</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Аудитория</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Семестр</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Консультация</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Действия</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                    @forelse ($examSchedules as $schedule)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->type_label }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->starts_at_formatted }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->ends_at_formatted }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->format_label }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->subject?->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->group?->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->teacher?->full_name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->room?->number }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->semester }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->consultation_label }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                @php
                                    $canManage = false;
                                    $userRole = auth()->user()?->role;

                                    if ($userRole === 'admin') {
                                        $canManage = true;
                                    } elseif (
                                        $userRole === 'teacher'
                                        && $currentTeacherId
                                        && (int) $schedule->teacher_id === (int) $currentTeacherId
                                        && $schedule->type === 'diff_cert'
                                        && !$schedule->is_consultation
                                    ) {
                                        $canManage = true;
                                    }
                                @endphp

                                @if ($canManage)
                                    <a href="{{ route('examSchedules.edit', $schedule) }}" class="text-blue-900 hover:underline">Редактировать</a>
                                    <form action="{{ route('examSchedules.destroy', $schedule) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Удалить запись?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-700 hover:underline">Удалить</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="px-6 py-4 text-center text-sm text-slate-500">Записей нет</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $examSchedules->links() }}</div>
        </div>
    </div>
</x-app-layout>