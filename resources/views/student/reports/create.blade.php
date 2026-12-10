<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="{{ route('student.reports.index') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                    &larr; Назад к списку
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Подать рапорт') }}
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form action="{{ route('student.reports.store') }}" method="POST" enctype="multipart/form-data"
                          x-data="{ 
                              reportType: {{ old('report_type_id', 'null') }},
                              isExplanatory: false,
                              types: @json($reportTypes->keyBy('id'))
                          }"
                          @change="isExplanatory = types[reportType]?.is_explanatory || false">
                        @csrf

                        <!-- Тип рапорта -->
                        <div class="mb-4">
                            <label for="report_type_id" class="block text-sm font-medium text-gray-700">Тип рапорта</label>
                            <select name="report_type_id" x-model="reportType" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Выберите тип</option>
                                @foreach($reportTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Тема -->
                        <div class="mb-4">
                            <label for="subject" class="block text-sm font-medium text-gray-700">Тема</label>
                            <input type="text" name="subject" id="subject" value="{{ old('subject') }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <!-- Текст рапорта -->
                        <div class="mb-4">
                            <label for="body" class="block text-sm font-medium text-gray-700">Содержание</label>
                            <textarea name="body" id="body" rows="6" required
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('body') }}</textarea>
                        </div>

                        <!-- Желаемая дата -->
                        <div class="mb-4">
                            <label for="desired_date" class="block text-sm font-medium text-gray-700">Желаемая дата (если применимо)</label>
                            <input type="date" name="desired_date" id="desired_date" value="{{ old('desired_date') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <!-- Адресат (только для объяснительной) -->
                        <div class="mb-4" x-show="isExplanatory" x-transition>
                            <label class="block text-sm font-medium text-gray-700">Адресат</label>
                            <div class="mt-2 space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="addressee_type" value="curator" 
                                           {{ old('addressee_type') === 'curator' ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                    <span class="ml-2">Куратор</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="addressee_type" value="commander"
                                           {{ old('addressee_type') === 'commander' ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                    <span class="ml-2">Командир роты</span>
                                </label>
                            </div>
                        </div>

                        <!-- Вложения -->
                        <div class="mb-4">
                            <label for="attachments" class="block text-sm font-medium text-gray-700">Вложения (PDF, JPG, PNG, DOCX, макс. 5 МБ)</label>
                            <input type="file" name="attachments[]" id="attachments" multiple
                                   accept=".pdf,.jpg,.jpeg,.png,.docx"
                                   class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        </div>

                        <!-- Кнопка отправки -->
                        <div class="flex justify-end">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Отправить на проверку
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>