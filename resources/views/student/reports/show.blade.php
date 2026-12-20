<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('student.reports.index') }}" class="text-slate-600 hover:text-slate-900 text-sm font-medium">
                &larr; Назад к списку
            </a>
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Рапорт №{{ $report->registration_number }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-md">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-md">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Основная информация -->
            <div class="bg-white border border-slate-200 shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-2 gap-6 mb-6">
                    <div>
                        <h3 class="text-sm font-medium text-slate-500">Тип рапорта</h3>
                        <p class="mt-1 text-lg text-slate-900">{{ $report->reportType->name ?? '-' }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-slate-500">Статус</h3>
                        <p class="mt-1">
                            @php
                                $statusColors = [
                                    'pending_approval' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'pending_head_approval' => 'bg-blue-50 text-blue-900 border-blue-200',
                                    'approved' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'returned' => 'bg-rose-50 text-rose-800 border-rose-200',
                                    'sent' => 'bg-slate-100 text-slate-700 border-slate-200',
                                ];
                                $color = $statusColors[$report->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                            @endphp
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
                        </p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-slate-500">Дата подачи</h3>
                        <p class="mt-1 text-lg text-slate-900">{{ $report->created_at->format('d.m.Y') }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-slate-500">Желаемая дата</h3>
                        <p class="mt-1 text-lg text-slate-900">{{ $report->desired_date ? $report->desired_date->format('d.m.Y') : '—' }}</p>
                    </div>
                </div>

                <div class="mb-6">
                    <h3 class="text-sm font-medium text-slate-500">Тема</h3>
                    <p class="mt-1 text-lg text-slate-900">{{ $report->subject }}</p>
                </div>

                <div>
                    <h3 class="text-sm font-medium text-slate-500">Содержание</h3>
                    <p class="mt-1 text-slate-900 whitespace-pre-wrap">{{ $report->body }}</p>
                </div>
            </div>

            <!-- Вложения -->
            @if($report->attachments && $report->attachments->isNotEmpty())
                <div class="bg-white border border-slate-200 shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-slate-900 mb-4">Вложения</h3>
                    <div class="space-y-2">
                        @foreach($report->attachments as $attachment)
                            <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded-md">
                                <span class="text-sm text-slate-900">{{ $attachment->file_name }}</span>
                                <a href="{{ asset('storage/' . $attachment->file_path) }}" target="_blank"
                                   class="text-blue-900 hover:underline text-sm font-medium">Скачать</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- История согласования -->
            @if($report->approvals && $report->approvals->isNotEmpty())
                <div class="bg-white border border-slate-200 shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-slate-900 mb-4">Согласование</h3>
                    <div class="space-y-3">
                        @foreach($report->approvals as $approval)
                            <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded-md">
                                <div>
                                    <span class="font-medium text-slate-900">
                                        {{ $approval->approver_role === 'curator' ? 'Куратор' : 'Командир' }}
                                    </span>
                                    <span class="text-sm text-slate-500 ml-2">
                                        (попытка {{ $approval->attempt }})
                                    </span>
                                </div>
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full border
                                    @if($approval->status === 'approved') bg-emerald-50 text-emerald-800 border-emerald-200
                                    @elseif($approval->status === 'rejected') bg-rose-50 text-rose-800 border-rose-200
                                    @else bg-yellow-50 text-yellow-800 border-yellow-200
                                    @endif">
                                    @switch($approval->status)
                                        @case('pending') Ожидает решения @break
                                        @case('approved') Согласовано @break
                                        @case('rejected') Отклонено @break
                                        @default {{ $approval->status }}
                                    @endswitch
                                </span>
                            </div>
                            @if($approval->comment)
                                <div class="ml-4 text-sm text-slate-600">
                                    <strong>Комментарий:</strong> {{ $approval->comment }}
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- История действий -->
            @if($report->logs && $report->logs->isNotEmpty())
                <div class="bg-white border border-slate-200 shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-slate-900 mb-4">История</h3>
                    <div class="space-y-2">
                        @foreach($report->logs->sortByDesc('created_at') as $log)
                            <div class="flex items-start gap-3 p-3 bg-slate-50 border border-slate-200 rounded-md">
                                <div class="text-sm text-slate-500 whitespace-nowrap">
                                    {{ $log->created_at ? date('d.m.Y H:i', strtotime($log->created_at)) : '' }}
                                </div>
                                <div class="text-sm text-slate-900">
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