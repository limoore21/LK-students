<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Расписание
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="overflow-x-auto bg-white border border-slate-200 shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Тип</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Начало</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Конец</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Формат</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Предмет</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Группа</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Преподаватель</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Аудитория</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Семестр</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase tracking-wider">Действия</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900"></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900"></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900"></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900"></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900"></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900"></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900"></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900"></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900"></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <form action="@" method="POST">
                                <button type="submit" class="text-rose-700 hover:underline">Удалить</button>
                            </form>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
