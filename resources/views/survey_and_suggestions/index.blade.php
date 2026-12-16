<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Опросы и предложения по улучшению</h2>
            <a dusk="create-appeal-btn" href="{{ route('appeals.create') }}" class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition">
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
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg px-5 py-4 border-l-4 border-indigo-500 flex items-center justify-between">
                    <span class="text-sm font-medium text-gray-600">Общее количество обращений</span>
                    <span class="text-2xl font-bold text-gray-900">{{ $total_appeals ?? 0 }}</span>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg px-5 py-4 border-l-4 border-emerald-500 flex items-center justify-between">
                    <span class="text-sm font-medium text-gray-600">Рассмотренных обращений</span>
                    <span class="text-2xl font-bold text-gray-900">{{ $total_reviewed_suggestions ?? 0 }}</span>
                </div>
            </div>

            {{-- 2. ПЕРЕКЛЮЧАТЕЛЬ ВКЛАДОК И ФИЛЬТРЫ --}}
             <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-5">
                {{-- Вкладки Предложения / Опросы --}}
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 pb-4">
                    <div class="inline-flex rounded-lg bg-gray-100 p-1">
                        <button type="button" data-switch-type="suggestion"
                                class="px-5 py-2 rounded-md text-sm font-semibold transition {{ ! $isPoll ? 'bg-white text-indigo-600 shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                            Предложения
                        </button>
                        <button dusk="appeals-survey-list-btn" type="button" data-switch-type="poll"
                                class="px-5 py-2 rounded-md text-sm font-semibold transition {{ $isPoll ? 'bg-white text-purple-600 shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                            Опросы
                        </button>
                    </div>

                    @if(request()->hasAny(['category', 'status', 'expired_at']) && (request('category') || request('status') || request('expired_at')))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium {{ $isPoll ? 'bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20' : 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $isPoll ? 'bg-purple-600' : 'bg-indigo-600' }}"></span>
                            Фильтры активны
                        </span>
                    @endif
                </div>

                {{-- Форма фильтрации на штатных Blade-компонентах --}}
                <form id="filters-form" method="GET" action="{{ url()->current() }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                    <input type="hidden" name="type" id="filter-type-input" value="{{ $activeType }}">

                    {{-- Категория --}}
                    <div class="lg:col-span-4">
                        <x-input-label for="filter-category" :value="__('Категория')" class="mb-1" />
                        <select name="category" id="filter-category"
                                class="block w-full py-2 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">Все категории</option>
                            @foreach(($categories ?? []) as $cat)
                                <option value="{{ $cat->id }}" @selected((string) request('category') === (string) $cat->id)>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Статус (для предложений) или Дата (для опросов) --}}
                    @if(! $isPoll)
                        <div class="lg:col-span-4">
                            <x-input-label for="filter-status" :value="__('Статус')" class="mb-1" />
                            <select name="status" id="filter-status"
                                    class="block w-full py-2 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                <option value="">Все статусы</option>
                                <option value="open" @selected(request('status') === 'open')>Новое / Активно</option>
                                <option value="in_progress" @selected(request('status') === 'in_progress')>На рассмотрении</option>
                                <option value="apply" @selected(request('status') === 'apply')>Принято / Завершено</option>
                                <option value="reject" @selected(request('status') === 'reject')>Отклонено</option>
                            </select>
                        </div>
                    @else
                        <div class="lg:col-span-4">
                            <x-input-label for="filter-date-input" :value="__('Активны до даты')" class="mb-1" />
                            <x-text-input type="datetime-local" name="expired_at" id="filter-date-input"
                                            :value="request('expired_at')"
                                            class="block w-full py-2 text-sm" />
                        </div>
                    @endif

                    {{-- Кнопки действий --}}
                    <div class="sm:col-span-2 lg:col-span-4 flex items-center gap-2">
                        <x-primary-button class="w-full sm:w-auto justify-center py-2.5">
                            {{ __('Применить') }}
                        </x-primary-button>

                        <a href="{{ url()->current() . '?type=' . $activeType }}" class="w-full sm:w-auto">
                            <x-secondary-button type="button" class="w-full justify-center py-2.5">
                                {{ __('Сбросить') }}
                            </x-secondary-button>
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