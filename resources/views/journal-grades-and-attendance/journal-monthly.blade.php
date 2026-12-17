<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Посещаемость — сводка за месяц
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Посещаемость</h1>
                    <p class="text-gray-600 text-sm mt-1">Сводка за месяц ({{ $monthName }})</p>
                </div>
                <div class="flex space-x-2">
<<<<<<< HEAD
                    <a href="{{ route('journal-grades.journal.index') }}"
                       class="px-4 py-2 text-sm rounded-md bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">
                        Недельная матрица
                    </a>
                    <a href="{{ route('journal-grades.journal.monthly') }}"
                       class="px-4 py-2 text-sm rounded-md bg-blue-600 text-white font-medium">
                        Сводка за месяц
                    </a>
                    <a href="{{ route('journal-grades.journal.monthly.export', request()->query()) }}"
                       class="px-4 py-2 text-sm rounded-md bg-green-600 text-white font-medium hover:bg-green-700">
                        Экспорт Excel
                    </a>
=======
                    <a href="{{ route('journal-grades.journal.index') }}" class="px-4 py-2 text-sm rounded-md bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Недельная матрица</a>
                    <a href="{{ route('journal-grades.journal.monthly') }}" class="px-4 py-2 text-sm rounded-md bg-indigo-600 text-white font-medium">Сводка за месяц</a>
>>>>>>> origin/develop
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg shadow">
                <form method="GET" action="{{ route('journal-grades.journal.monthly') }}"
                      class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Группа</label>
                        <select name="group_id" class="mt-1 rounded-md border-gray-300 text-sm">
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected($selectedGroupId === $group->id)>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Месяц</label>
                        <select name="month" class="mt-1 rounded-md border-gray-300 text-sm">
                            @for ($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" @selected($month == $m)>
                                    {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Год</label>
                        <select name="year" class="mt-1 rounded-md border-gray-300 text-sm">
                            @for ($y = 2024; $y <= 2027; $y++)
                                <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
<<<<<<< HEAD
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                        Показать
                    </button>
=======
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">Показать</button>
>>>>>>> origin/develop
                </form>
            </div>

            <div class="bg-white p-4 rounded-lg shadow overflow-x-auto">
                <div class="text-sm font-medium text-gray-700 mb-3">
                    {{ $monthName }} — Группа: {{ $groups->firstWhere('id', $selectedGroupId)?->name ?? '—' }}
                </div>

                @if (empty($report))
                    <p class="text-gray-500 text-sm">В выбранной группе пока нет курсантов.</p>
                @else<table class="min-w-full border-collapse border border-gray-400 text-sm">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border border-gray-400 px-2 py-2 text-center w-12">№</th>
                                <th class="border border-gray-400 px-4 py-2 text-left min-w-[220px]">
                                    Ф.И.О. курсанта
                                </th>
                                <th class="border border-gray-400 px-3 py-2 text-center">Всего занятий</th>
                                <th class="border border-gray-400 px-3 py-2 text-center">Всего пропущено</th>
<<<<<<< HEAD
                                <th class="border border-gray-400 px-3 py-2 text-center text-green-700">
                                    По уважительной
                                </th>
                                <th class="border border-gray-400 px-3 py-2 text-center text-red-700">
                                    По неуважительной
                                </th>
=======
                                <th class="border border-gray-400 px-3 py-2 text-center text-green-700">По уважительной</th>
                                <th class="border border-gray-400 px-3 py-2 text-center text-rose-700">По неуважительной</th>
>>>>>>> origin/develop
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report as $index => $row)
                                <tr class="hover:bg-gray-50">
<<<<<<< HEAD
                                    <td class="border border-gray-400 px-2 py-1 text-center">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="border border-gray-400 px-4 py-1 font-medium whitespace-nowrap">
                                        {{ $row['cadet']->name }}
                                    </td>
                                    <td class="border border-gray-400 px-3 py-1 text-center">
                                        {{ $row['total_lessons'] }}
                                    </td>
                                    <td class="border border-gray-400 px-3 py-1 text-center font-semibold text-orange-600">
                                        {{ $row['total_missed'] }}
                                    </td>
                                    <td class="border border-gray-400 px-3 py-1 text-center text-green-700">
                                        {{ $row['excused'] }}
                                    </td>
                                    <td class="border border-gray-400 px-3 py-1 text-center text-red-700 font-semibold">
                                        {{ $row['unexcused'] }}
                                    </td>
=======
                                    <td class="border border-gray-400 px-2 py-1 text-center">{{ $index + 1 }}</td>
                                    <td class="border border-gray-400 px-4 py-1 font-medium whitespace-nowrap">{{ $row['cadet']->name }}</td>
                                    <td class="border border-gray-400 px-3 py-1 text-center">{{ $row['total_lessons'] }}</td>
                                    <td class="border border-gray-400 px-3 py-1 text-center font-semibold text-amber-700">{{ $row['total_missed'] }}</td>
                                    <td class="border border-gray-400 px-3 py-1 text-center text-green-700">{{ $row['excused'] }}</td>
                                    <td class="border border-gray-400 px-3 py-1 text-center text-rose-700 font-semibold">{{ $row['unexcused'] }}</td>
>>>>>>> origin/develop
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>