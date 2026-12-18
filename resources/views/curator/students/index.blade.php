<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Управление курсантами
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-md">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-slate-200 p-6">
                <h3 class="text-lg font-bold text-slate-900 mb-6">Список курсантов</h3>

                @if($students->isEmpty())
                    <p class="text-slate-600 text-center py-8">Пока нет зарегистрированных курсантов.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">Имя (логин)</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">ФИО</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">Группа</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">Действия</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @foreach($students as $student)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900">
                                        {{ $student->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                        {{ $student->email }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                        @if($student->profile)
                                            {{ $student->profile->last_name }} {{ $student->profile->first_name }} {{ $student->profile->middle_name }}
                                        @else
                                            <span class="text-amber-700">Не заполнено</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                        {{ $student->profile ? $student->profile->group_name : '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="{{ route('curator.students.edit', $student) }}"
                                           class="text-blue-900 hover:underline">
                                            Редактировать
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="mt-6">
                    <a href="{{ route('dashboard') }}" class="text-blue-900 hover:underline">← Назад на главную</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>