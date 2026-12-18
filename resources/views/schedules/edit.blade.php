<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Редактирование занятия
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <form action="" method="POST">

                <table class="min-w-full divide-y divide-slate-200 bg-white border border-slate-200 shadow-sm sm:rounded-lg overflow-hidden">
                    <tbody class="bg-white divide-y divide-slate-200">

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Тип</th>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <select name="type" required class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                                <option value="Экзамен">Экзамен</option>
                                <option value="Диф. зачёт">Диф. зачёт</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Начало</th>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <input type="datetime-local" name="starts_at" required class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Конец</th>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <input type="datetime-local" name="ends_at" required class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Формат</th>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <select name="format_type" required class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                                <option value="Офлайн">Офлайн</option>
                                <option value="Онлайн">Онлайн</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Предмет</th>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <select name="subject_id" required class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                                <option value=""></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Группа</th>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <select name="group_id" required class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                                <option value=""></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Преподаватель</th>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <select name="teacher_id" required class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                                <option value=""></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Аудитория</th>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <select name="room_id" required class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                                <option value=""></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Семестр</th>
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <input type="number" name="semester" min="1" max="12" required class="border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm text-sm">
                        </td>
                    </tr>

                    </tbody>
                </table>

                <div class="mt-4 flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">Сохранить</button>
                    <a href="@" class="px-4 py-2 bg-white border border-slate-300 text-slate-800 text-sm rounded-md hover:bg-slate-50">Отмена</a>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
