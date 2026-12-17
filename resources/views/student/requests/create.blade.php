<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('student.requests.index') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                    &larr; Назад к моим заявкам
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Заказ справки') }}
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900" x-data="{ isUrgent: false }">
                    
                    @if ($errors->any())
                        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded border border-red-200">
                            <ul class="list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('student.requests.store') }}" method="POST" class="max-w-2xl">
                        @csrf

                        {{-- 1. Тип справки --}}
                        <div class="mb-4">
                            <label class="block text-gray-700 font-bold mb-2">Тип документа</label>
                            <select name="doc_type_id" class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">Выберите тип...</option>
                                @foreach($documentTypes as $type)
                                    <option value="{{ $type->id }}" {{ old('doc_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }} ({{ $type->processing_time }} дн.)
                                    </option>
                                @endforeach
                            </select>
                            @error('doc_type_id') <span class="text-rose-700 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- 2. Количество --}}
                        <div class="mb-4">
                            <label class="block text-gray-700 font-bold mb-2">Количество экземпляров (1–5)</label>
                            <input type="number" name="quantity" min="1" max="5" value="{{ old('quantity', 1) }}" 
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            @error('quantity') <span class="text-rose-700 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- 3. Формат --}}
                        <div class="mb-4">
                            <label class="block text-gray-700 font-bold mb-2">Формат получения</label>
                            <div class="flex gap-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="format" value="pdf" {{ old('format') == 'pdf' ? 'checked' : '' }} class="form-radio text-indigo-600" required>
                                    <span class="ml-2">Электронный (PDF)</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="format" value="paper" {{ old('format') == 'paper' ? 'checked' : '' }} class="form-radio text-indigo-600">
                                    <span class="ml-2">Бумажный</span>
                                </label>
                            </div>
                            @error('format') <span class="text-rose-700 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- 4. Срочность (Alpine.js) --}}
                        <div class="mb-4 p-4 bg-gray-50 rounded border border-gray-200">
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_urgent" value="1" x-model="isUrgent" class="form-checkbox text-indigo-600 rounded">
                                <span class="ml-2 font-bold text-gray-700">Срочно</span>
                            </label>
                            <p class="text-sm text-gray-500 mt-1">Требуется указать основание в комментарии</p>
                            @error('is_urgent') <span class="text-rose-700 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- 5. Комментарий --}}
                        <div class="mb-6">
                            <label class="block text-gray-700 font-bold mb-2">
                                Комментарий 
                                <span x-show="isUrgent" class="text-rose-700" x-cloak>*</span>
                            </label>
                            <textarea name="comment" rows="3" 
                                      x-bind:required="isUrgent"
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                      placeholder="Укажите основание для срочности или другие детали...">{{ old('comment') }}</textarea>
                            <p x-show="isUrgent" class="text-sm text-rose-700 mt-1" x-cloak>Комментарий обязателен, так как заявка срочная.</p>
                            @error('comment') <span class="text-rose-700 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- Кнопки внизу --}}
                        <div class="flex justify-end mt-6">
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-8 rounded focus:outline-none focus:shadow-outline">
                                Отправить заявку
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>