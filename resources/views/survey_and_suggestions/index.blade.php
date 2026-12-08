<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Опросы и предложения по улучшению</h2>
            <a dusk="create-appeal-btn" href="{{ route('appeals.create') }}" class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">
                + Создать обращение
            </a>
        </div>
    </x-slot>



    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success_message'))
                <div class="p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded-lg shadow-sm">
                    {{ session('success_message') }}
                </div>
            @endif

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

            {{-- 2. ПЕРЕКЛЮЧАТЕЛЬ ВКЛАДОК И ФИЛЬТРЫ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-5">
                <div class="flex gap-3 border-b border-gray-200 pb-4">
                    <button type="button" data-switch-type="suggestion"
                            class="px-5 py-2.5 rounded-lg text-sm font-semibold transition {{ ! $isPoll ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Предложения
                    </button>
                    <button dusk="appeals-survey-list-btn" type="button" data-switch-type="poll" 
                            class="px-5 py-2.5 rounded-lg text-sm font-semibold transition {{ $isPoll ? 'bg-purple-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Опросы
                    </button>
                </div>

                <form id="filters-form" method="GET" action="{{ url()->current() }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <input type="hidden" name="type" id="filter-type-input" value="{{ $activeType }}">

                    <div>
                        <label for="filter-category" class="block text-sm font-medium text-gray-700 mb-1">Категория</label>
                        <select name="category" id="filter-category" class="w-full border-gray-300 rounded-lg shadow-sm">
                            <option value="">Все категории</option>
                            @foreach(($categories ?? []) as $cat)
                                <option value="{{ $cat->id }}" @selected((string) request('category') === (string) $cat->id)>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if(! $isPoll)
                        <div>
                            <label for="filter-status" class="block text-sm font-medium text-gray-700 mb-1">Статус</label>
                            <select name="status" id="filter-status" class="w-full border-gray-300 rounded-lg shadow-sm">
                                <option value="">Все статусы</option>
                                <option value="open" @selected(request('status') === 'open')>Новое / Активно</option>
                                <option value="in_progress" @selected(request('status') === 'in_progress')>На рассмотрении</option>
                                <option value="apply" @selected(request('status') === 'apply')>Принято / Завершено</option>
                                <option value="reject" @selected(request('status') === 'reject')>Отклонено</option>
                            </select>
                        </div>
                    @else
                        <div>
                            <label for="filter-date-input" class="block text-sm font-medium text-gray-700 mb-1">Активны до даты</label>
                            <input type="datetime-local" name="expired_at" id="filter-date-input"
                                   value="{{ request('expired_at') }}"
                                   class="w-full border-gray-300 rounded-lg shadow-sm">
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm font-semibold rounded-lg hover:bg-gray-700 transition">
                            Применить
                        </button>
                        <a href="{{ url()->current() . '?type=' . $activeType }}"
                           class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-300 transition">
                            Сбросить
                        </a>
                    </div>
                </form>
            </div>

            {{-- 3. СПИСОК ПРЕДЛОЖЕНИЙ ИЛИ ОПРОСОВ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-bold mb-4">
                    {{ $isPoll ? 'Список опросов' : 'Список предложений' }}
                </h3>

                @php $items = $isPoll ? ($surveys ?? []) : ($suggestions ?? []); @endphp

                <div class="space-y-4">
                    @forelse($items as $item)
                        <x-survey_and_suggestions.appeal-card :item="$item" :is-poll="$isPoll" />
                    @empty
                        <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                            {{ $isPoll ? 'Опросов по выбранным фильтрам не найдено.' : 'Предложений по выбранным фильтрам не найдено.' }}
                        </div>
                    @endforelse
                </div>

                    @if(method_exists($items, 'links'))
                        <div class="mt-6">
                            {{ $items->withQueryString()->links() }}
                        </div>
                    @endif
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('filters-form');
            const typeInput = document.getElementById('filter-type-input');

            document.querySelectorAll('[data-switch-type]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const nextType = btn.dataset.switchType;
                    typeInput.value = nextType;

                    // При переключении вкладки убираем ?page=, чтобы не попасть на несуществующую страницу другой вкладки
                    const url = new URL(form.action || window.location.href);
                    const params = new URLSearchParams(new FormData(form));
                    params.set('type', nextType);
                    params.delete('page');

                    window.location.href = `${url.pathname}?${params.toString()}`;
                });
            });
        });
    </script>
</x-app-layout>