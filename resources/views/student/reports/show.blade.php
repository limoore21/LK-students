<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('student.reports.index') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                &larr; Назад к списку
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Рапорт №{{ $report->registration_number }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 bg-green-100 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 bg-red-100 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Основная информация -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-2 gap-6 mb-6">
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Тип рапорта</h3>
                        <p class="mt-1 text-lg text-gray-900">{{ $report->reportType->name ?? '-' }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Статус</h3>
                        <p class="mt-1">
                            @php
                                $statusColors = [
                                    'pending_approval' => 'bg-yellow-100 text-yellow-800',
                                    'pending_head_approval' => 'bg-blue-100 text-blue-800',
                                    'approved' => 'bg-green-100 text-green-800',
                                    'returned' => 'bg-red-100 text-red-800',
                                    'sent' => 'bg-gray-100 text-gray-800',
                                ];
                                $color = $statusColors[$report->status] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $color }}">
                                {{ $report->status }}
                            </span>
                        </p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Дата подачи</h3>
                        <p class="mt-1 text-lg text-gray-900">{{ $report->created_at->format('d.m.Y') }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Желаемая дата</h3>
                        <p class="mt-1 text-lg text-gray-900">{{ $report->desired_date ? $report->desired_date->format('d.m.Y') : '—' }}</p>
                    </div>
                </div>

                <div class="mb-6">
                    <h3 class="text-sm font-medium text-gray-500">Тема</h3>
                    <p class="mt-1 text-lg text-gray-900">{{ $report->subject }}</p>
                </div>

                <div>
                    <h3 class="text-sm font-medium text-gray-500">Содержание</h3>
                    <p class="mt-1 text-gray-900 whitespace-pre-wrap">{{ $report->body }}</p>
                </div>
            </div>

            <!-- Вложения -->
            @if($report->attachments && $report->attachments->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Вложения</h3>
                    <div class="space-y-2">
                        @foreach($report->attachments as $attachment)
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                                <span class="text-sm text-gray-900">{{ $attachment->file_name }}</span>
                                <a href="{{ asset('storage/' . $attachment->file_path) }}" target="_blank"
                                   class="text-blue-600 hover:text-blue-900 text-sm">Скачать</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- История согласования -->
            @if($report->approvals && $report->approvals->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Согласование</h3>
                    <div class="space-y-3">
                        @foreach($report->approvals as $approval)
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                                <div>
                                    <span class="font-medium text-gray-900">
                                        {{ $approval->approver_role === 'curator' ? 'Куратор' : 'Командир' }}
                                    </span>
                                    <span class="text-sm text-gray-500 ml-2">
                                        (попытка {{ $approval->attempt }})
                                    </span>
                                </div>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full
                                    {{ $approval->status === 'approved' ? 'bg-green-100 text-green-800' :
                                       ($approval->status === 'returned' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                    {{ $approval->status }}
                                </span>
                            </div>
                            @if($approval->comment)
                                <div class="ml-4 text-sm text-gray-600">
                                    <strong>Комментарий:</strong> {{ $approval->comment }}
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- История действий -->
            @if($report->logs && $report->logs->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">История</h3>
                    <div class="space-y-2">
                        @foreach($report->logs->sortByDesc('created_at') as $log)
                            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded">
                                <div class="text-sm text-gray-500 whitespace-nowrap">
                                    {{ $log->created_at ? date('d.m.Y H:i', strtotime($log->created_at)) : '' }}
                                </div>
                                <div class="text-sm text-gray-900">
                                    {{ $log->comment }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div><br>
            @endif

            @if (in_array($report->status, ['needs_clarification', 'returned']))
                <a href="{{ route('student.reports.create', ['resubmit' => $report->id]) }}"
                class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                    Подать повторно
                </a>
            @endif

        </div>
    </div>
</x-app-layout>