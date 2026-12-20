<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('commander.reports.index') }}" class="text-slate-600 hover:text-slate-900 text-sm font-medium">
                &larr; Назад к списку
            </a>
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Рапорт №{{ $report->registration_number }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg border border-slate-200 p-6">
                @php
                    $profile = \App\Models\StudentProfile::where('user_id', $report->user_id)->first();
                @endphp

                <div class="grid grid-cols-2 gap-6 mb-6">
                    <div>
                        <h3 class="text-sm font-medium text-slate-500">Курсант</h3>
                        <p class="mt-1 text-lg text-slate-900">
                            {{ $profile->last_name ?? '' }}
                            {{ $profile->first_name ?? '' }}
                            {{ $profile->middle_name ?? '' }}
                        </p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-slate-500">Тип рапорта</h3>
                        <p class="mt-1 text-lg text-slate-900">{{ $report->reportType->name ?? '-' }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-slate-500">Дата подачи</h3>
                        <p class="mt-1 text-lg text-slate-900">{{ $report->created_at->format('d.m.Y') }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-slate-500">Статус</h3>
                        <p class="mt-1">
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

            @if($report->attachments->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg border border-slate-200 p-6">
                    <h3 class="text-lg font-medium text-slate-900 mb-4">Вложения</h3>
                    <div class="space-y-2">
                        @foreach($report->attachments as $attachment)
                            <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded">
                                <span class="text-sm text-slate-900">{{ $attachment->file_name }}</span>
                                <a href="{{ asset('storage/' . $attachment->file_path) }}" target="_blank">Скачать</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg border border-slate-200 p-6">
                <h3 class="text-lg font-medium text-slate-900 mb-4">Решение</h3>

                <form action="{{ route('commander.reports.approve', $report->id) }}" method="POST" class="mb-6">
                    @csrf
                    <label class="block text-sm font-medium text-slate-700 mb-2">Комментарий (необязательно)</label>
                    <textarea name="comment" rows="2"
                              class="mb-2 block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900"></textarea>
                    <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold py-2 px-4 rounded transition">
                        Согласовать
                    </button>
                </form>

                <form action="{{ route('commander.reports.return', $report->id) }}" method="POST">
                    @csrf
                    <label class="block text-sm font-medium text-slate-700 mb-2">Причина возврата *</label>
                    <textarea name="comment" rows="2" required
                              class="mb-2 block w-full rounded-md border-slate-300 shadow-sm focus:border-rose-700 focus:ring-rose-700"></textarea>
                    <button type="submit" class="bg-rose-700 hover:bg-rose-800 text-white font-semibold py-2 px-4 rounded transition">
                        Вернуть на доработку
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>