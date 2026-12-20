<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Мой журнал
            </h2>
            <a href="{{ route('journal.documents.index') }}" class="text-sm text-blue-900 hover:underline font-medium">
                Справки и рапорты →
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Карточка личной статистики --}}
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm">
                <h3 class="text-lg font-medium text-slate-900 mb-1">Личная карточка</h3>
                <p class="text-sm text-slate-500 mb-4">{{ $user->name }}</p>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-xs text-slate-500">Отметок за неделю</div>
                        <div class="text-2xl font-semibold text-slate-900">{{ $weekTotals['total'] }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-emerald-50/70 border border-emerald-200">
                        <div class="text-xs text-emerald-800">Уважительных</div>
                        <div class="text-2xl font-semibold text-emerald-800">{{ $weekTotals['excused'] }}</div>
                    </div>
                    <div class="p-3 rounded-lg border {{ $weekTotals['unexcused'] > 0 ? 'bg-rose-50/70 border-rose-200' : 'bg-slate-50 border-slate-200' }}">
                        <div class="text-xs {{ $weekTotals['unexcused'] > 0 ? 'text-rose-800' : 'text-slate-500' }}">Неуважительных</div>
                        <div class="text-2xl font-semibold {{ $weekTotals['unexcused'] > 0 ? 'text-rose-800' : 'text-slate-900' }}">{{ $weekTotals['unexcused'] }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-xs text-slate-500">Замечаний</div>
                        <div class="text-2xl font-semibold text-slate-900">{{ $remarksCount }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-xs text-slate-500">Справок и рапортов</div>
                        <div class="text-2xl font-semibold text-slate-900">{{ $documentsCount }}</div>
                    </div>
                </div>

                <p class="mt-4 text-sm text-slate-600">
                    За всё время: отметок <strong>{{ $allTimeTotals['total'] }}</strong>,
                    уважительных <strong class="text-emerald-800">{{ $allTimeTotals['excused'] }}</strong>,
                    неуважительных <strong class="{{ $allTimeTotals['unexcused'] > 0 ? 'text-rose-800' : '' }}">{{ $allTimeTotals['unexcused'] }}</strong>.
                </p>
            </div>

            {{-- Мои отметки за неделю --}}
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm overflow-x-auto">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h3 class="text-lg font-medium text-slate-900">Мои отметки за неделю</h3>
                    <div class="flex items-center gap-3 text-sm">
                        <a href="{{ route('journal.cabinet', ['week' => $prevWeek]) }}" class="text-blue-900 hover:underline">← Предыдущая</a>
                        <span class="text-slate-600">{{ $weekStart->format('d.m.Y') }} — {{ $weekEnd->format('d.m.Y') }}</span>
                        <a href="{{ route('journal.cabinet', ['week' => $nextWeek]) }}" class="text-blue-900 hover:underline">Следующая →</a>
                    </div>
                </div>

                @if ($groupId === null)
                    <p class="mb-4 text-sm text-rose-800">Вы пока не прикреплены к группе. Обратитесь к куратору.</p>
                @endif

                <table class="min-w-full border-collapse border border-slate-300 text-sm">
                    <thead>
                        <tr class="bg-slate-100">
                            <th class="border border-slate-300 px-3 py-2 text-left text-slate-700">День</th>
                            @for ($lesson = 1; $lesson <= $maxLessons; $lesson++)
                                <th class="border border-slate-300 px-2 py-2 text-center text-slate-700 w-12">{{ $lesson }}</th>
                            @endfor
                            <th class="border border-slate-300 px-3 py-2 text-center text-slate-700">Итого</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($days as $day)
                            @php
                                $dateStr = $day->toDateString();
                                $dayCount = $lessonCounts[$dateStr];
                                $dayTotal = 0;
                            @endphp
                            <tr>
                                <td class="border border-slate-300 px-3 py-2 whitespace-nowrap text-slate-900">
                                    {{ \App\Support\ScheduleDate::dayName($day) }}, {{ $day->format('d.m') }}
                                </td>
                                @for ($lesson = 1; $lesson <= $maxLessons; $lesson++)
                                    @if ($lesson > $dayCount)
                                        <td class="border border-slate-300 bg-slate-100"></td>
                                    @else
                                        @php
                                            $record = $recordsMap->get($dateStr . '_' . $lesson);
                                            $dayTotal += $record !== null ? 1 : 0;
                                        @endphp
                                        <td class="border border-slate-300 px-2 py-2 text-center {{ $record === null ? 'text-slate-300' : ($record->status?->is_excused ? 'bg-emerald-50/70 text-emerald-800 font-semibold' : 'bg-rose-50/70 text-rose-800 font-semibold') }}"
                                            title="{{ $record?->status?->name }}">
                                            {{ $record?->status?->code ?? '—' }}
                                        </td>
                                    @endif
                                @endfor
                                <td class="border border-slate-300 px-3 py-2 text-center font-semibold text-slate-900">{{ $dayTotal }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Расшифровка статусов --}}
                <div class="mt-4 flex flex-wrap gap-4 text-xs text-slate-600">
                    @foreach ($statuses as $status)
                        <span>
                            <strong class="{{ $status->is_excused ? 'text-emerald-800' : 'text-rose-800' }}">{{ $status->code }}</strong>
                            — {{ $status->name }}
                        </span>
                    @endforeach
                </div>
            </div>

            {{-- Мои замечания --}}
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm overflow-x-auto">
                <h3 class="text-lg font-medium text-slate-900 mb-4">Мои замечания</h3>
                @if ($remarks->isEmpty())
                    <p class="text-slate-500 text-sm">Замечаний нет.</p>
                @else
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-slate-600">Дата</th>
                                <th class="px-3 py-2 text-left text-slate-600">Замечание</th>
                                <th class="px-3 py-2 text-left text-slate-600">Кто выдал</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($remarks as $remark)
                                <tr class="align-top">
                                    <td class="px-3 py-2 whitespace-nowrap text-slate-900">{{ $remark->date?->format('d.m.Y') }}</td>
                                    <td class="px-3 py-2 break-words text-slate-900">{{ $remark->text }}</td>
                                    <td class="px-3 py-2 break-words text-slate-700">{{ $remark->commander?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            {{-- Мои справки и рапорты --}}
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm overflow-x-auto">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-slate-900">Мои справки и рапорты</h3>
                    <a href="{{ route('journal.documents.index') }}" class="text-sm text-blue-900 hover:underline">Все документы →</a>
                </div>
                @if ($documents->isEmpty())
                    <p class="text-slate-500 text-sm">Документов пока нет.</p>
                @else
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-slate-600">Тип</th>
                                <th class="px-3 py-2 text-left text-slate-600">Период</th>
                                <th class="px-3 py-2 text-left text-slate-600">Статус</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($documents as $document)
                                <tr>
                                    <td class="px-3 py-2 text-slate-900">{{ $document->status?->name ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-700">
                                        {{ $document->date_from?->format('d.m.Y') }} — {{ $document->date_to?->format('d.m.Y') }}
                                    </td>
                                    <td class="px-3 py-2 font-medium">
                                        @if ($document->validation_status === 'approved')
                                            <span class="text-emerald-800">Одобрено</span>
                                        @elseif ($document->validation_status === 'rejected')
                                            <span class="text-rose-800">Отклонено</span>
                                        @else
                                            <span class="text-amber-800">На проверке</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>