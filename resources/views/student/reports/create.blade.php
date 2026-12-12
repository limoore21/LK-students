<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('student.reports.index') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                &larr; Назад к списку
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Подать рапорт') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('student.reports.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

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

                    @if ($errors->any())
                        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-4">
                        <label for="report_type_id" class="block text-sm font-medium text-gray-700 mb-2">Тип рапорта</label>
                        <select name="report_type_id" id="report_type_id" required
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Выберите тип</option>
                            @foreach($reportTypes as $type)
                                <option value="{{ $type->id }}" {{ old('report_type_id') == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">Тема</label>
                        <input type="text" name="subject" id="subject" value="{{ old('subject') }}" required
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <div class="mb-4">
                        <label for="body" class="block text-sm font-medium text-gray-700 mb-2">Содержание</label>
                        <textarea name="body" id="body" rows="6" required
                                  class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('body') }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label for="desired_date" class="block text-sm font-medium text-gray-700 mb-2">Желаемая дата (если применимо)</label>
                        <input type="date" name="desired_date" id="desired_date" value="{{ old('desired_date') }}"
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <div class="mb-6">
                        <label for="attachments" class="block text-sm font-medium text-gray-700 mb-2">Вложения (PDF, JPG, PNG, DOCX, макс. 5 МБ)</label>
                        <input type="file" name="attachments[]" id="attachments" multiple
                               class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            Отправить на проверку
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>