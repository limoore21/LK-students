<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Расписание
        </h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Тип</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Начало</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Конец</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Формат</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Предмет</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Группа</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Преподаватель</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Аудитория</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Семестр</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($schedules as $schedule)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">{{ $schedule->type }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">{{ $schedule->starts_at }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">{{ $schedule->ends_at }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">{{ $schedule->format_type }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">{{ $schedule->subject->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">{{ $schedule->group->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">{{ $schedule->teacher->full_name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">{{ $schedule->room->number }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">{{ $schedule->semester }}</td>
                        </tr>
                    @endforeach
                    </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
