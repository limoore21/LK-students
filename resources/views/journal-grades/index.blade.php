<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ведомость успеваемости</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">

    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Ведомость успеваемости</h1>
            <a href="{{ route('journal-grades.grades.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                + Выставить оценку
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white shadow-md rounded-lg overflow-hidden">
            <table class="min-w-full leading-normal">
                <thead>
                    <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                        <th class="py-3 px-6 text-left">Курсант</th>
                        <th class="py-3 px-6 text-left">Предмет</th>
                        <th class="py-3 px-6 text-center">Оценка</th>
                        <th class="py-3 px-6 text-center">Тип</th>
                        <th class="py-3 px-6 text-center">Семестр</th>
                        <th class="py-3 px-6 text-center">Действия</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 text-sm font-light">
                    @forelse($grades as $grade)
                        <tr class="border-b border-gray-200 hover:bg-gray-100">
                            <td class="py-3 px-6 text-left">
                                <div class="font-medium">{{ $grade->student->name ?? 'Студент #'.$grade->student_id }}</div>
                            </td>
                            <td class="py-3 px-6 text-left">
                                {{ $grade->subject->name ?? 'Предмет #'.$grade->subject_id }}
                            </td>
                            <td class="py-3 px-6 text-center font-bold text-lg 
                                {{ $grade->grade_value >= 4 ? 'text-green-600' : ($grade->grade_value == 3 ? 'text-yellow-600' : 'text-red-600') }}">
                                {{ $grade->grade_value }}
                            </td>
                            <td class="py-3 px-6 text-center">
                                {{ $grade->grade_type == 'current' ? 'Текущая' : 'Семестровая' }}
                            </td>
                            <td class="py-3 px-6 text-center">{{ $grade->semester }}</td>
                            <td class="py-3 px-6 text-center">
                                <div class="flex item-center justify-center">
                                    <a href="{{ route('journal-grades.grades.edit', $grade->id) }}" class="text-blue-500 hover:text-blue-700 mx-2">Ред.</a>
                                    <form action="{{ route('journal-grades.grades.destroy', $grade->id) }}" method="POST" onsubmit="return confirm('Удалить оценку?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 mx-2">Удал.</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-gray-500">Оценок пока нет.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $grades->links() }}
        </div>
    </div>

</body>
</html>