<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Посещение и успеваемость курсантов за неделю
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('journal.remarks.index') }}" class="px-3 py-1.5 bg-amber-50 text-amber-900 border border-amber-200 text-sm rounded-md hover:bg-amber-100">
                    Замечания
                </a>
                <a href="{{ route('journal.documents.index') }}" class="px-3 py-1.5 bg-blue-50 text-blue-900 border border-blue-200 text-sm rounded-md hover:bg-blue-100">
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
                <div class="p-3 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($groups->isEmpty())
                <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm">
                    <h3 class="text-lg font-medium text-slate-900 mb-2">Нет доступных групп</h3>
                    <p class="text-sm text-slate-600">
                        Журнал нельзя открыть, потому что за вами не закреплена ни одна группа.
                        Командир роты видит группы своей роты. Если группа есть в системе, но вы её не видите,
                        значит, она относится к другой роте или рота не закреплена за вами.
                        Обратитесь к администратору.
                    </p>
                </div>
            @else
                @if ($errors->any())
                    <div class="p-3 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-lg text-sm">
                        {{ $errors->first() }}
                    </div>
                @endif

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm">
                <form method="GET" action="{{ route('journal.index') }}" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Группа</label>
                        <select name="group_id" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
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
                        <label class="block text-sm font-medium text-slate-700">Неделя</label>
                        <input type="date" name="week" value="{{ $weekStart->toDateString() }}" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                    </div>

                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">
                        Показать
                    </button>
                </form>
                @if (in_array(auth()->user()->role, ['sergeant', 'commander', 'admin'], true))
                <form method="POST" action="{{ route('journal.day-signatures.store') }}" class="flex flex-wrap gap-4 items-end mt-4 pt-4 border-t border-slate-200">
                    @csrf
                    <input type="hidden" name="group_id" value="{{ $selectedGroupId }}">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Учебный день для подписи</label>
                        <input type="date" name="date" value="{{ $weekStart->toDateString() }}" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-emerald-700 text-white text-sm rounded-md hover:bg-emerald-800">
                        Подписать день
                    </button>
                    <span class="text-xs text-slate-500">Старшина подписывает день первым, затем командир роты.</span>
                </form>
                @endif
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-800 mb-3">Подписи за неделю</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($days as $day)
                        @php $sig = $signatures->get($day->toDateString()); @endphp
                        <div class="border border-slate-200 rounded-md p-3 text-sm">
                            <div class="font-medium text-slate-900 mb-1">
                                {{ $day->translatedFormat('l') }}, {{ $day->format('d.m.Y') }}
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <span class="text-xs px-2 py-0.5 rounded {{ $sig?->sergeant_signed_at ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                    Старшина: {{ $sig?->sergeant_signed_at ? 'подписано' : 'не подписано' }}
                                </span>
                                <span class="text-xs px-2 py-0.5 rounded {{ $sig?->commander_signed_at ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'bg-slate-100 text-slate-600' }}">
                                    Командир: {{ $sig?->commander_signed_at ? 'подписано' : 'не подписано' }}
                                </span>
                            </div>
                            @if ($sig?->sergeant_signed_at)
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $sig->sergeant?->name ?? '—' }}, {{ $sig->sergeant_signed_at->format('d.m.Y H:i') }}
                                </div>
                            @endif
                            @if ($sig?->commander_signed_at)
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $sig->commander?->name ?? '—' }}, {{ $sig->commander_signed_at->format('d.m.Y H:i') }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm overflow-x-auto">
                <div class="text-sm font-medium text-slate-700 mb-3">
                    Неделя: {{ $weekStart->format('d.m.Y') }} — {{ $weekEnd->format('d.m.Y') }}
                </div>

                @if ($lockedDays)
                    <div class="text-xs text-slate-500 mb-3">
                        Закрытые клетки не редактируются: старшина может менять отметки только в день занятия и до подписи командира.
                    </div>
                @endif

                @if ($cadets->isEmpty())
                    <p class="text-slate-500 text-sm">В выбранной группе пока нет курсантов.</p>
                @else
                    <table class="min-w-full border-collapse border border-slate-300 text-xs">
                        <thead>
                            <tr class="bg-slate-100">
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-center text-slate-700">№</th>
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-left text-slate-700 min-w-[160px]">Курсант</th>
                                @foreach ($days as $day)
                                    <th colspan="{{ $lessonCounts[$day->toDateString()] }}" class="border border-slate-300 px-1 py-1 text-center text-slate-700 uppercase">
                                        {{ $day->translatedFormat('l') }}<br>
                                        <span class="font-normal text-slate-600">{{ $day->format('d.m') }}</span>
                                        @php $sig = $signatures->get($day->toDateString()); @endphp
                                        @if ($sig?->sergeant_signed_at)
                                            <span title="Старшина: {{ $sig->sergeant?->name ?? '—' }}, {{ $sig->sergeant_signed_at->format('d.m.Y H:i') }}" class="ml-1 inline-block px-1 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px]">С</span>
                                        @endif
                                        @if ($sig?->commander_signed_at)
                                            <span title="Командир: {{ $sig->commander?->name ?? '—' }}, {{ $sig->commander_signed_at->format('d.m.Y H:i') }}" class="ml-1 inline-block px-1 rounded bg-blue-50 text-blue-900 border border-blue-200 text-[10px]">К</span>
                                        @endif
                                    </th>
                                @endforeach
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-center text-slate-700">Всего</th>
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-center text-slate-700">Уваж.</th>
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-center text-slate-700">Неуваж.</th>
                            </tr>
                            <tr class="bg-slate-50">
                                @foreach ($days as $day)
                                    @for ($lesson = 1; $lesson <= $lessonCounts[$day->toDateString()]; $lesson++)
                                        <th class="border border-slate-300 px-1 py-1 text-center text-slate-700 w-10">{{ $lesson }}</th>
                                    @endfor
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cadets as $index => $cadet)
                                <tr class="hover:bg-slate-50">
                                    <td class="border border-slate-300 px-2 py-1 text-center text-slate-900">{{ $index + 1 }}</td>
                                    <td class="border border-slate-300 px-2 py-1 font-medium whitespace-nowrap {{ ($cadetTotals[$cadet->id]['unexcused'] ?? 0) > 0 ? 'bg-rose-50/70 text-slate-900' : 'text-slate-900' }}">{{ $cadet->name }}</td>

                                    @foreach ($days as $day)
                                        @php
                                            $dateStr = $day->toDateString();
                                            $lockReason = $lockedDays[$dateStr] ?? null;
                                        @endphp
                                        @for ($lesson = 1; $lesson <= $lessonCounts[$day->toDateString()]; $lesson++)
                                            @php
                                                $record = $recordsMap->get("{$cadet->id}_{$dateStr}_{$lesson}");
                                            @endphp
                                            <td class="border border-slate-300 p-0 text-center">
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
                                                        class="w-full border-0 bg-transparent bg-none appearance-none text-center text-xs text-slate-900 py-1 px-0 focus:ring-0 cursor-pointer"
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

                                    <td class="border border-slate-300 px-2 py-1 text-center font-semibold text-slate-900">
                                        {{ $cadetTotals[$cadet->id]['total'] ?? 0 }}
                                    </td>
                                    <td class="border border-slate-300 px-2 py-1 text-center text-emerald-800">
                                        {{ $cadetTotals[$cadet->id]['excused'] ?? 0 }}
                                    </td>
                                    <td class="border border-slate-300 px-2 py-1 text-center font-semibold {{ ($cadetTotals[$cadet->id]['unexcused'] ?? 0) > 0 ? 'bg-rose-50/70 text-rose-800' : 'text-slate-500' }}">
                                        {{ $cadetTotals[$cadet->id]['unexcused'] ?? 0 }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50">
                                <td colspan="2" class="border border-slate-300 px-2 py-1 text-left font-semibold text-slate-900">Итого за день</td>
                                @foreach ($days as $day)
                                    @php $dayTotals = $dailySummary[$day->toDateString()] ?? ['total' => 0, 'excused' => 0, 'unexcused' => 0]; @endphp
                                    <td colspan="{{ $lessonCounts[$day->toDateString()] }}" class="border border-slate-300 px-1 py-1 text-center {{ $dayTotals['unexcused'] > 0 ? 'bg-rose-50/70 text-rose-800' : ($dayTotals['excused'] > 0 ? 'bg-emerald-50/70 text-emerald-800' : 'text-slate-500') }}">
                                        <span class="font-semibold">{{ $dayTotals['total'] }}</span>
                                        @if ($dayTotals['total'] > 0)
                                            <span class="block text-[10px] font-normal">уваж. {{ $dayTotals['excused'] }}, неуваж. {{ $dayTotals['unexcused'] }}</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="border border-slate-300 px-2 py-1 text-center font-semibold text-slate-900">{{ $weekTotals['total'] }}</td>
                                <td class="border border-slate-300 px-2 py-1 text-center font-semibold text-emerald-800">{{ $weekTotals['excused'] }}</td>
                                <td class="border border-slate-300 px-2 py-1 text-center font-semibold {{ $weekTotals['unexcused'] > 0 ? 'bg-rose-50/70 text-rose-800' : 'text-slate-500' }}">{{ $weekTotals['unexcused'] }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm text-sm text-slate-900">
                <h3 class="font-semibold mb-2">ИТОГИ ЗА НЕДЕЛЮ</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                    <div>Наряд (Н): <strong>{{ $weeklySummary['Н'] }}</strong></div>
                    <div>Болезнь (Б): <strong>{{ $weeklySummary['Б'] }}</strong></div>
                    <div>Рапорт (Р): <strong>{{ $weeklySummary['Р'] }}</strong></div>
                    <div>Прогул (П): <strong class="text-rose-800">{{ $weeklySummary['П'] }}</strong></div>
                    <div>Всего отметок: <strong>{{ $weekTotals['total'] }}</strong></div>
                    <div>Всего уваж.: <strong class="text-emerald-800">{{ $weekTotals['excused'] }}</strong></div>
                    <div>Всего неуваж.: <strong class="text-rose-800">{{ $weekTotals['unexcused'] }}</strong></div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm text-sm">
                <h3 class="font-semibold text-slate-900 mb-3">История изменений за неделю</h3>
                @if ($logs->isEmpty())
                    <p class="text-slate-500">Изменений за эту неделю пока нет.</p>
                @else
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-slate-600">Время</th>
                                <th class="px-3 py-2 text-left text-slate-600">Кто изменил</th>
                                <th class="px-3 py-2 text-left text-slate-600">Курсант</th>
                                <th class="px-3 py-2 text-left text-slate-600">Дата / Пара</th>
                                <th class="px-3 py-2 text-left text-slate-600">Действие</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="px-3 py-2 text-slate-900">{{ $log->created_at?->format('d.m.Y H:i') }}</td>
                                    <td class="px-3 py-2 text-slate-900">{{ $log->changedBy?->name ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-900">{{ $log->cadet_name ?? $log->journalRecord?->user?->name ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-700">
                                        {{ ($log->record_date ?? $log->journalRecord?->date)?->format('d.m') }} / {{ $log->lesson_number ?? $log->journalRecord?->lesson_number }} пара
                                    </td>
                                    <td class="px-3 py-2 font-medium text-slate-900">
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