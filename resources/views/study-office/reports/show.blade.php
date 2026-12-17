<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('dashboard') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                    &larr; На главную
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Рапорт №{{ $report->registration_number }}
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('error'))
                <div class="p-4 bg-red-100 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Карточка рапорта --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-gray-500">Курсант</p>
                        <p class="font-medium">{{ $report->user->name }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Тип</p>
                        <p class="font-medium">{{ $report->reportType->name ?? '-' }}</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-sm text-gray-500">Тема</p>
                        <p class="font-medium">{{ $report->subject }}</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-sm text-gray-500">Содержание</p>
                        <p class="whitespace-pre-wrap">{{ $report->body }}</p>
                    </div>
                </div>

                {{-- История согласования --}}
                <div class="border-t pt-4">
                    <h3 class="text-lg font-semibold mb-3">История согласования</h3>
                    <div class="space-y-2">
                        @foreach($report->approvals as $approval)
                            <div class="flex justify-between p-3 bg-gray-50 rounded">
                                <span>{{ $approval->approver->name }} ({{ $approval->approver_role }})</span>
                                <span class="font-medium
                                    @if($approval->status === 'approved') text-green-600
                                    @elseif($approval->status === 'returned') text-red-600
                                    @else text-yellow-600 @endif">
                                    {{ $approval->status === 'approved' ? 'Согласовано' : ($approval->status === 'returned' ? 'Возвращено' : 'Ожидает') }}
                                </span>
                            </div>
                            @if($approval->comment)
                                <p class="text-sm text-gray-600 pl-3">«{{ $approval->comment }}»</p>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Вложения --}}
                @if($report->attachments->isNotEmpty())
                    <div class="border-t pt-4">
                        <h3 class="text-lg font-semibold mb-3">Прикреплённые файлы</h3>
                        <ul class="space-y-1">
                            @foreach($report->attachments as $att)
                                <li>
                                    <a href="{{ Storage::url($att->file_path) }}" target="_blank" class="text-blue-600 hover:underline">
                                        {{ $att->file_name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

           {{-- Форма решения --}}
<div class="bg-white shadow-sm sm:rounded-lg p-6">
    <h3 class="text-lg font-semibold mb-4">Итоговое решение</h3>
    <form method="POST" action="{{ route('study-office.reports.decide', $report->id) }}" enctype="multipart/form-data">
        @csrf

        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Решение</label>
                <select name="resolution_type" required class="w-full rounded-md border-gray-300 shadow-sm">
                    <option value="approved">Одобрить</option>
                    <option value="rejected">Отклонить</option>
                    <option value="needs_clarification">Запросить уточнение</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Комментарий</label>
                <textarea name="resolution_text" rows="4" required
                    class="w-full rounded-md border-gray-300 shadow-sm"></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Файл решения (необязательно)</label>
                <input type="file" name="file" accept=".pdf,.docx,.jpg,.png"
                    class="w-full rounded-md border-gray-300 shadow-sm">
            </div>

            <button type="submit"
                class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700">
                Сохранить решение
            </button>
        </div>
    </form>
</div>
        </div>
    </div>
</x-app-layout>