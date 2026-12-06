<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $isEditing ? 'Редактировать черновик' : ($parentAchievement ? 'Повторная подача достижения' : 'Добавить достижение') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg"
                 x-data="{ comment: @js(old('student_comment', $formAchievement->student_comment ?? '')) }">

                @if($parentAchievement)
                    <div class="mb-6 p-4 bg-yellow-50 border-l-4 border-yellow-400 text-sm text-yellow-800">
                        <p class="font-semibold">Повторная подача по заявке {{ $parentAchievement->request_number }}</p>
                        <p class="mt-1">Замечание куратора: {{ $parentAchievement->rejection_reason }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded text-sm">
                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST"
                      action="{{ $isEditing ? route('achievements.update', $achievement) : route('achievements.store') }}"
                      enctype="multipart/form-data">
                    @csrf

                    @if($isEditing)
                        @method('PUT')
                    @elseif($parentAchievement)
                        <input type="hidden" name="parent_id" value="{{ $parentAchievement->id }}">
                    @endif

                    <div class="mb-4">
                        <label for="title" class="block text-sm font-medium text-gray-700">
                            Название достижения (обязательно для отправки)
                        </label>
                        <input id="title" type="text" name="title"
                               value="{{ old('title', $formAchievement->title ?? '') }}" required
                               placeholder="Например: 1 место в олимпиаде по программированию"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="category_id" class="block text-sm font-medium text-gray-700">
                                Категория (обязательно для отправки)
                            </label>
                            <select id="category_id" name="category_id" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Выберите категорию...</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}"
                                        @selected(old('category_id', $formAchievement->category_id ?? '') == $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="level_id" class="block text-sm font-medium text-gray-700">
                                Уровень (обязательно для отправки)
                            </label>
                            <select id="level_id" name="level_id" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Выберите уровень...</option>
                                @foreach($levels as $level)
                                    <option value="{{ $level->id }}"
                                        @selected(old('level_id', $formAchievement->level_id ?? '') == $level->id)>
                                        {{ $level->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="achieved_at" class="block text-sm font-medium text-gray-700">
                            Дата получения (обязательно для отправки)
                        </label>
                        <input id="achieved_at" type="date" name="achieved_at"
                               max="{{ now()->format('Y-m-d') }}"
                               value="{{ old('achieved_at', $formAchievement?->achieved_at?->format('Y-m-d') ?? '') }}" required
                               class="mt-1 block w-full md:w-1/2 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="mb-4">
                        <label for="document" class="block text-sm font-medium text-gray-700">
                            Подтверждающий документ (PDF, JPG, PNG, до 5 МБ)
                            {{ $formAchievement?->document_path
                                ? '(можно оставить текущий файл)'
                                : '(обязателен для отправки на проверку)' }}
                        </label>
                        <input id="document" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png"
                               class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">

                        @if($formAchievement?->document_path)
                            <p class="text-xs text-gray-500 mt-1">
                                Текущий файл: {{ $formAchievement->document_original_name }}
                            </p>
                        @endif
                    </div>

                    <div class="mb-4">
                        <div class="flex justify-between">
                            <label for="student_comment" class="block text-sm font-medium text-gray-700">
                                Комментарий
                            </label>
                            <span class="text-xs text-gray-400" x-text="comment.length + ' / 500'"></span>
                        </div>
                        <textarea id="student_comment" name="student_comment" rows="3"
                                  maxlength="500" x-model="comment"
                                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>

                    <div class="mb-6">
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="show_in_profile" value="1"
                                   @checked(old('show_in_profile', $formAchievement->show_in_profile ?? true))
                                   class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="ml-2 text-sm text-gray-700">
                                Отображать в моём профиле после одобрения
                            </span>
                        </label>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t pt-4">
                        <a href="{{ route('achievements.index') }}"
                           class="px-4 py-2 text-sm text-gray-600 hover:underline">
                            Отмена
                        </a>

                        <button type="submit" name="action" value="draft"
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md text-sm font-medium hover:bg-gray-300">
                            Сохранить черновик
                        </button>

                        <button type="submit" name="action" value="pending"
                                class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm font-medium hover:bg-indigo-700">
                            Отправить на проверку
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>