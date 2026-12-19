<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Посещаемость — недельная матрица
        </h2>
    </x-slot>

    @php
        $canEdit = in_array(Auth::user()->role, ['curator', 'admin', 'teacher'], true);
    @endphp

    <div class="py-6">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Посещаемость</h1>
                    <p class="text-slate-600 text-sm mt-1">
                        Недельная матрица @if(!$canEdit) (только просмотр) @endif
                    </p>
                </div>
                <div class="flex space-x-2">
                    <a href="{{ route('journal-grades.journal.index') }}" class="px-4 py-2 text-sm rounded-md bg-slate-900 text-white font-medium hover:bg-black">Недельная матрица</a>
                    <a href="{{ route('journal-grades.journal.monthly') }}" class="px-4 py-2 text-sm rounded-md bg-white border border-slate-300 text-slate-800 hover:bg-slate-50">Сводка за месяц</a>
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm">
                <form method="GET" action="{{ route('journal-grades.journal.index') }}" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Группа</label>
                        <select name="group_id" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                            @forelse ($groups as $group)
                                <option value="{{ $group->id }}" @selected($selectedGroupId === $group->id)>{{ $group->name }}</option>
                            @empty
                                <option value="">Групп нет</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Неделя</label>
                        <input type="date" name="week" value="{{ $weekStart->toDateString() }}" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">Показать</button>
                </form>
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm overflow-x-auto">
                <div class="text-sm font-medium text-slate-700 mb-3">
                    Неделя: {{ $weekStart->format('d.m.Y') }} — {{ $weekEnd->format('d.m.Y') }}
                </div>

                @if ($cadets->isEmpty())
                    <p class="text-slate-500 text-sm">В выбранной группе пока нет курсантов.</p>
                @else
                    <table class="min-w-full border-collapse border border-slate-300 text-xs">
                        <thead>
                            <tr class="bg-slate-100">
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-center text-slate-700">№</th>
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-left text-slate-700 min-w-[160px]">Курсант</th>
                                @foreach ($days as $day)
                                    <th colspan="6" class="border border-slate-300 px-1 py-1 text-center text-slate-700 uppercase">
                                        {{ $day->translatedFormat('l') }}<br>
                                        <span class="font-normal text-slate-600">{{ $day->format('d.m') }}</span>
                                    </th>
                                @endforeach
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-center text-slate-700">Всего</th>
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-center text-slate-700">Уваж.</th>
                                <th rowspan="2" class="border border-slate-300 px-2 py-1 text-center text-slate-700">Неуваж.</th>
                            </tr>
                            <tr class="bg-slate-50">
                                @foreach ($days as $day)
                                    @for ($lesson = 1; $lesson <= 6; $lesson++)
                                        <th class="border border-slate-300 px-1 py-1 text-center text-slate-700 w-10">{{ $lesson }}</th>
                                    @endfor
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cadets as $index => $cadet)
                                <tr class="hover:bg-slate-50"
                                    x-data="{
                                        total: {{ $cadetTotals[$cadet->id]['total'] ?? 0 }},
                                        excused: {{ $cadetTotals[$cadet->id]['excused'] ?? 0 }},
                                        unexcused: {{ $cadetTotals[$cadet->id]['unexcused'] ?? 0 }}
                                    }">
                                    <td class="border border-slate-300 px-2 py-1 text-center text-slate-900">{{ $index + 1 }}</td>
                                    <td class="border border-slate-300 px-2 py-1 font-medium whitespace-nowrap text-slate-900">{{ $cadet->name }}</td>

                                    @foreach ($days as $day)
                                        @php $dateStr = $day->toDateString(); @endphp
                                        @for ($lesson = 1; $lesson <= 6; $lesson++)
                                            @php
                                                $record = $recordsMap->get("{$cadet->id}_{$dateStr}_{$lesson}");
                                                $isExcused = $record?->status?->is_excused;
                                                $initialType = $record ? ($isExcused ? 'excused' : 'unexcused') : 'none';
                                            @endphp
                                            <td class="border border-slate-300 p-0 text-center">
                                                @if($canEdit)
                                                    <form x-data="{
                                                            currentType: '{{ $initialType }}',
                                                            saved: false,
                                                            error: false
                                                        }"
                                                        @submit.prevent
                                                        @change="
                                                            let newVal = $event.target.value;
                                                            let isExcused = $event.target.options[$event.target.selectedIndex].getAttribute('data-excused');
                                                            let newType = newVal === '' ? 'none' : (isExcused === '1' ? 'excused' : 'unexcused');

                                                            if (currentType === 'excused') { excused--; total--; }
                                                            if (currentType === 'unexcused') { unexcused--; total--; }

                                                            if (newType === 'excused') { excused++; total++; }
                                                            if (newType === 'unexcused') { unexcused++; total++; }

                                                            currentType = newType;

                                                            fetch('{{ route('journal-grades.journal.attendance.store') }}', {
                                                              method: 'POST',
                                                              headers: {
                                                                  'Content-Type': 'application/json',
                                                                  'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                                  'Accept': 'application/json'
                                                              },
                                                              body: JSON.stringify({
                                                                  user_id: {{ $cadet->id }},
                                                                  group_id: {{ $selectedGroupId }},
                                                                  date: '{{ $dateStr }}',
                                                                  lesson_number: {{ $lesson }},
                                                                  subject_name: 'Занятие {{ $lesson }}',
                                                                  status_id: newVal || null
                                                              })
                                                          }).then(res => {
                                                              if(res.ok) {
                                                                  saved = true;
                                                                  setTimeout(() => saved = false, 1000);
                                                              } else {
                                                                  error = true;
                                                                  setTimeout(() => error = false, 2000);
                                                              }
                                                          });
                                                          ">
                                                        @csrf
                                                        <select name="status_id"
                                                                class="w-full border-0 bg-transparent appearance-none text-center text-xs text-slate-900 py-1 px-0 focus:ring-0 cursor-pointer transition-colors duration-300"
                                                                :class="saved ? 'bg-emerald-100 text-emerald-800' : (error ? 'bg-rose-100 text-rose-800' : '')">
                                                            <option value="">—</option>
                                                            @foreach ($statuses as $status)
                                                                <option value="{{ $status->id }}"
                                                                        data-excused="{{ $status->is_excused }}"
                                                                        @selected($record?->status_id === $status->id)>
                                                                    {{ $status->code }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </form>
                                                @else
                                                    <span class="block py-1 text-xs text-slate-900 font-semibold">
                                                        {{ $record?->status?->code ?? '—' }}
                                                    </span>
                                                @endif
                                            </td>
                                        @endfor
                                    @endforeach

                                    <td class="border border-slate-300 px-2 py-1 text-center font-semibold text-slate-900" x-text="total"></td>
                                    <td class="border border-slate-300 px-2 py-1 text-center text-emerald-800" x-text="excused"></td>
                                    <td class="border border-slate-300 px-2 py-1 text-center text-rose-800 font-semibold" x-text="unexcused"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>