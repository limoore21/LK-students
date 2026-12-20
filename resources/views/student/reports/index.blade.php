<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900 text-sm font-medium">
                    &larr; На главную
                </a>
                <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                    {{ __('Мои рапорты') }}
                </h2>
            </div>
            <a href="{{ route('student.reports.create') }}" class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-4 rounded-md text-sm transition">
                + Подать рапорт
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-md shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-md shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg">
                @if($reports->isEmpty())
                    <div class="p-6 text-slate-900">
                        <p class="text-slate-500 text-center py-8">У вас пока нет рапортов.</p>
                    </div>
                @else
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Номер</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Тип</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Тема</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Статус</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Дата</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            @foreach($reports as $report)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">
                                        {{ $report->registration_number }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">
                                        {{ $report->reportType->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-900">
                                        {{ $report->subject }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full border
                                            @if($report->status === 'approved') bg-emerald-50 text-emerald-800 border-emerald-200
                                            @elseif($report->status === 'rejected') bg-rose-50 text-rose-800 border-rose-200
                                            @elseif($report->status === 'returned') bg-amber-50 text-amber-800 border-amber-200
                                            @elseif($report->status === 'needs_clarification') bg-yellow-50 text-yellow-800 border-yellow-200
                                            @elseif($report->status === 'pending_head_approval') bg-indigo-50 text-indigo-800 border-indigo-200
                                            @elseif($report->status === 'sent') bg-slate-50 text-slate-800 border-slate-200
                                            @else bg-blue-50 text-blue-900 border-blue-200
                                            @endif">
                                            @switch($report->status)
                                                @case('sent') Отправлен @break
                                                @case('pending_approval') На согласовании @break
                                                @case('pending_head_approval') На согласовании у зав. отделением @break
                                                @case('returned') Возвращён на доработку @break
                                                @case('needs_clarification') Требуется уточнение @break
                                                @case('approved') Одобрено @break
                                                @case('rejected') Отклонено @break
                                                @default {{ $report->status }}
                                            @endswitch
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                        {{ $report->created_at->format('d.m.Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                        <a href="{{ route('student.reports.show', $report->id) }}"
                                           class="text-blue-900 hover:underline font-medium">
                                            Подробнее
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>