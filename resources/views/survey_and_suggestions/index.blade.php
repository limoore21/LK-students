<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Опросы и предложения по улучшению</h2>
            <a href="{{ route('appeals.create')  }}" class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">+ Создать обращение</a>
        </div>
    </x-slot>

    @php $activeType = request('type', 'suggestion'); @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- 1. БЛОК СТАТИСТИКИ --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-600">Общее количество обращений</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2">{{ $total_appeals ?? 0 }}</p>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-600">Рассмотренных обращений</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2">{{ $total_reviewed_suggestions ?? 0 }}</p>
                </div>
            </div>

            {{-- 2. ПЕРЕКЛЮЧАТЕЛЬ ВКЛАДОК И ДИНАМИЧЕСКИЕ ФИЛЬТРЫ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-5">
                <div class="flex gap-3 border-b border-gray-200 pb-4">
                    <button type="button" id="tab-suggestion"
                            class="px-5 py-2.5 rounded-lg text-sm font-semibold transition {{ $activeType !== 'poll' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Предложения
                    </button>
                    <button type="button" id="tab-poll"
                            class="px-5 py-2.5 rounded-lg text-sm font-semibold transition {{ $activeType === 'poll' ? 'bg-purple-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Опросы
                    </button>
                </div>

                <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <input type="hidden" name="type" id="filter-type-input" value="{{ $activeType }}">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Категория</label>
                        <select name="category" class="w-full border-gray-300 rounded-lg shadow-sm">
                            <option value="">Все категории</option>
                            @forelse(($categories ?? []) as $cat)
                                <option value="{{ $cat->id }}" @selected((string)request('category') === (string)$cat->id)>{{ $cat->name }}</option>
                            @empty
                                <option value="1" @selected(request('category') === '1')>Столовая</option>
                                <option value="2" @selected(request('category') === '2')>Общежитие</option>
                                <option value="3" @selected(request('category') === '3')>Кабинеты</option>
                                <option value="4" @selected(request('category') === '4')>Учебный процесс</option>
                                <option value="5" @selected(request('category') === '5')>Другое</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Статус</label>
                        <select name="status" class="w-full border-gray-300 rounded-lg shadow-sm">
                            <option value="">Все статусы</option>
                            <option value="open" @selected(request('status') === 'open')>Новое / Активно</option>
                            <option value="in_progress" @selected(request('status') === 'in_progress')>На рассмотрении</option>
                            <option value="apply" @selected(request('status') === 'apply')>Принято / Завершено</option>
                            <option value="reject" @selected(request('status') === 'reject')>Отклонено</option>
                        </select>
                    </div>

                    {{-- Фильтр по дате (появляется только для Опросов) --}}
                    <div id="filter-date-group" class="{{ $activeType === 'poll' ? '' : 'hidden' }}">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Дата опроса</label>
                        <input type="date" name="date" id="filter-date-input" value="{{ request('date') }}"
                               {{ $activeType === 'poll' ? '' : 'disabled' }}
                               class="w-full border-gray-300 rounded-lg shadow-sm">
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm font-semibold rounded-lg hover:bg-gray-700 transition">Применить</button>
                        <a href="{{ url()->current() }}" id="reset-filters-link" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-300 transition">Сбросить</a>
                    </div>
                </form>
            </div>

            {{-- 3. СПИСОК ОБРАЩЕНИЙ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 id="list-heading" class="text-lg font-bold mb-4">{{ $activeType === 'poll' ? 'Список опросов' : 'Список предложений' }}</h3>

                <div class="space-y-4">
                    @forelse(($appeals ?? []) as $item)
                        <a href="{{ route('appeals.show') }}" data-card-type="{{ $item->type ?? 'suggestion' }}"
                           class="appeal-card block p-5 bg-gray-50 rounded-lg border border-gray-200 hover:bg-white hover:border-blue-400 hover:shadow transition {{ ($item->type ?? 'suggestion') !== $activeType ? 'hidden' : '' }}">
                            <div class="flex flex-wrap justify-between items-center gap-2 mb-2 text-xs font-semibold">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 rounded {{ ($item->type ?? '') === 'poll' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ ($item->type ?? '') === 'poll' ? 'Опрос' : 'Предложение' }}
                                    </span>
                                    <span class="px-2.5 py-1 bg-gray-200 text-gray-700 rounded">{{ $item->category->name ?? 'Категория' }}</span>
                                    <span class="px-2.5 py-1 bg-yellow-100 text-yellow-800 rounded">{{ $item->status ?? 'Новое' }}</span>
                                </div>
                                <span class="text-gray-500 font-normal">{{ optional($item->created_at)->format('d.m.Y H:i') }}</span>
                            </div>
                            <h4 class="font-bold text-lg text-gray-900 mb-1">{{ $item->title }}</h4>
                            <p class="text-sm text-gray-600 mb-3">{{ Str::limit($item->content, 140) }}</p>
                            <div class="flex justify-between items-center text-xs text-gray-500 pt-3 border-t border-gray-200">
                                <span>Автор: <strong class="text-gray-700">{{ ($item->is_anonymously ?? false) ? 'Аноним' : ($item->user->name ?? 'Курсант') }}</strong></span>
                                <span class="text-blue-600 font-semibold">Открыть</span>
                            </div>
                        </a>
                    @empty
                        {{-- Тестовые карточки для Предложений --}}
                        <a href="{{ route('appeals.show') }}" data-card-type="suggestion"
                           class="appeal-card block p-5 bg-gray-50 rounded-lg border border-gray-200 hover:bg-white hover:border-blue-400 hover:shadow transition {{ $activeType === 'poll' ? 'hidden' : '' }}">
                            <div class="flex flex-wrap justify-between items-center gap-2 mb-2 text-xs font-semibold">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 bg-blue-100 text-blue-800 rounded">Предложение</span>
                                    <span class="px-2.5 py-1 bg-gray-200 text-gray-700 rounded">Столовая</span>
                                    <span class="px-2.5 py-1 bg-yellow-100 text-yellow-800 rounded">Новое</span>
                                </div>
                                <span class="text-gray-500 font-normal">04.12.2026 14:20</span>
                            </div>
                            <h4 class="font-bold text-lg text-gray-900 mb-1">Добавить больше вторых блюд в меню на обед</h4>
                            <p class="text-sm text-gray-600 mb-3">Предлагаю расширить ассортимент гарниров и мясных блюд в столовой на третьей перемене.</p>
                            <div class="flex justify-between items-center text-xs text-gray-500 pt-3 border-t border-gray-200">
                                <span>Автор: <strong class="text-gray-700">Курсант Иванов А.С.</strong></span>
                                <span class="text-blue-600 font-semibold">Открыть</span>
                            </div>
                        </a>

                        {{-- Тестовые карточки для Опросов --}}
                        <a href="{{ route('appeals.show') }}" data-card-type="poll"
			 class="appeal-card block p-5 bg-gray-50 rounded-lg border border-gray-200 hover:bg-white hover:border-blue-400 hover:shadow transition {{ $activeType !== 'poll' ? 'hidden' : '' }}">
                            <div class="flex flex-wrap justify-between items-center gap-2 mb-2 text-xs font-semibold">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 bg-purple-100 text-purple-800 rounded">Опрос</span>
                                    <span class="px-2.5 py-1 bg-gray-200 text-gray-700 rounded">Учебный процесс</span>
                                    <span class="px-2.5 py-1 bg-indigo-100 text-indigo-800 rounded">Активно</span>
                                </div>
                                <span class="text-gray-500 font-normal">03.12.2026 11:15</span>
                            </div>
                            <h4 class="font-bold text-lg text-gray-900 mb-1">В какое время удобнее проводить дополнительные консультации?</h4>
                            <p class="text-sm text-gray-600 mb-3">Просим курсантов группы проголосовать за оптимальное время проведения консультаций перед сессией.</p>
                            <div class="flex justify-between items-center text-xs text-gray-500 pt-3 border-t border-gray-200">
                                <span>Автор: <strong class="text-gray-700">Старшина Петров Д.В.</strong></span>
                                <span class="text-purple-700 font-medium">До 06.12.2026 • <span class="text-blue-600 font-semibold">Открыть</span></span>
                            </div>
                        </a>
                    @endforelse
                </div>

                @if(isset($appeals) && method_exists($appeals, 'links'))
                    <div class="mt-6">{{ $appeals->withQueryString()->links() }}</div>
                @endif
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tabSug = document.getElementById('tab-suggestion'), tabPoll = document.getElementById('tab-poll');
            const typeInput = document.getElementById('filter-type-input'), dateGroup = document.getElementById('filter-date-group');
            const dateInput = document.getElementById('filter-date-input'), heading = document.getElementById('list-heading');
            const resetLink = document.getElementById('reset-filters-link'), cards = document.querySelectorAll('.appeal-card');

            function switchTab(type) {
                const isPoll = type === 'poll';
                typeInput.value = type;
                dateGroup.classList.toggle('hidden', !isPoll);
                dateInput.disabled = !isPoll;
                heading.textContent = isPoll ? 'Список опросов' : 'Список предложений';
                resetLink.href = "{{ url()->current() }}?type=" + type;

                tabSug.className = !isPoll ? 'px-5 py-2.5 rounded-lg text-sm font-semibold transition bg-blue-600 text-white shadow-sm' : 'px-5 py-2.5 rounded-lg text-sm font-semibold transition bg-gray-100 text-gray-700 hover:bg-gray-200';
                tabPoll.className = isPoll ? 'px-5 py-2.5 rounded-lg text-sm font-semibold transition bg-purple-600 text-white shadow-sm' : 'px-5 py-2.5 rounded-lg text-sm font-semibold transition bg-gray-100 text-gray-700 hover:bg-gray-200';

                cards.forEach(c => c.classList.toggle('hidden', c.dataset.cardType !== type));
            }

            tabSug.onclick = () => switchTab('suggestion');
            tabPoll.onclick = () => switchTab('poll');
        });
    </script>
</x-app-layout>
