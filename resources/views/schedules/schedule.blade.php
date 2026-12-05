<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Расписание
        </h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            {{-- Блок фильтров --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900">
                    <form>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Тип</label>
                                <select class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="">Все</option>
                                    <option value="Экзамен">Экзамен</option>
                                    <option value="Диф. зачёт">Диф. зачёт</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Формат</label>
                                <select class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="">Все</option>
                                    <option value="Офлайн">Офлайн</option>
                                    <option value="Онлайн">Онлайн</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Предмет</label>
                                <select class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option value=""></option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Группа</label>
                                <select class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option value=""></option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Преподаватель</label>
                                <select class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option value=""></option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Аудитория</label>
                                <select class="w-full border-gray-300 rounded-md shadow-sm">
                                    <option value=""></option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Семестр</label>
                                <input type="number" class="w-full border-gray-300 rounded-md shadow-sm">
                            </div>

                            <div class="flex items-end">
                                <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm rounded-md">
                                    Применить
                                </button>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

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
