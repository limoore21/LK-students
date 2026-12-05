<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Создать обращение</h2>
            <a href="{{ route('appeals.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-300 transition">Назад к списку</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="#" class="space-y-5">
                    @csrf

                    @if(in_array(Auth::user()->role ?? '', ['sergeant', 'curator', 'admin']))
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Тип обращения</label>
                            <input type="hidden" name="type" id="appeal-type-input" value="{{ old('type', 'suggestion') }}">
                            <div class="grid grid-cols-2 gap-3">
                                <button type="button" id="btn-type-suggestion" class="py-2.5 px-4 rounded-lg border text-sm font-semibold transition border-blue-600 bg-blue-50 text-blue-700">Предложение</button>
                                <button type="button" id="btn-type-poll" class="py-2.5 px-4 rounded-lg border text-sm font-semibold transition border-gray-300 bg-white text-gray-700 hover:bg-gray-50">Опрос</button>
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Заголовок <span class="text-red-500">*</span></label>
                        <input type="text" id="title" name="title" value="{{ old('title') }}" minlength="5" maxlength="100" required placeholder="Краткая тема (от 5 до 100 символов)" class="w-full border-gray-300 rounded-lg shadow-sm">
                        <x-input-error :messages="$errors->get('title')" class="mt-1" />
                    </div>

                    <div>
                        <label for="appeal_category_id" class="block text-sm font-medium text-gray-700 mb-1">Категория <span class="text-red-500">*</span></label>
                        <select id="appeal_category_id" name="appeal_category_id" required class="w-full border-gray-300 rounded-lg shadow-sm">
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
                        <label for="content" class="block text-sm font-medium text-gray-700 mb-1">Текст обращения <span class="text-red-500">*</span></label>
                        <textarea id="content" name="content" rows="5" minlength="10" maxlength="2000" required placeholder="Опишите суть (от 10 до 2000 символов)..." class="w-full border-gray-300 rounded-lg shadow-sm">{{ old('content') }}</textarea>
                        <x-input-error :messages="$errors->get('content')" class="mt-1" />
                    </div>

                    <div id="anonymous-block" class="flex items-center gap-2 pt-1">
                        <input type="checkbox" id="is_anonymously" name="is_anonymously" value="1" @checked(old('is_anonymously')) class="rounded border-gray-300 text-blue-600 shadow-sm">
                        <label for="is_anonymously" class="text-sm text-gray-700">Отправить анонимно (имя и аватарка будут скрыты от других пользователей)</label>
                    </div>

                    @if(in_array(Auth::user()->role ?? '', ['sergeant', 'curator', 'admin']))
                        <div id="poll-section" class="hidden p-4 bg-purple-50 border border-purple-200 rounded-lg space-y-4">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h3 class="font-semibold text-gray-800 text-sm">Варианты ответа для опроса</h3>
                                    <p class="text-xs text-gray-500">Заполните от 2 до 6 вариантов ответа.</p>
                                </div>
                                <button type="button" id="add-option-btn" class="px-3 py-1.5 bg-purple-600 text-white text-xs font-semibold rounded-md hover:bg-purple-700 transition">+ Добавить вариант</button>
                            </div>

                            <div id="options-container" class="space-y-2">
                                @foreach(old('variations', ['', '']) as $index => $val)
                                    <div class="flex gap-2 option-row">
                                        <input type="text" name="variations[]" value="{{ $val }}" placeholder="Вариант ответа {{ $index + 1 }}" class="w-full border-gray-300 rounded-lg shadow-sm text-sm">
                                        <button type="button" class="remove-option-btn px-2.5 py-1 bg-red-100 text-red-600 rounded-lg text-sm">✕</button>
                                    </div>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('variations')" class="mt-1" />
                            <x-input-error :messages="$errors->get('variations.*')" class="mt-1" />

                            <div>
                                <label for="expired_at" class="block text-sm font-medium text-gray-700 mb-1">Дата окончания опроса</label>
                                <input type="datetime-local" id="expired_at" name="expired_at" min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('expired_at', now()->addDays(3)->format('Y-m-d\TH:i')) }}" class="border-gray-300 rounded-lg shadow-sm text-sm">
                                <x-input-error :messages="$errors->get('expired_at')" class="mt-1" />
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center gap-3 pt-4 border-t border-gray-200">
                        <button type="submit" class="px-6 py-2.5 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">Отправить обращение</button>
                        <a href="{{ url('/suggestions') }}" class="px-4 py-2.5 bg-gray-100 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-200 transition">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnS = document.getElementById('btn-type-suggestion'), btnP = document.getElementById('btn-type-poll');
            const typeIn = document.getElementById('appeal-type-input'), pollSec = document.getElementById('poll-section');
            const anonBlk = document.getElementById('anonymous-block'), cont = document.getElementById('options-container'), addBtn = document.getElementById('add-option-btn');

            function setType(type) {
                if (!pollSec) return;
                typeIn.value = type;
                const on = 'py-2.5 px-4 rounded-lg border text-sm font-semibold transition border-blue-600 bg-blue-50 text-blue-700';
                const off = 'py-2.5 px-4 rounded-lg border text-sm font-semibold transition border-gray-300 bg-white text-gray-700 hover:bg-gray-50';
                pollSec.classList.toggle('hidden', type !== 'poll');
                pollSec.querySelectorAll('input').forEach(i => i.disabled = (type !== 'poll'));
                if (anonBlk) { anonBlk.classList.toggle('hidden', type === 'poll'); if (type === 'poll') document.getElementById('is_anonymously').checked = false; }
                btnP.className = (type === 'poll') ? on : off;
                btnS.className = (type !== 'poll') ? on : off;
            }
            if (btnS && btnP) { setType(typeIn.value); btnS.onclick = () => setType('suggestion'); btnP.onclick = () => setType('poll'); }
            if (cont && addBtn) {
                addBtn.onclick = () => {
                    const n = cont.querySelectorAll('.option-row').length;
                    if (n >= 6) return;
                    const r = document.createElement('div'); r.className = 'flex gap-2 option-row';
                    r.innerHTML = `<input type="text" name="variations[]" placeholder="Вариант ответа ${n + 1}" class="w-full border-gray-300 rounded-lg shadow-sm text-sm"><button type="button" class="remove-option-btn px-2.5 py-1 bg-red-100 text-red-600 rounded-lg text-sm">✕</button>`;
                    cont.appendChild(r);
                };
                cont.onclick = e => { if (e.target.classList.contains('remove-option-btn')) e.target.closest('.option-row').remove(); };
            }
        });
    </script>
</x-app-layout>