<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Журнал посещаемости</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">

    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Журнал посещаемости</h1>
            <a href="{{ route('journal-grades.journal.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                + Добавить запись
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white shadow-md rounded-lg overflow-hidden">
            <table class="min-w-full leading-normal">
                <thead>
                    <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                        <th class="py-3 px-6 text-left">Дата</th>
                        <th class="py-3 px-6 text-center">Пара</th>
                        <th class="py-3 px-6 text-left">Курсант</th>
                        <th class="py-3 px-6 text-left">Группа</th>
                        <th class="py-3 px-6 text-left">Предмет</th>
                        <th class="py-3 px-6 text-center">Статус</th>
                        <th class="py-3 px-6 text-center">Действия</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 text-sm font-light">
                    @forelse($records as $record)
                        <tr class="border-b border-gray-200 hover:bg-gray-100">
                            <td class="py-3 px-6 text-left">{{ \Carbon\Carbon::parse($record->date)->format('d.m.Y') }}</td>
                            <td class="py-3 px-6 text-center">{{ $record->lesson_number }}</td>
                            <td class="py-3 px-6 text-left">
                                <div class="font-medium">{{ $record->student->name ?? 'Студент #'.$record->user_id }}</div>
                            </td>
                            <td class="py-3 px-6 text-left">{{ $record->group->name ?? '-' }}</td>
                            <td class="py-3 px-6 text-left">{{ $record->subject_name }}</td>
                            <td class="py-3 px-6 text-center">
                                @if($record->status)
                                    <!-- Если есть статус, красим его в зависимости от причины -->
                                    <span class="px-2 py-1 rounded text-xs font-bold 
                                        {{ $record->status->is_excused ? 'bg-yellow-200 text-yellow-800' : 'bg-red-200 text-red-800' }}">
                                        {{ $record->status->code }} ({{ $record->status->name }})
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-6 text-center">
                                <div class="flex item-center justify-center">
                                    <a href="{{ route('journal-grades.journal.edit', $record->id) }}" class="text-blue-500 hover:text-blue-700 mx-2">Ред.</a>
                                    <form action="{{ route('journal-grades.journal.destroy', $record->id) }}" method="POST" onsubmit="return confirm('Удалить запись?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 mx-2">Удал.</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-4 text-center text-gray-500">Записей пока нет.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>

</body>
</html>