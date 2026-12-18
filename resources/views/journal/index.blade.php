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
                    <form method="GET" action="{{ route('journal.export') }}" class="flex flex-wrap items-end gap-2">
                        <input type="hidden" name="group_id" value="{{ $selectedGroupId }}">
                        <div>
                            <label for="export-period" class="block text-xs font-medium text-slate-600">Период</label>
                            <select id="export-period" name="period" data-export-period class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                                <option value="week">Неделя</option>
                                <option value="month">Месяц</option>
                            </select>
                        </div>
                        <div data-export-week>
                            <label for="export-week" class="block text-xs font-medium text-slate-600">Дата недели</label>
                            <input id="export-week" type="date" name="week" value="{{ $weekStart->toDateString() }}" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                        </div>
                        <div data-export-month>
                            <label for="export-month" class="block text-xs font-medium text-slate-600">Месяц</label>
                            <select id="export-month" name="month" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                                @foreach ($exportMonths as $exportMonth)
                                    <option value="{{ $exportMonth['value'] }}">{{ $exportMonth['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="px-3 py-1.5 bg-emerald-700 text-white text-sm rounded-md hover:bg-emerald-800">
                            Скачать Excel
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @php
                // Месяцы для выгрузки: от месяца открытой недели и на 11 месяцев назад
                $monthNames = ['январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'];
                $exportMonths = collect(range(0, 11))->map(function (int $back) use ($monthNames, $weekStart) {
                    $month = $weekStart->copy()->startOfMonth()->subMonths($back);

                    return [
                        'value' => $month->format('Y-m'),
                        'label' => $monthNames[$month->month - 1].' '.$month->year,
                    ];
                });
            @endphp

            @if (session('status'))
                <div class="p-3 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Сообщение о сохранении отметки без перезагрузки страницы --}}
            <div data-attendance-status hidden
                 data-class-success="p-3 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-lg text-sm"
                 data-class-error="p-3 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-lg text-sm"
                 class="p-3 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-lg text-sm"></div>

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
                                @php
                                    $cadetTotal = $cadetTotals[$cadet->id] ?? ['total' => 0, 'excused' => 0, 'unexcused' => 0];
                                    $cadetHasUnexcused = $cadetTotal['unexcused'] > 0;
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="border border-slate-300 px-2 py-1 text-center text-slate-900">{{ $index + 1 }}</td>
                                    <td data-cadet-name="{{ $cadet->id }}"
                                        data-has-unexcused="{{ $cadetHasUnexcused ? 'true' : 'false' }}"
                                        data-class-true="bg-rose-50/70 text-slate-900"
                                        data-class-false="text-slate-900"
                                        class="border border-slate-300 px-2 py-1 font-medium whitespace-nowrap {{ $cadetHasUnexcused ? 'bg-rose-50/70 text-slate-900' : 'text-slate-900' }}">{{ $cadet->name }}</td>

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
                                                        data-attendance-select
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

                                    <td data-cadet-total="{{ $cadet->id }}" class="border border-slate-300 px-2 py-1 text-center font-semibold text-slate-900">
                                        {{ $cadetTotal['total'] }}
                                    </td>
                                    <td data-cadet-excused="{{ $cadet->id }}" class="border border-slate-300 px-2 py-1 text-center text-emerald-800">
                                        {{ $cadetTotal['excused'] }}
                                    </td>
                                    <td data-cadet-unexcused="{{ $cadet->id }}"
                                        data-has-unexcused="{{ $cadetHasUnexcused ? 'true' : 'false' }}"
                                        data-class-true="bg-rose-50/70 text-rose-800"
                                        data-class-false="text-slate-500"
                                        class="border border-slate-300 px-2 py-1 text-center font-semibold {{ $cadetHasUnexcused ? 'bg-rose-50/70 text-rose-800' : 'text-slate-500' }}">
                                        {{ $cadetTotal['unexcused'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50">
                                <td colspan="2" class="border border-slate-300 px-2 py-1 text-left font-semibold text-slate-900">Итого за день</td>
                                @foreach ($days as $day)
                                    @php
                                        $dateStr = $day->toDateString();
                                        $dayTotals = $dailySummary[$dateStr] ?? ['total' => 0, 'excused' => 0, 'unexcused' => 0];
                                        $dayHasUnexcused = $dayTotals['unexcused'] > 0;
                                        $dayHasExcused = $dayTotals['excused'] > 0;
                                        $dayClass = $dayHasUnexcused ? 'bg-rose-50/70 text-rose-800' : ($dayHasExcused ? 'bg-emerald-50/70 text-emerald-800' : 'text-slate-500');
                                    @endphp
                                    <td colspan="{{ $lessonCounts[$dateStr] }}"
                                        data-day="{{ $dateStr }}"
                                        data-has-unexcused="{{ $dayHasUnexcused ? 'true' : 'false' }}"
                                        data-has-excused="{{ $dayHasExcused ? 'true' : 'false' }}"
                                        data-class-unexcused="bg-rose-50/70 text-rose-800"
                                        data-class-excused="bg-emerald-50/70 text-emerald-800"
                                        data-class-empty="text-slate-500"
                                        class="border border-slate-300 px-1 py-1 text-center {{ $dayClass }}">
                                        <span data-day-total class="font-semibold">{{ $dayTotals['total'] }}</span>
                                        <span data-day-details class="block text-[10px] font-normal" @if ($dayTotals['total'] === 0) hidden @endif>уваж. {{ $dayTotals['excused'] }}, неуваж. {{ $dayTotals['unexcused'] }}</span>
                                    </td>
                                @endforeach
                                <td data-week-total class="border border-slate-300 px-2 py-1 text-center font-semibold text-slate-900">{{ $weekTotals['total'] }}</td>
                                <td data-week-excused class="border border-slate-300 px-2 py-1 text-center font-semibold text-emerald-800">{{ $weekTotals['excused'] }}</td>
                                <td data-week-unexcused
                                    data-has-unexcused="{{ $weekTotals['unexcused'] > 0 ? 'true' : 'false' }}"
                                    data-class-true="bg-rose-50/70 text-rose-800"
                                    data-class-false="text-slate-500"
                                    class="border border-slate-300 px-2 py-1 text-center font-semibold {{ $weekTotals['unexcused'] > 0 ? 'bg-rose-50/70 text-rose-800' : 'text-slate-500' }}">{{ $weekTotals['unexcused'] }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm text-sm text-slate-900">
                <h3 class="font-semibold mb-2">ИТОГИ ЗА НЕДЕЛЮ</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                    <div>Наряд (Н): <strong data-summary-code="Н">{{ $weeklySummary['Н'] }}</strong></div>
                    <div>Болезнь (Б): <strong data-summary-code="Б">{{ $weeklySummary['Б'] }}</strong></div>
                    <div>Рапорт (Р): <strong data-summary-code="Р">{{ $weeklySummary['Р'] }}</strong></div>
                    <div>Прогул (П): <strong data-summary-code="П" class="text-rose-800">{{ $weeklySummary['П'] }}</strong></div>
                    <div>Всего отметок: <strong data-summary-total>{{ $weekTotals['total'] }}</strong></div>
                    <div>Всего уваж.: <strong data-summary-excused class="text-emerald-800">{{ $weekTotals['excused'] }}</strong></div>
                    <div>Всего неуваж.: <strong data-summary-unexcused class="text-rose-800">{{ $weekTotals['unexcused'] }}</strong></div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm text-sm">
                <h3 class="font-semibold text-slate-900 mb-3">История изменений за неделю</h3>
                <p data-log-empty class="text-slate-500" @if ($logs->isNotEmpty()) hidden @endif>Изменений за эту неделю пока нет.</p>
                <table data-log-table class="min-w-full divide-y divide-slate-200 text-xs" @if ($logs->isEmpty()) hidden @endif>
                    <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-slate-600">Время</th>
                                <th class="px-3 py-2 text-left text-slate-600">Кто изменил</th>
                                <th class="px-3 py-2 text-left text-slate-600">Курсант</th>
                                <th class="px-3 py-2 text-left text-slate-600">Дата / Пара</th>
                                <th class="px-3 py-2 text-left text-slate-600">Действие</th>
                            </tr>
                        </thead>
                    <tbody data-log-body
                           data-cell-class="px-3 py-2 text-slate-900"
                           data-cell-class-date="px-3 py-2 text-slate-700"
                           data-cell-class-last="px-3 py-2 font-medium text-slate-900"
                           class="divide-y divide-slate-200">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="px-3 py-2 text-slate-900">{{ $log->created_at?->format('d.m.Y H:i') }}</td>
                                <td class="px-3 py-2 text-slate-900">{{ $log->changedBy?->name ?? '—' }}</td>
                                <td class="px-3 py-2 text-slate-900">{{ $log->cadet_name ?? $log->journalRecord?->user?->name ?? '—' }}</td>
                                <td class="px-3 py-2 text-slate-700">
                                    {{ ($log->record_date ?? $log->journalRecord?->date)?->format('d.m') }} / {{ $log->lesson_number ?? $log->journalRecord?->lesson_number }} пара
                                </td>
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $log->actionText() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        </div>
    </div>

    {{-- Отметки без перезагрузки страницы. Собран из resources/js/journal.ts (npm run build:journal) --}}
    <script src="{{ asset('js/journal.js') }}"></script>
</x-app-layout>