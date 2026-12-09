<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Учебное расписание
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    @switch($view)
                        @case('today') Актуальное расписание на текущий учебный день @break
                        @case('week') Полное расписание на текущую учебную неделю @break
                        @case('two-weeks') Расписание на две учебные недели @break
                        @case('day') Расписание на выбранный учебный день @break
                    @endswitch
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                    {{ \App\Support\ScheduleDate::range($weekStart, $twoWeeksEnd) }}
                </span>

                @if ($canManage)
                    <a href="{{ route('study-schedule.manage') }}"
                       class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Панель управления
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('study-schedule.partials.alerts')

            {{-- Панель фильтров --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-end gap-4">
                    <div class="flex flex-wrap gap-1 rounded-lg bg-slate-100 p-1">
                        @foreach (['today' => 'На сегодня', 'week' => 'Текущая неделя', 'two-weeks' => 'Две недели', 'day' => 'Отдельный день'] as $key => $label)
                            @if (in_array($key, $allowedViews, true))
                                <a href="{{ route('study-schedule.index', array_filter(['view' => $key, 'group_id' => $selectedGroupId, 'date' => $key === 'day' ? $date : null])) }}"
                                   class="rounded-md px-3 py-1.5 text-sm font-medium transition
                                   {{ $view === $key ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                                    {{ $label }}
                                </a>
                            @endif
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('study-schedule.index') }}" class="flex flex-wrap items-end gap-3">
                        <input type="hidden" name="view" value="{{ $view }}">

                        @if (count($groups) > 1)
                            <div>
                                <label for="group_id" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Учебная группа
                                </label>
                                <select id="group_id" name="group_id"
                                        class="mt-1 w-48 rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Все группы</option>
                                    @foreach ($groups as $group)
                                        <option value="{{ $group->id }}" @selected($selectedGroupId === $group->id)>
                                            {{ $group->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($groups->count() === 1)
                            <div>
                                <span class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Учебная группа</span>
                                <span class="mt-1 inline-block rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700">
                                    {{ $groups->first()->name }}
                                </span>
                                <input type="hidden" name="group_id" value="{{ $groups->first()->id }}">
                            </div>
                        @endif

                        @if ($view === 'day')
                            <div>
                                <label for="date" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Дата</label>
                                <input type="date" id="date" name="date" value="{{ $date }}"
                                       class="mt-1 rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        @endif

                        <button type="submit"
                                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Показать
                        </button>
                    </form>
                </div>
            </div>

            {{-- ЭКРАН: НА СЕГОДНЯ --}}
            @if ($view === 'today')
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">
                                Расписание на сегодня{{ $selectedGroupId ? ' — ' . ($groups->firstWhere('id', $selectedGroupId)?->name ?? '') : '' }}
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">{{ \App\Support\ScheduleDate::long(now()) }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                            Занятий: {{ $lessons->count() }}
                        </span>
                    </div>
                </div>

                @forelse ($lessons as $lesson)
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="flex items-start gap-4">
                                <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                                    <span class="text-[10px] font-semibold uppercase leading-none">Пара</span>
                                    <span class="text-lg font-bold leading-tight">{{ $lesson->pair_number }}</span>
                                </div>

                                <div>
                                    <p class="text-base font-semibold text-slate-900">{{ $lesson->subject?->name }}</p>
                                    <p class="mt-1 text-sm text-slate-600">
                                        Преподаватель: {{ $lesson->teacher?->full_name ?? 'не указан' }}
                                        @if ($lesson->teacher && $lesson->teacher->default_room_id === null)
                                            <span class="text-slate-400">(без постоянного кабинета)</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $lesson->group?->name }}
                                        @if ($lesson->subgroup > 0)
                                            · подгруппа {{ $lesson->subgroup }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="text-right">
                                @include('study-schedule.partials.room-badge', ['lesson' => $lesson])
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                        <p class="text-sm font-medium text-slate-600">На сегодня занятий нет.</p>
                        <p class="mt-1 text-xs text-slate-400">Если расписание ещё не загружено, обратитесь в учебную часть.</p>
                    </div>
                @endforelse
            @endif

            {{-- ЭКРАН: НЕДЕЛЯ --}}
            @if ($view === 'week')
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">
                        Полное расписание на текущую неделю{{ $selectedGroupId ? ' — ' . ($groups->firstWhere('id', $selectedGroupId)?->name ?? '') : '' }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">{{ \App\Support\ScheduleDate::range($weekStart, $weekEnd) }}</p>
                </div>

                <div class="grid gap-4 lg:grid-cols-3 xl:grid-cols-6">
                    @foreach ($days as $day)
                        @php $dayLessons = $lessonsByDate->get($day->toDateString(), collect()); @endphp
                        <div class="flex flex-col rounded-xl border {{ \App\Support\ScheduleDate::isToday($day) ? 'border-blue-400 ring-1 ring-blue-200' : 'border-slate-200' }} bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-3 py-2">
                                <p class="text-sm font-semibold {{ \App\Support\ScheduleDate::isToday($day) ? 'text-blue-700' : 'text-slate-800' }}">
                                    {{ \App\Support\ScheduleDate::dayName($day) }}
                                    @if (\App\Support\ScheduleDate::isToday($day))
                                        <span class="ml-1 rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-blue-700">Сегодня</span>
                                    @endif
                                </p>
                                <p class="text-xs text-slate-500">{{ $day->format('d.m') }}</p>
                            </div>

                            <div class="flex-1 space-y-2 p-2">
                                @forelse ($dayLessons->sortBy('pair_number') as $lesson)
                                    <div class="rounded-lg border border-slate-100 bg-slate-50 p-2">
                                        <p class="text-xs font-semibold text-slate-500">
                                            {{ $lesson->pair_number }}.
                                            @if ($selectedGroupId === null)
                                                <span class="text-slate-700">{{ $lesson->group?->name }}</span>
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-sm font-medium leading-snug text-slate-900">{{ $lesson->subject?->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $lesson->teacher?->full_name }}</p>
                                        <div class="mt-1">
                                            @include('study-schedule.partials.room-badge', ['lesson' => $lesson])
                                        </div>
                                    </div>
                                @empty
                                    <p class="px-1 py-2 text-xs text-slate-400">Занятий нет</p>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- ЭКРАН: ДВЕ НЕДЕЛИ / ОТДЕЛЬНЫЙ ДЕНЬ (табличный вид) --}}
            @if (in_array($view, ['two-weeks', 'day'], true))
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">
                                @if ($view === 'two-weeks')
                                    Расписание на 2 учебные недели ({{ \App\Support\ScheduleDate::range($weekStart, $twoWeeksEnd) }})
                                @else
                                    Расписание на {{ \App\Support\ScheduleDate::long($date) }}
                                @endif
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">Актуально на {{ now()->format('d.m.Y') }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                            Занятий: {{ $lessons->count() }}
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Дата</th>
                                    @if ($selectedGroupId === null)
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Группа</th>
                                    @endif
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Пара</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Дисциплина</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Преподаватель</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Кабинет</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($lessons as $lesson)
                                    <tr class="{{ \App\Support\ScheduleDate::isToday($lesson->date) ? 'bg-blue-50/50' : '' }}">
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                            {{ \App\Support\ScheduleDate::withShortDay($lesson->date) }}
                                            @if (\App\Support\ScheduleDate::isToday($lesson->date))
                                                <span class="ml-1 rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-blue-700">Сегодня</span>
                                            @endif
                                        </td>
                                        @if ($selectedGroupId === null)
                                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900">{{ $lesson->group?->name }}</td>
                                        @endif
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                            {{ $lesson->pair_number }} пара
                                            @if ($lesson->subgroup > 0)
                                                <span class="text-xs text-slate-400">/ подгр. {{ $lesson->subgroup }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-900">{{ $lesson->subject?->name }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $lesson->teacher?->full_name ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            @include('study-schedule.partials.room-badge', ['lesson' => $lesson])
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                            Занятий за выбранный период нет.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
