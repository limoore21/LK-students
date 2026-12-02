<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Электронный старшинский журнал
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-lg">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white p-6 rounded-lg shadow">
                <form method="GET" action="{{ route('journal.index') }}" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Группа</label>
                        <select name="group_id" class="mt-1 rounded-md border-gray-300">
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
                        <label class="block text-sm font-medium text-gray-700">Неделя (дата)</label>
                        <input type="date" name="week" value="{{ $weekStart->toDateString() }}" class="mt-1 rounded-md border-gray-300">
                    </div>

                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                        Показать
                    </button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-medium mb-4">
                    Записи за неделю: {{ $weekStart->format('d.m.Y') }} — {{ $weekEnd->format('d.m.Y') }}
                </h3>

                @if ($records->isEmpty())
                    <p class="text-gray-500">За эту неделю отметок об отсутствии нет (все присутствуют).</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left">Дата</th>
                                <th class="px-4 py-2 text-left">Пара</th>
                                <th class="px-4 py-2 text-left">Курсант</th>
                                <th class="px-4 py-2 text-left">Предмет</th>
                                <th class="px-4 py-2 text-left">Статус</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($records as $record)
                                <tr>
                                    <td class="px-4 py-2">{{ $record->date?->format('d.m.Y') }}</td>
                                    <td class="px-4 py-2">{{ $record->lesson_number }}</td>
                                    <td class="px-4 py-2">{{ $record->user?->name ?? '—' }}</td>
                                    <td class="px-4 py-2">{{ $record->subject_name }}</td>
                                    <td class="px-4 py-2 font-semibold">{{ $record->status?->code ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>