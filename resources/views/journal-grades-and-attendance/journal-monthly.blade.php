<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Посещаемость — сводка за месяц
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('error'))
                <div class="bg-rose-50 border border-rose-300 text-rose-800 px-4 py-3 rounded-lg text-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Посещаемость</h1>
                    <p class="text-slate-600 text-sm mt-1">Сводка за месяц ({{ $monthName }})</p>
                </div>
                <div class="flex space-x-2">
                    <a href="{{ route('journal-grades.journal.index') }}"
                       class="px-4 py-2 text-sm rounded-md bg-white border border-slate-300 text-slate-800 hover:bg-slate-50">
                        Недельная матрица
                    </a>
                    <a href="{{ route('journal-grades.journal.monthly') }}"
                       class="px-4 py-2 text-sm rounded-md bg-slate-900 text-white font-medium hover:bg-black">
                        Сводка за месяц
                    </a>

                    @if($groups->isNotEmpty() && $selectedGroupId)
                        <a href="{{ route('journal-grades.journal.monthly.export', [
                                'group_id' => $selectedGroupId,
                                'month' => $month,
                                'year' => $year,
                            ]) }}"
                           class="px-4 py-2 text-sm rounded-md bg-emerald-700 text-white font-medium hover:bg-emerald-800">
                            Экспорт Excel
                        </a>
                    @else
                        <span class="px-4 py-2 text-sm rounded-md bg-slate-100 text-slate-500 border border-slate-200">
                            Групп нет
                        </span>
                    @endif
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm">
                <form method="GET" action="{{ route('journal-grades.journal.monthly') }}"
                      class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Группа</label>
                        <select name="group_id" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                            @forelse ($groups as $group)
                                <option value="{{ $group->id }}" @selected($selectedGroupId === $group->id)>
                                    {{ $group->name }}
                                </option>
                            @empty
                                <option value="">Групп нет</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Месяц</label>
                        <select name="month" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                            @for ($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" @selected($month == $m)>
                                    {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Год</label>
                        <select name="year" class="mt-1 rounded-md border-slate-300 focus:border-blue-900 focus:ring-blue-900 text-sm">
                            @for ($y = 2024; $y <= 2027; $y++)
                                <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <button type="submit"
                            class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">
                        Показать
                    </button>
                </form>
            </div>

            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm overflow-x-auto">
                <div class="text-sm font-medium text-slate-700 mb-3">
                    {{ $monthName }} — Группа: {{ $groups->firstWhere('id', $selectedGroupId)?->name ?? 'Групп нет' }}
                </div>

                @if (empty($report))
                    <p class="text-slate-500 text-sm">Групп нет или в выбранной группе пока нет курсантов.</p>
                @else
                    <table class="min-w-full border-collapse border border-slate-300 text-sm">
                        <thead>
                            <tr class="bg-slate-100">
                                <th class="border border-slate-300 px-2 py-2 text-center text-slate-700 w-12">№</th>
                                <th class="border border-slate-300 px-4 py-2 text-left text-slate-700 min-w-[220px]">
                                    Ф.И.О. курсанта
                                </th>
                                <th class="border border-slate-300 px-3 py-2 text-center text-slate-700">Всего занятий</th>
                                <th class="border border-slate-300 px-3 py-2 text-center text-slate-700">Всего пропущено</th>
                                <th class="border border-slate-300 px-3 py-2 text-center text-emerald-800">
                                    По уважительной
                                </th>
                                <th class="border border-slate-300 px-3 py-2 text-center text-rose-800">
                                    По неуважительной
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report as $index => $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="border border-slate-300 px-2 py-1 text-center text-slate-900">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="border border-slate-300 px-4 py-1 font-medium whitespace-nowrap text-slate-900">
                                        {{ $row['cadet']->name }}
                                    </td>
                                    <td class="border border-slate-300 px-3 py-1 text-center text-slate-900">
                                        {{ $row['total_lessons'] }}
                                    </td>
                                    <td class="border border-slate-300 px-3 py-1 text-center font-semibold text-amber-800">
                                        {{ $row['total_missed'] }}
                                    </td>
                                    <td class="border border-slate-300 px-3 py-1 text-center text-emerald-800">
                                        {{ $row['excused'] }}
                                    </td>
                                    <td class="border border-slate-300 px-3 py-1 text-center text-rose-800 font-semibold">
                                        {{ $row['unexcused'] }}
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