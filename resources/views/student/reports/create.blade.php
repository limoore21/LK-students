<x-app-layout>
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form action="{{ $old ? route('student.reports.resubmit', $old->id) : route('student.reports.store') }}"
      method="POST" enctype="multipart/form-data">
                @csrf
                <input type="text" name="subject" value="{{ old('subject', $old?->subject) }}" required>
                <textarea name="body" required>{{ old('body', $old?->body) }}</textarea>
                                @csrf


                    @if ($errors->any())
                        <div class="mb-4 p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-md">
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-4 p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-md">
                            {{ session('error') }}
                        </div>
                    @endif

                    {{-- Тип рапорта --}}
                    <div class="mb-4">
                        <label for="report_type_id" class="block text-sm font-medium text-slate-700 mb-2">Тип рапорта</label>
                        <select name="report_type_id" id="report_type_id" required
                            class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900">
                            <option value="">Выберите тип</option>
                            @foreach ($reportTypes as $type)
                                <option value="{{ $type->id }}"
                                        data-explanatory="{{ $type->is_explanatory ? '1' : '0' }}"
                                        {{ old('report_type_id') == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Адресат (только для объяснительной) --}}
                    <div class="mb-4" id="addressee-group" style="display: none;">
                        <label for="addressee_type" class="block text-sm font-medium text-slate-700 mb-2">Адресат</label>
                        <select name="addressee_type" id="addressee_type"

                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value=""> Выберите адресата </option>

                            <option value="curator" {{ old('addressee_type') == 'curator' ? 'selected' : '' }}>Классный руководитель</option>
                            <option value="commander" {{ old('addressee_type') == 'commander' ? 'selected' : '' }}>Командир роты</option>
                        </select>
                        @error('addressee_type')
                            <div class="text-rose-800 text-sm mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Тема --}}
                    <div class="mb-4">
                        <label for="subject" class="block text-sm font-medium text-slate-700 mb-2">Тема</label>
                        <input type="text" name="subject" id="subject" value="{{ old('subject') }}" required
                            class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900">
                        @error('subject')
                            <div class="text-rose-800 text-sm mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Содержание --}}
                    <div class="mb-4">
                        <label for="body" class="block text-sm font-medium text-slate-700 mb-2">Содержание</label>
                        <textarea name="body" id="body" rows="6" required
                            class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900">{{ old('body') }}</textarea>
                        @error('body')
                            <div class="text-rose-800 text-sm mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Желаемая дата --}}
                    <div class="mb-4">
                        <label for="desired_date" class="block text-sm font-medium text-slate-700 mb-2">Желаемая дата (если применимо)</label>
                        <input type="date" name="desired_date" id="desired_date" value="{{ old('desired_date') }}"
                            class="block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900">
                    </div>

                    {{-- Вложения --}}
                    <div class="mb-4">
                        <label for="files" class="block text-sm font-medium text-slate-700 mb-2">Вложения (PDF, JPG, PNG, DOCX, макс. 5 МБ)</label>
                        <input type="file" name="files[]" id="files" multiple accept=".pdf,.jpg,.jpeg,.png,.docx"
                            class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border file:border-blue-200 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-900 hover:file:bg-blue-100">
                        @error('files.*')
                            <div class="text-rose-800 text-sm mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-slate-900 text-white px-6 py-2 rounded-md hover:bg-black transition">
                            Отправить на проверку
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
document.addEventListener('DOMContentLoaded', function() {
    const select = document.getElementById('report_type_id');
    if (!select) return;

    select.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const isExplanatory = selectedOption.getAttribute('data-explanatory') === '1';
        const group = document.getElementById('addressee-group');
        if (group) {
            group.style.display = isExplanatory ? 'block' : 'none';
        }
        if (!isExplanatory) {
            const addr = document.getElementById('addressee_type');
            if (addr) addr.value = '';
        }
    });
});
</script>
</x-app-layout>