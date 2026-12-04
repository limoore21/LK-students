<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Личный кабинет курсанта
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-bold mb-6">Добро пожаловать, {{ Auth::user()->name }}!</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                    {{-- 1. Мой профиль --}}
                    <a href="{{ route('profile.edit') }}" class="block p-6 bg-blue-50 rounded-lg hover:bg-blue-100 transition">
                        <h4 class="font-semibold text-lg mb-2">Мой профиль</h4>
                        <p class="text-sm text-gray-600">ФИО, группа, аватарка и смена пароля</p>
                    </a>

                    {{-- 2. Расписание (Добавили для всех) --}}
                    <a href="{{ route('schedule.index') }}" class="block p-6 bg-orange-50 rounded-lg hover:bg-orange-100 transition border border-orange-200">
                        <h4 class="font-semibold text-lg mb-2">Расписание</h4>
                        <p class="text-sm text-gray-600">Расписание экзаменов и дифференцированных зачётов</p>
                    </a>

                    {{-- 3. Панель старшины --}}
                    @if(Auth::user()->role === 'sergeant' || Auth::user()->role === 'admin')
                        <a href="{{ route('sergeant.avatars.index') }}" class="block p-6 bg-purple-50 rounded-lg hover:bg-purple-100 transition border border-purple-200">
                            <h4 class="font-semibold text-lg mb-2">Модерация аватарок</h4>
                            <p class="text-sm text-gray-600">Одобрить или отклонить аватарки курсантов</p>
                        </a>
                    @endif

                    {{-- 4. Панель куратора --}}
                    @if(Auth::user()->role === 'curator' || Auth::user()->role === 'admin')
                        <a href="{{ route('curator.students.index') }}" class="block p-6 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition border border-indigo-200">
                            <h4 class="font-semibold text-lg mb-2">Управление курсантами</h4>
                            <p class="text-sm text-gray-600">Заполнить ФИО, группу, курс</p>
                        </a>
                    @endif

                    {{-- 5. Модерация достижений (классный руководитель) --}}
                    @if(Auth::user()->role === 'curator')
                        <a href="{{ route('curator.achievements.index') }}" class="block p-6 bg-amber-50 rounded-lg hover:bg-amber-100 transition border border-amber-200">
                            <h4 class="font-semibold text-lg mb-2">Модерация достижений</h4>
                            <p class="text-sm text-gray-600">Проверка грамот и дипломов курсантов ваших групп</p>
                        </a>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
