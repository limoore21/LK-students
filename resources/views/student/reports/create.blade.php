<x-app-layout>
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg p-6">

                {{-- Блок общих ошибок --}}
                @if ($errors->any())
                    <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                        {{ session('error') }}
                    </div>
                @endif

                <form action="{{ $old ? route('student.reports.resubmit', $old->id) : route('student.reports.store') }}"
                      method="POST" enctype="multipart/form-data">

                    @csrf  {{-- ← ОБЯЗАТЕЛЬНО --}}

                    {{-- Тип рапорта --}}
                    <div class="mb-4">
                        <label for="report_type_id" class="block text-sm font-medium text-slate-700 mb-2">Тип рапорта</label>
                        <select name="report_type_id" id="report_type_id" required
                            class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900">
                            <option value="">Выберите тип</option>
                            @foreach ($reportTypes as $type)
                                <option value="{{ $type->id }}"
                                        data-explanatory="{{ $type->is_explanatory ? '1' : '0' }}"
                                        {{ old('report_type_id', $old?->report_type_id) == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('report_type_id')
                            <div class="text-rose-800 text-sm mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Адресат (только для объяснительной) --}}
                    <div class="mb-4" id="addressee-group" style="display: none;">
                        <label for="addressee_type" class="block text-sm font-medium text-slate-700 mb-2">Адресат</label>
                        <select name="addressee_type" id="addressee_type"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Выберите адресата</option>
                            <option value="curator" {{ old('addressee_type', $old?->addressee_type) == 'curator' ? 'selected' : '' }}>Классный руководитель</option>
                            <option value="commander" {{ old('addressee_type', $old?->addressee_type) == 'commander' ? 'selected' : '' }}>Командир роты</option>
                        </select>
                        @error('addressee_type')
                            <div class="text-rose-800 text-sm mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Тема --}}
                    <div class="mb-4">
                        <label for="subject" class="block text-sm font-medium text-slate-700 mb-2">Тема</label>
                        <input type="text" name="subject" id="subject" value="{{ old('subject', $old?->subject) }}" required
                            class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900">
                        @error('subject')
                            <div class="text-rose-800 text-sm mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Содержание --}}
                    <div class="mb-4">
                        <label for="body" class="block text-sm font-medium text-slate-700 mb-2">Содержание</label>
                        <textarea name="body" id="body" rows="6" required
                            class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900">{{ old('body', $old?->body) }}</textarea>
                        @error('body')
                            <div class="text-rose-800 text-sm mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Желаемая дата --}}
                    <div class="mb-4">
                        <label for="desired_date" class="block text-sm font-medium text-slate-700 mb-2">Желаемая дата (если применимо)</label>
                        <input type="date" name="desired_date" id="desired_date" value="{{ old('desired_date', $old?->desired_date?->format('Y-m-d')) }}"
                            class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900">
                    </div>

                    {{-- Вложения --}}
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-700 mb-2">
                            Вложения (PDF, JPG, PNG, DOCX, макс. 5 МБ)
                        </label>
                        <input type="file" name="files[]" id="report-files" multiple
                            accept=".pdf,.jpg,.jpeg,.png,.docx"
                            class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p id="file-size-error" class="mt-1 text-sm text-red-600 hidden"></p>
                        @error('files')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        @error('files.*')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-slate-900 text-white px-6 py-2 rounded-md hover:bg-black transition">
                            {{ $old ? 'Подать повторно' : 'Отправить на проверку' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const select = document.getElementById('report_type_id');
        const group = document.getElementById('addressee-group');
        const addrSelect = document.getElementById('addressee_type');

        if (!select) return;

        // Функция показа/скрытия адресата
        function toggleAddressee() {
            const selectedOption = select.options[select.selectedIndex];
            const isExplanatory = selectedOption && selectedOption.getAttribute('data-explanatory') === '1';

            if (group) {
                group.style.display = isExplanatory ? 'block' : 'none';
            }

            if (addrSelect) {
                if (isExplanatory) {
                    addrSelect.setAttribute('required', 'required');
                } else {
                    addrSelect.removeAttribute('required');
                    addrSelect.value = '';
                }
            }
        }

        select.addEventListener('change', toggleAddressee);

        // Проверяем при загрузке (для повторной подачи)
        toggleAddressee();
    });

    // Проверка размера файлов
    (function () {
        const MAX_SIZE = 5 * 1024 * 1024;
        const input = document.getElementById('report-files');
        const errorEl = document.getElementById('file-size-error');

        if (!input) return;

        const form = input.closest('form');

        function validateFiles() {
            errorEl.classList.add('hidden');
            errorEl.textContent = '';

            if (!input.files || input.files.length === 0) return true;

            for (const file of input.files) {
                if (file.size > MAX_SIZE) {
                    errorEl.textContent =
                        'Файл «' + file.name + '» больше 5 МБ (' +
                        (file.size / 1024 / 1024).toFixed(2) + ' МБ). Выберите файл меньшего размера.';
                    errorEl.classList.remove('hidden');
                    input.value = '';
                    return false;
                }
            }
            return true;
        }

        input.addEventListener('change', validateFiles);

        if (form) {
            form.addEventListener('submit', function (e) {
                if (!validateFiles()) {
                    e.preventDefault();
                }
            });
        }
    })();
    </script>
</x-app-layout>