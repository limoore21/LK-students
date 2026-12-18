<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Рапорты на итоговое решение
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-md">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-md">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white border border-slate-200 shadow-sm sm:rounded-lg overflow-hidden">
                @if($reports->isEmpty())
                    <p class="text-slate-500 text-center py-8">Нет рапортов, ожидающих вашего решения.</p>
                @else
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Номер</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Курсант</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Тип</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Тема</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase">Дата</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-600 uppercase"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            @foreach($reports as $report)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 text-sm text-slate-900">{{ $report->registration_number }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-900">{{ $report->user->name }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-900">{{ $report->reportType->name ?? '-' }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-900">{{ $report->subject }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ $report->created_at->format('d.m.Y') }}</td>
                                    <td class="px-6 py-4 text-sm text-right">
                                        <a href="{{ route('study-office.reports.show', $report->id) }}"
                                           class="text-blue-900 hover:underline font-medium">Рассмотреть</a>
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