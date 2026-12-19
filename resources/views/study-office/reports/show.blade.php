<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900 text-sm font-medium">
                    &larr; На главную
                </a>
                <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                    Рапорт №{{ $report->registration_number }}
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('error'))
                <div class="p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-md">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Карточка рапорта --}}
            <div class="bg-white border border-slate-200 shadow-sm sm:rounded-lg p-6 space-y-5 text-slate-900">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-slate-500">Курсант</p>
                        <p class="font-medium">{{ $report->user->name }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500">Тип</p>
                        <p class="font-medium">{{ $report->reportType->name ?? '-' }}</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-sm text-slate-500">Тема</p>
                        <p class="font-medium">{{ $report->subject }}</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-sm text-slate-500">Содержание</p>
                        <p class="whitespace-pre-wrap">{{ $report->body }}</p>
                    </div>
                </div>

                {{-- История согласования --}}
                <div class="border-t border-slate-200 pt-4">
                    <h3 class="text-lg font-semibold text-slate-900 mb-3">История согласования</h3>
                    <div class="space-y-2">
                        @foreach($report->approvals as $approval)
                            <div class="flex justify-between p-3 bg-slate-50 border border-slate-200 rounded-md">
                                <span>{{ $approval->approver->name }} ({{ $approval->approver_role }})</span>
                                <span class="font-medium
                                    @if($approval->status === 'approved') text-emerald-800
                                    @elseif($approval->status === 'returned') text-rose-800
                                    @else text-amber-800 @endif">
                                    {{ $approval->status === 'approved' ? 'Согласовано' : ($approval->status === 'returned' ? 'Возвращено' : 'Ожидает') }}
                                </span>
                            </div>
                            @if($approval->comment)
                                <p class="text-sm text-slate-600 pl-3">«{{ $approval->comment }}»</p>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Вложения --}}
                @if($report->attachments->isNotEmpty())
                    <div class="border-t border-slate-200 pt-4">
                        <h3 class="text-lg font-semibold text-slate-900 mb-3">Прикреплённые файлы</h3>
                        <ul class="space-y-1">
                            @foreach($report->attachments as $att)
                                <li>
                                    <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" class="text-blue-900 hover:underline">
    {{ $att->file_name }}
</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Форма решения --}}
            <div class="bg-white border border-slate-200 shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-slate-900 mb-4">Итоговое решение</h3>
                <form method="POST" action="{{ route('study-office.reports.decide', $report->id) }}" enctype="multipart/form-data">
                    @csrf

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Решение</label>
                            <select name="resolution_type" required class="w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900">
                                <option value="approved">Одобрить</option>
                                <option value="rejected">Отклонить</option>
                                <option value="needs_clarification">Запросить уточнение</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Комментарий</label>
                            <textarea name="resolution_text" rows="4" required
                                class="w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900"></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Файл решения (необязательно, макс. 5 МБ)
                            </label>
                            <input type="file" name="file" id="resolution-file" accept=".pdf,.docx,.jpg,.png"
                                class="w-full rounded-md border-gray-300 shadow-sm">
                            <p id="file-size-error" class="mt-1 text-sm text-red-600 hidden"></p>
                            @error('file')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                            class="w-full bg-slate-900 text-white py-2 px-4 rounded-md hover:bg-black transition">
                            Сохранить решение
                        </button>
                    </div>
                </form>

                <script>
(function () {
    const MAX_SIZE = 5 * 1024 * 1024; // 5 МБ
    const input = document.getElementById('resolution-file');
    const errorEl = document.getElementById('file-size-error');
    if (!input) return;
    const form = input.closest('form');

    function validateFile() {
        errorEl.classList.add('hidden');
        errorEl.textContent = '';
        if (!input.files || input.files.length === 0) return true;
        const file = input.files[0];
        if (file.size > MAX_SIZE) {
            errorEl.textContent =
                'Файл «' + file.name + '» больше 5 МБ (' +
                (file.size / 1024 / 1024).toFixed(2) + ' МБ). Выберите файл меньшего размера.';
            errorEl.classList.remove('hidden');
            input.value = '';
            return false;
        }
        return true;
    }

    input.addEventListener('change', validateFile);
    if (form) {
        form.addEventListener('submit', function (e) {
            if (!validateFile()) e.preventDefault();
        });
    }
})();
</script>

            </div>
        </div>
    </div>
</x-app-layout>