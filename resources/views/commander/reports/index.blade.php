<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900 text-sm font-medium">
                    &larr; На главную
                </a>
                <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                    Рапорты на согласовании
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg border border-slate-200 overflow-hidden">
                @if($reports->isEmpty())
                    <p class="text-slate-500 text-center py-8">Нет рапортов, ожидающих вашего согласования.</p>
                @else
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">Номер</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">Курсант</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">Тип</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">Тема</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase">Дата</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-200">
                            @foreach($reports as $report)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 text-sm text-slate-900">{{ $report->registration_number }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-900">
                                        @php
                                            $profile = \App\Models\StudentProfile::where('user_id', $report->user_id)->first();
                                        @endphp
                                        {{ $profile->last_name ?? '' }} {{ $profile->first_name ?? '' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-900">{{ $report->reportType->name ?? '-' }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-900">{{ $report->subject }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ $report->created_at->format('d.m.Y') }}</td>
                                    <td class="px-6 py-4 text-sm text-right">
                                        <a href="{{ route('commander.reports.show', $report->id) }}"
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