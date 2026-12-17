<x-app-layout>
        <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Посещение и успеваемость курсантов за неделю
            </h2>
                        <div class="flex items-center gap-2">
                <a href="{{ route('journal.remarks.index') }}" class="px-3 py-1.5 bg-amber-600 text-white text-sm rounded-md hover:bg-amber-700">
                    Замечания
                </a>
                <a href="{{ route('journal.documents.index') }}" class="px-3 py-1.5 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                    Справки и рапорты
                </a>
                @if ($selectedGroupId !== null)
                    <a href="{{ route('journal.export', ['group_id' => $selectedGroupId, 'week' => $weekStart->toDateString()]) }}" class="px-3 py-1.5 bg-emerald-700 text-white text-sm rounded-md hover:bg-emerald-800">
                        Скачать Excel
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($groups->isEmpty())
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-medium text-gray-800 mb-2">Нет доступных групп</h3>
                    <p class="text-sm text-gray-600">
                        Журнал нельзя открыть, потому что за вами не закреплена ни одна группа.
                        Командир роты видит группы своей роты. Если группа есть в системе, но вы её не видите,
                        значит, она относится к другой роте или рота не закреплена за вами.
                        Обратитесь к администратору.
                    </p>
                </div>
            @else
                @if ($errors->any())
                    <div class="p-3 bg-red-100 text-red-800 rounded-lg text-sm">
                        {{ $errors->first() }}
                    </div>
                @endif

            <div class="bg-white p-4 rounded-lg shadow">
                <form method="GET" action="{{ route('journal.index') }}" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Группа</label>
                        <select name="group_id" class="mt-1 rounded-md border-gray-300 text-sm">
                            @forelse ($groups as $group)
                                <option value="{{ $group->id }}" @selected($selectedGroupId === $group->id)>
                                    {{ $group->name }}
                                </option>
                            @empty
                                <option value="">Групп пока нет</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Неделя</label>
                        <input type="date" name="week" value="{{ $weekStart->toDateString() }}" class="mt-1 rounded-md border-gray-300 text-sm">
                    </div>

                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                        Показать
                    </button>
                </form>
                @if (in_array(auth()->user()->role, ['sergeant', 'commander', 'admin'], true))
                <form method="POST" action="{{ route('journal.day-signatures.store') }}" class="flex flex-wrap gap-4 items-end mt-4 pt-4 border-t border-gray-200">
                    @csrf
                    <input type="hidden" name="group_id" value="{{ $selectedGroupId }}">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Учебный день для подписи</label>
                        <input type="date" name="date" value="{{ $weekStart->toDateString() }}" class="mt-1 rounded-md border-gray-300 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-emerald-700 text-white text-sm rounded-md hover:bg-emerald-800">
                        Подписать день
                    </button>
                    <span class="text-xs text-gray-500">Старшина подписывает день первым, затем командир роты.</span>
                </form>
                @endif
            </div>

            <div class="bg-white p-4 rounded-lg shadow">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Подписи за неделю</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($days as $day)
                        @php $sig = $signatures->get($day->toDateString()); @endphp
                        <div class="border border-gray-200 rounded-md p-3 text-sm">
                            <div class="font-medium text-gray-800 mb-1">
                                {{ $day->translatedFormat('l') }}, {{ $day->format('d.m.Y') }}
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <span class="text-xs px-2 py-0.5 rounded {{ $sig?->sergeant_signed_at ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                    Старшина: {{ $sig?->sergeant_signed_at ? 'подписано' : 'не подписано' }}
                                </span>
                                <span class="text-xs px-2 py-0.5 rounded {{ $sig?->commander_signed_at ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-500' }}">
                                    Командир: {{ $sig?->commander_signed_at ? 'подписано' : 'не подписано' }}
                                </span>
                            </div>
                            @if ($sig?->sergeant_signed_at)
                                <div class="mt-1 text-xs text-gray-500">
                                    {{ $sig->sergeant?->name ?? '—' }}, {{ $sig->sergeant_signed_at->format('d.m.Y H:i') }}
                                </div>
                            @endif
                            @if ($sig?->commander_signed_at)
                                <div class="mt-1 text-xs text-gray-500">
                                    {{ $sig->commander?->name ?? '—' }}, {{ $sig->commander_signed_at->format('d.m.Y H:i') }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg shadow overflow-x-auto">
                <div class="text-sm font-medium text-gray-700 mb-3">
                    Неделя: {{ $weekStart->format('d.m.Y') }} — {{ $weekEnd->format('d.m.Y') }}
                </div>

                @if ($lockedDays)
                    <div class="text-xs text-gray-500 mb-3">
                        Закрытые клетки не редактируются: старшина может менять отметки только в день занятия и до подписи командира.
                    </div>
                @endif

                @if ($cadets->isEmpty())
                    <p class="text-gray-500 text-sm">В выбранной группе пока нет курсантов.</p>
                @else
                    <table class="min-w-full border-collapse border border-gray-400 text-xs">
                        <thead>
                            <tr class="bg-gray-100">
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-center">№</th>
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-left min-w-[160px]">Курсант</th>
                                @foreach ($days as $day)
                                    <th colspan="{{ $lessonCounts[$day->toDateString()] }}" class="border border-gray-400 px-1 py-1 text-center uppercase">
                                        {{ $day->translatedFormat('l') }}<br>
                                        <span class="font-normal text-gray-600">{{ $day->format('d.m') }}</span>
                                        @php $sig = $signatures->get($day->toDateString()); @endphp
                                        @if ($sig?->sergeant_signed_at)
                                            <span title="Старшина: {{ $sig->sergeant?->name ?? '—' }}, {{ $sig->sergeant_signed_at->format('d.m.Y H:i') }}" class="ml-1 inline-block px-1 rounded bg-emerald-100 text-emerald-700 text-[10px]">С</span>
                                        @endif
                                        @if ($sig?->commander_signed_at)
                                            <span title="Командир: {{ $sig->commander?->name ?? '—' }}, {{ $sig->commander_signed_at->format('d.m.Y H:i') }}" class="ml-1 inline-block px-1 rounded bg-blue-100 text-blue-700 text-[10px]">К</span>
                                        @endif
                                    </th>
                                @endforeach
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-center">Всего</th>
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-center">Уваж.</th>
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-center">Неуваж.</th>
                            </tr>
                            <tr class="bg-gray-50">
                                @foreach ($days as $day)
                                    @for ($lesson = 1; $lesson <= $lessonCounts[$day->toDateString()]; $lesson++)
                                        <th class="border border-gray-400 px-1 py-1 text-center w-10">{{ $lesson }}</th>
                                    @endfor
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cadets as $index => $cadet)
                                <tr class="hover:bg-gray-50">
                                    <td class="border border-gray-400 px-2 py-1 text-center">{{ $index + 1 }}</td>
                                    <td class="border border-gray-400 px-2 py-1 font-medium whitespace-nowrap {{ ($cadetTotals[$cadet->id]['unexcused'] ?? 0) > 0 ? 'bg-red-50' : '' }}">{{ $cadet->name }}</td>

                                    @foreach ($days as $day)
                                        @php
                                            $dateStr = $day->toDateString();
                                            $lockReason = $lockedDays[$dateStr] ?? null;
                                        @endphp
                                        @for ($lesson = 1; $lesson <= $lessonCounts[$day->toDateString()]; $lesson++)
                                            @php
                                                $record = $recordsMap->get("{$cadet->id}_{$dateStr}_{$lesson}");
                                            @endphp
                                            <td class="border border-gray-400 p-0 text-center">
                                                <form method="POST" action="{{ route('journal.attendance.store') }}">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $cadet->id }}">
                                                    <input type="hidden" name="group_id" value="{{ $selectedGroupId }}">
                                                    <input type="hidden" name="date" value="{{ $dateStr }}">
                                                    <input type="hidden" name="lesson_number" value="{{ $lesson }}">
                                                    <input type="hidden" name="subject_name" value="Занятие {{ $lesson }}">
                                                    <select
                                                        name="status_id"
                                                        onchange="this.form.submit()"
                                                        @disabled($lockReason !== null)
                                                        title="{{ $lockReason }}"
                                                        class="w-full border-0 bg-transparent bg-none appearance-none text-center text-xs py-1 px-0 focus:ring-0 cursor-pointer"
                                                    >
                                                        <option value=""></option>
                                                        @foreach ($statuses as $status)
                                                            <option value="{{ $status->id }}" @selected($record?->status_id === $status->id)>
                                                                {{ $status->code }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                            </td>
                                        @endfor
                                    @endforeach

                                    <td class="border border-gray-400 px-2 py-1 text-center font-semibold">
                                        {{ $cadetTotals[$cadet->id]['total'] ?? 0 }}
                                    </td>
                                    <td class="border border-gray-400 px-2 py-1 text-center text-green-700">
                                        {{ $cadetTotals[$cadet->id]['excused'] ?? 0 }}
                                    </td>
                                    <td class="border border-gray-400 px-2 py-1 text-center font-semibold {{ ($cadetTotals[$cadet->id]['unexcused'] ?? 0) > 0 ? 'bg-red-100 text-red-700' : 'text-gray-500' }}">
                                        {{ $cadetTotals[$cadet->id]['unexcused'] ?? 0 }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray-50">
                                <td colspan="2" class="border border-gray-400 px-2 py-1 text-left font-semibold">Итого за день</td>
                                @foreach ($days as $day)
                                    @php $dayTotals = $dailySummary[$day->toDateString()] ?? ['total' => 0, 'excused' => 0, 'unexcused' => 0]; @endphp
                                    <td colspan="{{ $lessonCounts[$day->toDateString()] }}" class="border border-gray-400 px-1 py-1 text-center {{ $dayTotals['unexcused'] > 0 ? 'bg-red-100 text-red-700' : ($dayTotals['excused'] > 0 ? 'bg-green-50 text-green-700' : 'text-gray-500') }}">
                                        <span class="font-semibold">{{ $dayTotals['total'] }}</span>
                                        @if ($dayTotals['total'] > 0)
                                            <span class="block text-[10px] font-normal">уваж. {{ $dayTotals['excused'] }}, неуваж. {{ $dayTotals['unexcused'] }}</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="border border-gray-400 px-2 py-1 text-center font-semibold">{{ $weekTotals['total'] }}</td>
                                <td class="border border-gray-400 px-2 py-1 text-center font-semibold text-green-700">{{ $weekTotals['excused'] }}</td>
                                <td class="border border-gray-400 px-2 py-1 text-center font-semibold {{ $weekTotals['unexcused'] > 0 ? 'bg-red-100 text-red-700' : 'text-gray-500' }}">{{ $weekTotals['unexcused'] }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </div>

                        <div class="bg-white p-4 rounded-lg shadow text-sm">
                <h3 class="font-semibold mb-2">ИТОГИ ЗА НЕДЕЛЮ</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                    <div>Наряд (Н): <strong>{{ $weeklySummary['Н'] }}</strong></div>
                    <div>Болезнь (Б): <strong>{{ $weeklySummary['Б'] }}</strong></div>
                    <div>Рапорт (Р): <strong>{{ $weeklySummary['Р'] }}</strong></div>
                    <div>Прогул (П): <strong class="text-rose-700">{{ $weeklySummary['П'] }}</strong></div>
                    <div>Всего отметок: <strong>{{ $weekTotals['total'] }}</strong></div>
                    <div>Всего уваж.: <strong class="text-green-700">{{ $weekTotals['excused'] }}</strong></div>
                    <div>Всего неуваж.: <strong class="text-rose-700">{{ $weekTotals['unexcused'] }}</strong></div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg shadow text-sm">
                <h3 class="font-semibold mb-3">История изменений за неделю</h3>
                @if ($logs->isEmpty())
                    <p class="text-gray-500">Изменений за эту неделю пока нет.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left">Время</th>
                                <th class="px-3 py-2 text-left">Кто изменил</th>
                                <th class="px-3 py-2 text-left">Курсант</th>
                                <th class="px-3 py-2 text-left">Дата / Пара</th>
                                <th class="px-3 py-2 text-left">Действие</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="px-3 py-2">{{ $log->created_at?->format('d.m.Y H:i') }}</td>
                                    <td class="px-3 py-2">{{ $log->changedBy?->name ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $log->cadet_name ?? $log->journalRecord?->user?->name ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        {{ ($log->record_date ?? $log->journalRecord?->date)?->format('d.m') }} / {{ $log->lesson_number ?? $log->journalRecord?->lesson_number }} пара
                                    </td>
                                    <td class="px-3 py-2 font-medium">
                                        @if ($log->action === 'created')
                                            Добавлено: {{ $log->new_status ?? '—' }}
                                        @elseif ($log->action === 'updated')
                                            {{ $log->old_status ?? '—' }} → {{ $log->new_status ?? '—' }}
                                        @elseif ($log->action === 'deleted')
                                            {{ $log->old_status ?? '—' }} → Присутствует
                                        @else
                                            {{ $log->action }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endif
        </div>
    </div>
</x-app-layout>