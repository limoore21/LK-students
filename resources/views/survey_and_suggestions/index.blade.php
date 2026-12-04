<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Опросы и предложения по улучшению
            </h2>
            <a href="#" class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">
                Создать обращение
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- 1. БЛОК СТАТИСТИКИ --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-600">Общее количество обращений</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2">0</p>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-600">Рассмотренных обращений</p>
                    <p class="text-3xl font-bold text-gray-800 mt-2">0</p>
                </div>
            </div>

            {{-- 2. ПАНЕЛЬ ФИЛЬТРОВ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Тип</label>
                        <select name="type" class="w-full border-gray-300 rounded-lg shadow-sm">
                            <option value="">Все</option>
                            <option value="poll">Опрос</option>
                            <option value="suggestion">Предложение</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Категория</label>
                        <select name="category" class="w-full border-gray-300 rounded-lg shadow-sm">
                            <option value="">Все категории</option>
                            <option value="1">Столовая</option>
                            <option value="2">Общежитие</option>
                            <option value="3">Кабинеты</option>
                            <option value="4">Учебный процесс</option>
                            <option value="5">Другое</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Статус</label>
                        <select name="status" class="w-full border-gray-300 rounded-lg shadow-sm">
                            <option value="">Все статусы</option>
                            <option value="open">Новое</option>
                            <option value="in_progress">На рассмотрении</option>
                            <option value="apply">Принято</option>
                            <option value="reject">Отклонено</option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm font-semibold rounded-lg hover:bg-gray-700 transition">
                            Применить
                        </button>
                        <a href="/suggestions" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-300 transition">
                            Сбросить
                        </a>
                    </div>
                </form>
            </div>

            {{-- 3. СПИСОК ОБРАЩЕНИЙ - ТЕСТОВЫЕ КАРТОЧКИ ДЛЯ ВИДА!!! ЗАГЛУШКИ  --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-bold mb-4">Список обращений</h3>

                <div class="space-y-4">
                    {{-- Пример карточки 1 --}}
                    <a href="#" class="block p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition border border-gray-200">
                        <div class="flex items-center gap-2 text-xs text-gray-500 mb-2">
                            <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded font-medium">Предложение</span>
                            <span class="px-2 py-1 bg-gray-200 text-gray-700 rounded">Столовая</span>
                            <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded">Новое</span>
                            <span>03.12.2026 15:00</span>
                        </div>
                        <h4 class="font-semibold text-lg text-gray-800 mb-1">Добавить больше вторых блюд в меню</h4>
                        <p class="text-sm text-gray-600">Автор: Миржан Мишка</p>
                    </a>

                    {{-- Пример карточки 2 --}}
                    <a href="#" class="block p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition border border-gray-200">
                        <div class="flex items-center gap-2 text-xs text-gray-500 mb-2">
                            <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded font-medium">Опрос</span>
                            <span class="px-2 py-1 bg-gray-200 text-gray-700 rounded">Учебный процесс</span>
                            <span class="px-2 py-1 bg-indigo-100 text-indigo-700 rounded">На рассмотрении</span>
                            <span>02.12.2026 12:30</span>
                        </div>
                        <h4 class="font-semibold text-lg text-gray-800 mb-1">Удобно ли текущее расписание консультаций?</h4>
                        <p class="text-sm text-gray-600">Автор: Аноним</p>
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
