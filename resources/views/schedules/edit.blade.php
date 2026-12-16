<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Редактирование занятия
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <form action="" method="POST">

                <table class="min-w-full divide-y divide-gray-200">
                    <tbody class="bg-white divide-y divide-gray-200">

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Тип</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="type" required class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="Экзамен">Экзамен</option>
                                <option value="Диф. зачёт">Диф. зачёт</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Начало</th>
                        <td class="px-6 py-4 text-sm">
                            <input type="datetime-local" name="starts_at" required class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Конец</th>
                        <td class="px-6 py-4 text-sm">
                            <input type="datetime-local" name="ends_at" required class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Формат</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="format_type" required class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="Офлайн">Офлайн</option>
                                <option value="Онлайн">Онлайн</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Предмет</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="subject_id" required class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value=""></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Группа</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="group_id" required class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value=""></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Преподаватель</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="teacher_id" required class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value=""></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Аудитория</th>
                        <td class="px-6 py-4 text-sm">
                            <select name="room_id" required class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value=""></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Семестр</th>
                        <td class="px-6 py-4 text-sm">
                            <input type="number" name="semester" min="1" max="12" required class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </td>
                    </tr>

                    </tbody>
                </table>

                <div class="mt-4 flex items-center gap-3">
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">Сохранить</button>
                    <a href="@" class="text-sm text-indigo-600 hover:underline">Отмена</a>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
