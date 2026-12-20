<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            {{ __('Шаблоны расписания звонков') }}
        </h2>
    </x-slot>

    @php
        $canEdit = auth()->check() && auth()->user()->role === 'study_office';
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-slate-200">
                <div class="p-6 text-slate-900">

                    @if(session('success'))
                        <div class="mb-4 px-4 py-3 rounded bg-emerald-50/70 border border-emerald-200 text-emerald-800 font-medium">{{ session('success') }}</div>
                    @endif

                    <div class="mb-4 flex gap-2 flex-wrap items-center">
                        <a href="{{ route('dashboard') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 font-semibold py-2 px-4 rounded whitespace-nowrap transition">
                            ← На главную
                        </a>
                        @if($canEdit)
                            <a href="{{ route('bells.templates.create') }}" class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-4 rounded whitespace-nowrap transition">+ Добавить шаблон</a>
                            <a href="{{ route('bells.changes.create') }}" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold py-2 px-4 rounded whitespace-nowrap transition">Изменить звонки на дату</a>
                        @endif
                        <a href="{{ route('bells.print') }}" target="_blank" class="bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 font-semibold py-2 px-4 rounded whitespace-nowrap transition">Печать расписания</a>
                        <a href="{{ route('bells.print.pdf') }}" target="_blank" class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-4 rounded whitespace-nowrap transition">Скачать PDF</a>
                    </div>

                    <table class="min-w-full divide-y divide-slate-200 mt-4 border border-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Название</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">По умолчанию</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Кол-во звонков</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Действия</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            @forelse($templates as $template)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $template->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $template->name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $template->is_default ? 'Да' : 'Нет' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $template->slots->count() }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    @if($canEdit)
                                        <a href="{{ route('bells.templates.edit', $template) }}" class="text-blue-900 hover:underline">Редактировать</a>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-slate-500">Шаблонов пока нет.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>

                    @if($defaultTemplate)
                        <h3 class="text-xl font-bold text-slate-900 mt-8 mb-4">
                            Расписание звонков: {{ $defaultTemplate->name }}
                        </h3>
                        <table class="min-w-full divide-y divide-slate-200 border border-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Пара</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Начало</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Конец</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Перерыв (мин)</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @forelse($defaultTemplate->slots->sortBy('start_time') as $slot)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $slot->pair_number == 0 ? 'Классный час' : $slot->pair_number }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $slot->break_minutes }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-center text-slate-500">Звонки не добавлены.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    @else
                        <p class="mt-8 text-slate-500">Шаблонов расписания звонков пока нет.</p>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>