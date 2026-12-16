<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Посещаемость — недельная матрица
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Посещаемость</h1>
                    <p class="text-gray-600 text-sm mt-1">Недельная матрица</p>
                </div>
                <div class="flex space-x-2">
                    <a href="{{ route('journal-grades.journal.index') }}" class="px-4 py-2 text-sm rounded-md bg-indigo-600 text-white font-medium">Недельная матрица</a>
                    <a href="{{ route('journal-grades.journal.monthly') }}" class="px-4 py-2 text-sm rounded-md bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Сводка за месяц</a>
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg shadow">
                <form method="GET" action="{{ route('journal-grades.journal.index') }}" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Группа</label>
                        <select name="group_id" class="mt-1 rounded-md border-gray-300 text-sm">
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected($selectedGroupId === $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Неделя</label>
                        <input type="date" name="week" value="{{ $weekStart->toDateString() }}" class="mt-1 rounded-md border-gray-300 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">Показать</button>
                </form>
            </div>

            <div class="bg-white p-4 rounded-lg shadow overflow-x-auto">
                <div class="text-sm font-medium text-gray-700 mb-3">
                    Неделя: {{ $weekStart->format('d.m.Y') }} — {{ $weekEnd->format('d.m.Y') }}
                </div>

                @if ($cadets->isEmpty())
                    <p class="text-gray-500 text-sm">В выбранной группе пока нет курсантов.</p>
                @else
                    <table class="min-w-full border-collapse border border-gray-400 text-xs">
                        <thead>
                            <tr class="bg-gray-100">
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-center">№</th>
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-left min-w-[160px]">Курсант</th>
                                @foreach ($days as $day)
                                    <th colspan="6" class="border border-gray-400 px-1 py-1 text-center uppercase">
                                        {{ $day->translatedFormat('l') }}<br>
                                        <span class="font-normal text-gray-600">{{ $day->format('d.m') }}</span>
                                    </th>
                                @endforeach
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-center">Всего</th>
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-center">Уваж.</th>
                                <th rowspan="2" class="border border-gray-400 px-2 py-1 text-center">Неуваж.</th>
                            </tr>
                            <tr class="bg-gray-50">
                                @foreach ($days as $day)
                                    @for ($lesson = 1; $lesson <= 6; $lesson++)
                                        <th class="border border-gray-400 px-1 py-1 text-center w-10">{{ $lesson }}</th>
                                    @endfor
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cadets as $index => $cadet)
                                <tr class="hover:bg-gray-50" 
                                    x-data="{ 
                                        total: {{ $cadetTotals[$cadet->id]['total'] ?? 0 }}, 
                                        excused: {{ $cadetTotals[$cadet->id]['excused'] ?? 0 }}, 
                                        unexcused: {{ $cadetTotals[$cadet->id]['unexcused'] ?? 0 }} 
                                    }">
                                    <td class="border border-gray-400 px-2 py-1 text-center">{{ $index + 1 }}</td>
                                    <td class="border border-gray-400 px-2 py-1 font-medium whitespace-nowrap">{{ $cadet->name }}</td>

                                    @foreach ($days as $day)
                                        @php $dateStr = $day->toDateString(); @endphp
                                        @for ($lesson = 1; $lesson <= 6; $lesson++)
                                            @php
                                                $record = $recordsMap->get("{$cadet->id}_{$dateStr}_{$lesson}");
                                                $isExcused = $record?->status?->is_excused;
                                                $initialType = $record ? ($isExcused ? 'excused' : 'unexcused') : 'none';
                                            @endphp
                                            <td class="border border-gray-400 p-0 text-center">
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
                                                            class="w-full border-0 bg-transparent appearance-none text-center text-xs py-1 px-0 focus:ring-0 cursor-pointer transition-colors duration-300"
                                                            :class="saved ? 'bg-green-200' : (error ? 'bg-red-200' : '')">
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
                                            </td>
                                        @endfor
                                    @endforeach

                                    <td class="border border-gray-400 px-2 py-1 text-center font-semibold" x-text="total"></td>
                                    <td class="border border-gray-400 px-2 py-1 text-center text-green-700" x-text="excused"></td>
                                    <td class="border border-gray-400 px-2 py-1 text-center text-rose-700 font-semibold" x-text="unexcused"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>