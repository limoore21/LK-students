<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('dashboard') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                    &larr; На главную
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Рапорты на согласовании
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                @if($reports->isEmpty())
                    <p class="text-gray-500 text-center py-8">Нет рапортов, ожидающих вашего согласования.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Номер</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Курсант</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Тип</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Тема</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Дата</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($reports as $report)
                                <tr>
                                    <td class="px-6 py-4 text-sm">{{ $report->registration_number }}</td>
                                    <td class="px-6 py-4 text-sm">
                                        @php
                                            $profile = \App\Models\StudentProfile::where('user_id', $report->user_id)->first();
                                        @endphp
                                        {{ $profile->last_name ?? '' }} {{ $profile->first_name ?? '' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm">{{ $report->reportType->name ?? '-' }}</td>
                                    <td class="px-6 py-4 text-sm">{{ $report->subject }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">{{ $report->created_at->format('d.m.Y') }}</td>
                                    <td class="px-6 py-4 text-sm text-right">
                                        <a href="{{ route('commander.reports.show', $report->id) }}"
                                           class="text-blue-600 hover:text-blue-900">Рассмотреть</a>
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
