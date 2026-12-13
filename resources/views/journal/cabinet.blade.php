<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Мой журнал
            </h2>
            <a href="{{ route('journal.documents.index') }}" class="text-sm text-indigo-600 hover:underline">
                Справки и рапорты →
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Карточка личной статистики --}}
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-medium mb-1">Личная карточка</h3>
                <p class="text-sm text-gray-500 mb-4">{{ $user->name }}</p>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                    <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                        <div class="text-xs text-gray-500">Отметок за неделю</div>
                        <div class="text-2xl font-semibold text-gray-800">{{ $weekTotals['total'] }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-green-50 border border-green-200">
                        <div class="text-xs text-green-700">Уважительных</div>
                        <div class="text-2xl font-semibold text-green-700">{{ $weekTotals['excused'] }}</div>
                    </div>
                    <div class="p-3 rounded-lg border {{ $weekTotals['unexcused'] > 0 ? 'bg-red-50 border-red-200' : 'bg-gray-50 border-gray-200' }}">
                        <div class="text-xs {{ $weekTotals['unexcused'] > 0 ? 'text-red-700' : 'text-gray-500' }}">Неуважительных</div>
                        <div class="text-2xl font-semibold {{ $weekTotals['unexcused'] > 0 ? 'text-red-700' : 'text-gray-800' }}">{{ $weekTotals['unexcused'] }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                        <div class="text-xs text-gray-500">Замечаний</div>
                        <div class="text-2xl font-semibold text-gray-800">{{ $remarksCount }}</div>
                    </div>
                    <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                        <div class="text-xs text-gray-500">Справок и рапортов</div>
                        <div class="text-2xl font-semibold text-gray-800">{{ $documentsCount }}</div>
                    </div>
                </div>

                <p class="mt-4 text-sm text-gray-600">
                    За всё время: отметок <strong>{{ $allTimeTotals['total'] }}</strong>,
                    уважительных <strong class="text-green-700">{{ $allTimeTotals['excused'] }}</strong>,
                    неуважительных <strong class="{{ $allTimeTotals['unexcused'] > 0 ? 'text-red-700' : '' }}">{{ $allTimeTotals['unexcused'] }}</strong>.
                </p>
            </div>

            {{-- Мои отметки за неделю --}}
            <div class="bg-white p-6 rounded-lg shadow overflow-x-auto">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h3 class="text-lg font-medium">Мои отметки за неделю</h3>
                    <div class="flex items-center gap-3 text-sm">
                        <a href="{{ route('journal.cabinet', ['week' => $prevWeek]) }}" class="text-indigo-600 hover:underline">← Предыдущая</a>
                        <span class="text-gray-600">{{ $weekStart->format('d.m.Y') }} — {{ $weekEnd->format('d.m.Y') }}</span>
                        <a href="{{ route('journal.cabinet', ['week' => $nextWeek]) }}" class="text-indigo-600 hover:underline">Следующая →</a>
                    </div>
                </div>

                @if ($groupId === null)
                    <p class="mb-4 text-sm text-red-600">Вы пока не прикреплены к группе. Обратитесь к куратору.</p>
                @endif

                <table class="min-w-full border-collapse border border-gray-300 text-sm">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border border-gray-300 px-3 py-2 text-left">День</th>
                            @for ($lesson = 1; $lesson <= $maxLessons; $lesson++)
                                <th class="border border-gray-300 px-2 py-2 text-center w-12">{{ $lesson }}</th>
                            @endfor
                            <th class="border border-gray-300 px-3 py-2 text-center">Итого</th>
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
                                <td class="border border-gray-300 px-3 py-2 whitespace-nowrap">
                                    {{ $day->translatedFormat('l') }}, {{ $day->format('d.m') }}
                                </td>
                                @for ($lesson = 1; $lesson <= $maxLessons; $lesson++)
                                    @if ($lesson > $dayCount)
                                        <td class="border border-gray-300 bg-gray-100"></td>
                                    @else
                                        @php
                                            $record = $recordsMap->get($dateStr . '_' . $lesson);
                                            $dayTotal += $record !== null ? 1 : 0;
                                        @endphp
                                        <td class="border border-gray-300 px-2 py-2 text-center {{ $record === null ? 'text-gray-300' : ($record->status?->is_excused ? 'bg-green-50 text-green-700 font-semibold' : 'bg-red-50 text-red-700 font-semibold') }}"
                                            title="{{ $record?->status?->name }}">
                                            {{ $record?->status?->code ?? '—' }}
                                        </td>
                                    @endif
                                @endfor
                                <td class="border border-gray-300 px-3 py-2 text-center font-semibold">{{ $dayTotal }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Расшифровка статусов --}}
                <div class="mt-4 flex flex-wrap gap-4 text-xs text-gray-600">
                    @foreach ($statuses as $status)
                        <span>
                            <strong class="{{ $status->is_excused ? 'text-green-700' : 'text-red-700' }}">{{ $status->code }}</strong>
                            — {{ $status->name }}
                        </span>
                    @endforeach
                </div>
            </div>

            {{-- Мои замечания --}}
            <div class="bg-white p-6 rounded-lg shadow overflow-x-auto">
                <h3 class="text-lg font-medium mb-4">Мои замечания</h3>
                @if ($remarks->isEmpty())
                    <p class="text-gray-500 text-sm">Замечаний нет.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left">Дата</th>
                                <th class="px-3 py-2 text-left">Замечание</th>
                                <th class="px-3 py-2 text-left">Кто выдал</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($remarks as $remark)
                                <tr class="align-top">
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $remark->date?->format('d.m.Y') }}</td>
                                    <td class="px-3 py-2 break-words">{{ $remark->text }}</td>
                                    <td class="px-3 py-2 break-words">{{ $remark->commander?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            {{-- Мои справки и рапорты --}}
            <div class="bg-white p-6 rounded-lg shadow overflow-x-auto">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium">Мои справки и рапорты</h3>
                    <a href="{{ route('journal.documents.index') }}" class="text-sm text-indigo-600 hover:underline">Все документы →</a>
                </div>
                @if ($documents->isEmpty())
                    <p class="text-gray-500 text-sm">Документов пока нет.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left">Тип</th>
                                <th class="px-3 py-2 text-left">Период</th>
                                <th class="px-3 py-2 text-left">Статус</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($documents as $document)
                                <tr>
                                    <td class="px-3 py-2">{{ $document->status?->name ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        {{ $document->date_from?->format('d.m.Y') }} — {{ $document->date_to?->format('d.m.Y') }}
                                    </td>
                                    <td class="px-3 py-2 font-medium">
                                        @if ($document->validation_status === 'approved')
                                            <span class="text-green-700">Одобрено</span>
                                        @elseif ($document->validation_status === 'rejected')
                                            <span class="text-red-600">Отклонено</span>
                                        @else
                                            <span class="text-yellow-600">На проверке</span>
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
