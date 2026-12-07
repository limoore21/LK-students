<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Создать обращение</h2>
            <a href="{{ route('appeals.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-300 transition shrink-0">
                Назад к списку
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                @if(in_array(Auth::user()->role ?? '', ['sergeant', 'curator', 'admin']))
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Тип обращения</label>
                        <div class="grid grid-cols-2 gap-3">
                            <button dusk="create-suggestion-btn" type="button" id="btn-type-suggestion"
                                    class="py-2.5 px-4 rounded-lg border text-sm font-semibold transition border-blue-600 bg-blue-50 text-blue-700">
                                Предложение
                            </button>
                            <button dusk="create-survey-btn" type="button" id="btn-type-poll"
                                    class="py-2.5 px-4 rounded-lg border text-sm font-semibold transition border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                                Опрос
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Форма предложения --}}
                <form id="form-suggestion" method="POST" action="{{ route('appeals.suggestions.create') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="suggestion-title" class="block text-sm font-medium text-gray-700 mb-1">
                            Заголовок <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="suggestion-title" name="title" value="{{ old('title') }}" minlength="5" maxlength="100" required
                               placeholder="Краткая тема (от 5 до 100 символов)"
                               class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm">
                        <x-input-error :messages="$errors->get('title')" class="mt-1" />
                    </div>

                    <div>
                        <label for="suggestion-category" class="block text-sm font-medium text-gray-700 mb-1">
                            Категория <span class="text-red-500">*</span>
                        </label>
                        <select id="suggestion-category" name="appeal_category_id" required
                                class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm">
                            <option value="">Выберите категорию...</option>
                            @forelse(($categories ?? []) as $cat)
                                <option value="{{ $cat->id }}" @selected(old('appeal_category_id') == $cat->id)>{{ $cat->name }}</option>
                            @empty
                                <option value="1" @selected(old('appeal_category_id') == '1')>Столовая</option>
                                <option value="2" @selected(old('appeal_category_id') == '2')>Общежитие</option>
                                <option value="3" @selected(old('appeal_category_id') == '3')>Кабинеты</option>
                                <option value="4" @selected(old('appeal_category_id') == '4')>Учебный процесс</option>
                                <option value="5" @selected(old('appeal_category_id') == '5')>Другое</option>
                            @endforelse
                        </select>
                        <x-input-error :messages="$errors->get('appeal_category_id')" class="mt-1" />
                    </div>

                    <div>
                        <label for="suggestion-content" class="block text-sm font-medium text-gray-700 mb-1">
                            Текст обращения <span class="text-red-500">*</span>
                        </label>
                        <textarea id="suggestion-content" name="content" rows="5" minlength="10" maxlength="2000" required
                                  placeholder="Опишите суть (от 10 до 2000 символов)..."
                                  class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm">{{ old('content') }}</textarea>
                        <x-input-error :messages="$errors->get('content')" class="mt-1" />
                    </div>

                    <div class="flex items-start gap-2.5 pt-1">
                        <input type="checkbox" id="is_anonymously" name="is_anonymously" value="1" @checked(old('is_anonymously'))
                               class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500 shadow-sm">
                        <label for="is_anonymously" class="text-sm text-gray-700 leading-snug cursor-pointer">
                            Отправить анонимно (имя и аватарка будут скрыты от других пользователей)
                        </label>
                    </div>

                    <div class="flex items-center justify-end sm:justify-start gap-3 pt-4 border-t border-gray-200">
                        <button type="submit"
                                class="w-full sm:w-auto px-6 py-2.5 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">
                            Отправить обращение
                        </button>
                    </div>
                </form>

                {{-- Форма опроса --}}
                @if(in_array(Auth::user()->role ?? '', ['sergeant', 'curator', 'admin']))
                    <form id="form-poll" method="POST" action="{{ route('appeals.surveys.create') }}" class="hidden space-y-5">
                        @csrf

                        <div>
                            <label for="poll-title" class="block text-sm font-medium text-gray-700 mb-1">
                                Заголовок <span class="text-red-500">*</span>
                            </label>
                            <input dusk="create-appeal-title" type="text" id="poll-title" name="title" value="{{ old('title') }}" minlength="5" maxlength="100" required
                                   placeholder="Краткая тема (от 5 до 100 символов)"
                                   class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm">
                            <x-input-error :messages="$errors->get('title')" class="mt-1" />
                        </div>

                        <div>
                            <label for="poll-category" class="block text-sm font-medium text-gray-700 mb-1">
                                Категория <span class="text-red-500">*</span>
                            </label>
                            <select dusk="create-appeal-category" id="poll-category" name="appeal_category_id" required
                                    class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm">
                                <option value="">Выберите категорию...</option>
                                @forelse(($categories ?? []) as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('appeal_category_id') == $cat->id)>{{ $cat->name }}</option>
                                @empty
                                    <option value="1" @selected(old('appeal_category_id') == '1')>Столовая</option>
                                    <option value="2" @selected(old('appeal_category_id') == '2')>Общежитие</option>
                                    <option value="3" @selected(old('appeal_category_id') == '3')>Кабинеты</option>
                                    <option value="4" @selected(old('appeal_category_id') == '4')>Учебный процесс</option>
                                    <option value="5" @selected(old('appeal_category_id') == '5')>Другое</option>
                                @endforelse
                            </select>
                            <x-input-error :messages="$errors->get('appeal_category_id')" class="mt-1" />
                        </div>

                        <div>
                            <label for="poll-content" class="block text-sm font-medium text-gray-700 mb-1">
                                Текст обращения <span class="text-red-500">*</span>
                            </label>
                            <textarea dusk="create-appeal-content" id="poll-content" name="content" rows="5" minlength="10" maxlength="2000" required
                                      placeholder="Опишите суть (от 10 до 2000 символов)..."
                                      class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm">{{ old('content') }}</textarea>
                            <x-input-error :messages="$errors->get('content')" class="mt-1" />
                        </div>

                        <div id="poll-section" class="p-4 sm:p-5 bg-purple-50/70 border border-purple-200 rounded-lg space-y-4">
                            <div class="flex flex-wrap justify-between items-center gap-2">
                                <div>
                                    <h3 class="font-semibold text-gray-800 text-sm">Варианты ответа для опроса</h3>
                                    <p class="text-xs text-gray-500">Заполните от 2 до 6 вариантов ответа.</p>
                                </div>
                                <button type="button" id="add-option-btn"
                                        class="px-3 py-1.5 bg-purple-600 text-white text-xs font-semibold rounded-md hover:bg-purple-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                    + Добавить вариант
                                </button>
                            </div>

                            <div id="options-container" class="space-y-2.5">
                                @foreach(old('variations', ['', '']) as $index => $val)
                                    <div class="flex items-center gap-2 option-row">
                                        <input dusk="create-appeal-type-variation-{{ $index }}" type="text" name="variations[]" value="{{ $val }}" required
                                               placeholder="Вариант ответа {{ $index + 1 }}"
                                               class="w-full border-gray-300 focus:border-purple-500 focus:ring-purple-500 rounded-lg shadow-sm text-sm">
                                        <button type="button" title="Удалить вариант"
                                                class="remove-option-btn px-3 py-2 bg-red-100 text-red-600 hover:bg-red-200 rounded-lg text-sm font-medium transition shrink-0">
                                            ✕
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                          <x-input-error :messages="$errors->get('variations')" class="mt-1" />
                          <x-input-error :messages="\Illuminate\Support\Arr::flatten($errors->get('variations.*'))" class="mt-1" />

                            <div>
                                <label for="expired_at" class="block text-sm font-medium text-gray-700 mb-1">Дата окончания опроса</label>
                                <input type="datetime-local" id="expired_at" name="expired_at"
                                       min="{{ now()->format('Y-m-d\TH:i') }}"
                                       value="{{ old('expired_at', now()->addDays(3)->format('Y-m-d\TH:i')) }}"
                                       class="w-full sm:w-auto border-gray-300 focus:border-purple-500 focus:ring-purple-500 rounded-lg shadow-sm text-sm">
                                <x-input-error :messages="$errors->get('expired_at')" class="mt-1" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end sm:justify-start gap-3 pt-4 border-t border-gray-200">
                            <button dusk="create-appeal-submit" type="submit"
                                    class="w-full sm:w-auto px-6 py-2.5 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">
                                Создать опрос
                            </button>
                        </div>
                    </form>
                @endif

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnS = document.getElementById('btn-type-suggestion');
            const btnP = document.getElementById('btn-type-poll');
            const formS = document.getElementById('form-suggestion');
            const formP = document.getElementById('form-poll');
            const cont = document.getElementById('options-container');
            const addBtn = document.getElementById('add-option-btn');

            function updateOptionsUI() {
                if (!cont) return;
                const rows = cont.querySelectorAll('.option-row');
                rows.forEach((row, idx) => {
                    const input = row.querySelector('input');
                    const delBtn = row.querySelector('.remove-option-btn');
                    if (input) input.placeholder = `Вариант ответа ${idx + 1}`;
                    if (delBtn) delBtn.classList.toggle('hidden', rows.length <= 2);
                });
                if (addBtn) addBtn.disabled = rows.length >= 6;
            }

            function switchForm(type) {
                if (!formS || !formP || !btnS || !btnP) return;
                const isPoll = type === 'poll';

                const activeClass = 'py-2.5 px-4 rounded-lg border text-sm font-semibold transition border-blue-600 bg-blue-50 text-blue-700';
                const inactiveClass = 'py-2.5 px-4 rounded-lg border text-sm font-semibold transition border-gray-300 bg-white text-gray-700 hover:bg-gray-50';

                formS.classList.toggle('hidden', isPoll);
                formP.classList.toggle('hidden', !isPoll);

                formS.querySelectorAll('input, select, textarea').forEach(el => {
                    if (el.name !== '_token') el.disabled = isPoll;
                });
                formP.querySelectorAll('input, select, textarea').forEach(el => {
                    if (el.name !== '_token') el.disabled = !isPoll;
                });

                btnP.className = isPoll ? activeClass : inactiveClass;
                btnS.className = !isPoll ? activeClass : inactiveClass;
            }

            if (cont && addBtn) {
                updateOptionsUI();

                addBtn.addEventListener('click', () => {
                    const count = cont.querySelectorAll('.option-row').length;
                    if (count >= 6) return;

                    const row = document.createElement('div');
                    row.className = 'flex items-center gap-2 option-row';
                    row.innerHTML = `
                        <input type="text" name="variations[]" required placeholder="Вариант ответа ${count + 1}" class="w-full border-gray-300 focus:border-purple-500 focus:ring-purple-500 rounded-lg shadow-sm text-sm">
                        <button type="button" title="Удалить вариант" class="remove-option-btn px-3 py-2 bg-red-100 text-red-600 hover:bg-red-200 rounded-lg text-sm font-medium transition shrink-0">✕</button>
                    `;
                    cont.appendChild(row);
                    updateOptionsUI();
                });

                cont.addEventListener('click', (e) => {
                    const btn = e.target.closest('.remove-option-btn');
                    if (btn && cont.querySelectorAll('.option-row').length > 2) {
                        btn.closest('.option-row').remove();
                        updateOptionsUI();
                    }
                });
            }

            if (btnS && btnP && formP) {
                const hasPollOldData = @json(old('variations') !== null || old('expired_at') !== null);
                switchForm(hasPollOldData ? 'poll' : 'suggestion');

                btnS.addEventListener('click', () => switchForm('suggestion'));
                btnP.addEventListener('click', () => switchForm('poll'));
            }
        });
    </script>
</x-app-layout>