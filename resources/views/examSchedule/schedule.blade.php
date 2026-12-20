@php
    $role = strtolower(str_replace(' ', '_', trim((string) (auth()->user()?->role ?? ''))));
    $fullAccess = in_array($role, ['study_office', 'dispatcher'], true);

    // Колонка «Действия»:
    //  - staff (study_office / dispatcher) — всегда
    //  - teacher — только на вкладке «Консультации»
    //  - остальные — никогда
    $showActions = $fullAccess || ($isTeacher && $activeTab === 'consultations');
@endphp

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

                    @if ($fullAccess)
                        @if ($activeTab === 'consultations')
                            <a href="{{ route('examSchedules.create', ['consultation' => 1]) }}"
                               class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                                + Добавить консультацию
                            </a>
                        @else
                            <a href="{{ route('examSchedules.create') }}"
                               class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">
                                + Добавить запись
                            </a>
                        @endif
                    @elseif ($role === 'teacher')
                        <a href="{{ route('examSchedules.create') }}"
                           class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                            + Добавить консультацию
                        </a>
                    @endif
                </div>
            </div>

            {{-- Вкладки: Экзамены / Диф. зачёты / Консультации --}}
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('examSchedules.index', array_merge(request()->except(['tab', 'page', 'type']), ['tab' => 'exams'])) }}"
                   class="px-4 py-2 text-sm rounded-md {{ $activeTab === 'exams' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    Экзамены
                </a>
                <a href="{{ route('examSchedules.index', array_merge(request()->except(['tab', 'page', 'type']), ['tab' => 'diff'])) }}"
                   class="px-4 py-2 text-sm rounded-md {{ $activeTab === 'diff' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    Диф. зачёты
                </a>
                <a href="{{ route('examSchedules.index', array_merge(request()->except(['tab', 'page', 'type']), ['tab' => 'consultations'])) }}"
                   class="px-4 py-2 text-sm rounded-md {{ $activeTab === 'consultations' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    Консультации
                </a>
            </div>

            {{-- Фильтры --}}
            @if ($showFilters)
                <form method="GET" action="{{ route('examSchedules.index') }}">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">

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

                        @if ($role !== 'teacher')
                            <select name="teacher_id" class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                                <option value="">Преподаватель: все</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected(request('teacher_id') == $teacher->id)>{{ $teacher->full_name }}</option>
                                @endforeach
                            </select>
                        @endif

                        <select name="room_id" class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                            <option value="">Аудитория: все</option>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}" @selected(request('room_id') == $room->id)>{{ $room->number }}</option>
                            @endforeach
                        </select>

                        <input type="number" name="semester" min="1" max="10"
                               value="{{ request('semester') }}" placeholder="Семестр (1–10)"
                               class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">

                        <div class="flex gap-2">
                            <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">Применить</button>
                            <a href="{{ route('examSchedules.index', ['tab' => $activeTab]) }}"
                               class="px-4 py-2 bg-white border border-slate-300 text-slate-800 text-sm rounded-md hover:bg-slate-50">Сбросить</a>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded">{{ session('success') }}</div>
            @endif

            @if (!empty($teacherProfileMissing))
                <div class="mb-4 p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded">
                    Профиль преподавателя не привязан к вашей учётной записи. Обратитесь к администратору.
                </div>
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
                        @if ($showActions)
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Действия</th>
                        @endif
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                    @forelse ($examSchedules as $schedule)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">
                                @if ($schedule->is_consultation)
                                    <span class="font-medium text-blue-900">Консультация</span>
                                @else
                                    {{ $schedule->type_label }}
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->starts_at_formatted }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->ends_at_formatted }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->format_label }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->subject?->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->group?->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->teacher?->full_name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->room?->number }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $schedule->semester }}</td>

                            @if ($showActions)
                                <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                    @php
                                        $canEdit = false;
                                        $canDelete = false;

                                        if ($fullAccess) {
                                            // staff — любые записи
                                            $canEdit = true;
                                            $canDelete = true;
                                        } elseif (
                                            $isTeacher
                                            && $activeTab === 'consultations'
                                            && $currentTeacherId
                                            && (int) $schedule->teacher_id === (int) $currentTeacherId
                                        ) {
                                            // teacher — только свои консультации
                                            $canEdit = true;
                                            $canDelete = true;
                                        }
                                    @endphp

                                    @if ($canEdit)
                                        <a href="{{ route('examSchedules.edit', $schedule) }}" class="text-blue-900 hover:underline">Редактировать</a>
                                    @endif

                                    @if ($canDelete)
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
                            <td colspan="{{ $showActions ? 10 : 9 }}" class="px-6 py-4 text-center text-sm text-slate-500">
                                Записей нет
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $examSchedules->links() }} </div>
        </div>
    </div>
</x-app-layout>
