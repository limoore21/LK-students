<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('student.requests.index') }}" class="text-slate-600 hover:text-slate-900 text-sm font-medium">
                    &larr; Назад к моим заявкам
                </a>
                <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                    {{ __('Редактирование заявки №') }}{{ $request->id }}
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg">
                <div class="p-6 text-slate-900" x-data="{ isUrgent: {{ old('is_urgent', $request->is_urgent) ? 'true' : 'false' }} }">

                    @if ($errors->any())
                        <div class="mb-4 p-4 bg-rose-50/70 text-rose-800 rounded-md border border-rose-200">
                            <ul class="list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('student.requests.update', $request->id) }}" method="POST" class="max-w-2xl">
                        @csrf
                        @method('PUT')

                        {{-- 1. Тип справки --}}
                        <div class="mb-4">
                            <label class="block text-slate-700 font-bold mb-2">Тип документа</label>
                            <select name="doc_type_id" class="w-full border-slate-300 rounded-md shadow-sm focus:border-blue-900 focus:ring-blue-900" required>
                                <option value="">Выберите тип...</option>
                                @foreach($documentTypes as $type)
                                    <option value="{{ $type->id }}" {{ old('doc_type_id', $request->doc_type_id) == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }} ({{ $type->processing_time }} дн.)
                                    </option>
                                @endforeach
                            </select>
                            @error('doc_type_id') <span class="text-rose-800 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- 2. Количество --}}
                        <div class="mb-4">
                            <label class="block text-slate-700 font-bold mb-2">Количество экземпляров (1–5)</label>
                            <input type="number" name="quantity" min="1" max="5" value="{{ old('quantity', $request->quantity) }}"
                                   class="w-full border-slate-300 rounded-md shadow-sm focus:border-blue-900 focus:ring-blue-900" required>
                            @error('quantity') <span class="text-rose-800 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- 3. Формат --}}
                        <div class="mb-4">
                            <label class="block text-slate-700 font-bold mb-2">Формат получения</label>
                            <div class="flex gap-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="format" value="pdf" {{ old('format', $request->format) == 'pdf' ? 'checked' : '' }} class="form-radio text-blue-900 focus:ring-blue-900" required>
                                    <span class="ml-2">Электронный (PDF)</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="format" value="paper" {{ old('format', $request->format) == 'paper' ? 'checked' : '' }} class="form-radio text-blue-900 focus:ring-blue-900">
                                    <span class="ml-2">Бумажный</span>
                                </label>
                            </div>
                            @error('format') <span class="text-rose-800 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- 4. Срочность (Alpine.js) --}}
                        <div class="mb-4 p-4 bg-slate-50 rounded-md border border-slate-200">
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_urgent" value="1" x-model="isUrgent" class="form-checkbox text-blue-900 focus:ring-blue-900 rounded">
                                <span class="ml-2 font-bold text-slate-800">Срочно</span>
                            </label>
                            <p class="text-sm text-slate-500 mt-1">Требуется указать основание в комментарии</p>
                            @error('is_urgent') <span class="text-rose-800 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- 5. Комментарий --}}
                        <div class="mb-6">
                            <label class="block text-slate-700 font-bold mb-2">
                                Комментарий
                                <span x-show="isUrgent" class="text-rose-800" x-cloak>*</span>
                            </label>
                            <textarea name="comment" rows="3"
                                      x-bind:required="isUrgent"
                                      class="w-full border-slate-300 rounded-md shadow-sm focus:border-blue-900 focus:ring-blue-900"
                                      placeholder="Укажите основание для срочности или другие детали...">{{ old('comment', $request->comment) }}</textarea>
                            <p x-show="isUrgent" class="text-sm text-rose-800 mt-1" x-cloak>Комментарий обязателен, так как заявка срочная.</p>
                            @error('comment') <span class="text-rose-800 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- Кнопки внизу --}}
                        <div class="flex items-center justify-end gap-4 mt-6">
                            <a href="{{ route('student.requests.index') }}" class="text-slate-600 hover:text-slate-900 text-sm font-medium">
                                Отмена
                            </a>
                            <button type="submit" class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-8 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-900 focus:ring-offset-2 transition">
                                Сохранить изменения
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
