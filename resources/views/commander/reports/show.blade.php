<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('curator.reports.index') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                &larr; Назад к списку
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Рапорт №{{ $report->registration_number }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @php
                    $profile = \App\Models\StudentProfile::where('user_id', $report->user_id)->first();
                @endphp

                <div class="grid grid-cols-2 gap-6 mb-6">
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Курсант</h3>
                        <p class="mt-1 text-lg text-gray-900">
                            {{ $profile->last_name ?? '' }}
                            {{ $profile->first_name ?? '' }}
                            {{ $profile->middle_name ?? '' }}
                        </p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Тип рапорта</h3>
                        <p class="mt-1 text-lg text-gray-900">{{ $report->reportType->name ?? '-' }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Дата подачи</h3>
                        <p class="mt-1 text-lg text-gray-900">{{ $report->created_at->format('d.m.Y') }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Статус</h3>
                        <p class="mt-1">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                {{ $report->status }}
                            </span>
                        </p>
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

            @if($report->attachments->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Вложения</h3>
                    <div class="space-y-2">
                        @foreach($report->attachments as $attachment)
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                                <span class="text-sm text-gray-900">{{ $attachment->file_name }}</span>
                                <a href="{{ Storage::url($attachment->file_path) }}" target="_blank"
                                   class="text-blue-600 hover:text-blue-900 text-sm">Скачать</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Решение</h3>

                <form action="{{ route('commander.reports.approve', $report->id) }}" method="POST" class="mb-6">
                    @csrf
                    <label class="block text-sm font-medium text-gray-700 mb-2">Комментарий (необязательно)</label>
                    <textarea name="comment" rows="2"
                              class="mb-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Согласовать
                    </button>
                </form>

                <form action="{{ route('commander.reports.return', $report->id) }}" method="POST">
                    @csrf
                    <label class="block text-sm font-medium text-gray-700 mb-2">Причина возврата *</label>
                    <textarea name="comment" rows="2" required
                              class="mb-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500"></textarea>
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                        Вернуть на доработку
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
