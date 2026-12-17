<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            @switch(Auth::user()->role)
                @case('study_office')
                    Панель учебного отделения
                    @break
                @case('curator')
                    Кабинет куратора
                    @break
                @case('teacher')
                    Кабинет преподавателя
                    @break
                @case('admin')
                    Панель администратора
                    @break
                @default
                    Личный кабинет курсанта
            @endswitch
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

                    {{-- 2. Учебное расписание (для всех) --}}
                    <a href="{{ route('study-schedule.index') }}" class="block p-6 bg-sky-50 rounded-lg hover:bg-sky-100 transition border border-sky-200">
                        <h4 class="font-semibold text-lg mb-2">Учебное расписание</h4>
                        <p class="text-sm text-gray-600">Занятия на сегодня, текущую неделю и две недели, кабинеты</p>
                    </a>

                    {{-- 2.1. Панель расписания для учебной части --}}
                    @if(in_array(Auth::user()->role, ['study_office', 'admin'], true))
                        <a href="{{ route('study-schedule.manage') }}" class="block p-6 bg-blue-50 rounded-lg hover:bg-blue-100 transition border border-blue-200">
                            <h4 class="font-semibold text-lg mb-2">Загрузка расписания</h4>
                            <p class="text-sm text-gray-600">Импорт Excel на 2 недели, назначение кабинетов, правка пар</p>
                        </a>
                    @endif

                    {{-- 2.2. Расписание экзаменов --}}
                    <a href="{{ route('examSchedules.index') }}" class="block p-6 bg-orange-50 rounded-lg hover:bg-orange-100 transition border border-orange-200">
                        <h4 class="font-semibold text-lg mb-2">Расписание экзаменов</h4>
                        <p class="text-sm text-gray-600">Расписание экзаменов и дифференцированных зачётов</p>
                    </a>

                    {{-- 2.5. Старшинский журнал / Справки и рапорты --}}
                    @if(in_array(Auth::user()->role, ['sergeant', 'curator', 'commander', 'admin'], true))
                        <a href="{{ route('journal.index') }}" class="block p-6 bg-green-50 rounded-lg hover:bg-green-100 transition border border-green-200">
                            <h4 class="font-semibold text-lg mb-2">Старшинский журнал</h4>
                            <p class="text-sm text-gray-600">Посещаемость, справки и рапорты</p>
                        </a>
                    @else
                        <a href="{{ route('journal.documents.index') }}" class="block p-6 bg-green-50 rounded-lg hover:bg-green-100 transition border border-green-200">
                            <h4 class="font-semibold text-lg mb-2">Справки и рапорты</h4>
                            <p class="text-sm text-gray-600">Загрузка и статус моих документов</p>
                        </a>
                    @endif

                    {{-- 2.6. Мой журнал (только для курсанта) --}}
                    @if(in_array(Auth::user()->role, ['user', 'sergeant'], true))
                        <a href="{{ route('journal.cabinet') }}" class="block p-6 bg-emerald-50 rounded-lg hover:bg-emerald-100 transition border border-emerald-200">
                            <h4 class="font-semibold text-lg mb-2">Мой журнал</h4>
                            <p class="text-sm text-gray-600">Мои отметки за неделю, замечания и личная статистика</p>
                        </a>
                    @endif

                    {{-- Опросы и предложения (Добавили для всех) --}}
                    <a dusk="open-appeals-index-btn" href="{{ route('appeals.index') }}" class="block p-6 bg-blue-50 rounded-lg hover:bg-blue-100 transition">
                        <h4 class="font-semibold text-lg mb-2">Опросы и предложения</h4>
                        <p class="text-sm text-gray-600">Предложения по улучшению и опросы группы</p>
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

                    {{-- 5. Модерация достижений (классный руководитель, со счётчиком заявок) --}}
                    <x-achievements.moderation-card />

                    {{-- 6. МОИ ЗАЯВКИ НА СПРАВКИ (Только для курсанта) --}}
                    @if(Auth::user()->role === 'user')
                        <a href="{{ route('student.requests.index') }}" class="block p-6 bg-green-50 rounded-lg hover:bg-green-100 transition border border-green-200">
                            <h4 class="font-semibold text-lg mb-2">Мои заявки</h4>
                            <p class="text-sm text-gray-600">Заказ справок и отслеживание статуса</p>
                        </a>
                    @endif

                    {{-- 7. ЗАЯВКИ НА СПРАВКИ (Только для учебного отделения) --}}
                    @if(Auth::user()->role === 'study_office')
                        <a href="{{ route('study-office.requests.index') }}" class="block p-6 bg-teal-50 rounded-lg hover:bg-teal-100 transition border border-teal-200">
                            <h4 class="font-semibold text-lg mb-2">Заявки на справки</h4>
                            <p class="text-sm text-gray-600">Обработка заявок курсантов, выдача PDF и отказы</p>
                        </a>
                    @endif

                    {{-- 8. Расписание звонков --}}
                    <a href="{{ route('bells.templates.index') }}" class="block p-6 bg-indigo-50 border border-indigo-100 rounded-lg hover:bg-indigo-100 transition">
                        <h3 class="text-lg font-semibold text-gray-900">Расписание звонков</h3>
                        <p class="mt-2 text-gray-600">Управление шаблонами звонков и изменениями на дату</p>
                    </a>


                    <!-- Карточка для модуля рапартов -->
                    <a href="
                        @if(auth()->user()->role === 'curator')
                            {{ route('curator.reports.index') }}
                        @elseif(auth()->user()->role === 'commander')
                            {{ route('commander.reports.index') }}
                        @elseif(auth()->user()->role === 'study_office')
                            {{ route('study_office.reports.index') }}
                        @else
                            {{ route('student.reports.index') }}
                        @endif
                    " class="block p-6 bg-purple-50 rounded-lg border border-purple-200 hover:bg-purple-100 transition">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Рапорты</h3>
                        <p class="text-sm text-gray-600">
                            @if(auth()->user()->role === 'curator')
                                Согласование рапортов курсантов
                            @elseif(auth()->user()->role === 'commander')
                                Утверждение рапортов роты
                            @elseif(auth()->user()->role === 'study_office')
                                Финальное согласование рапортов
                            @else
                                Подача рапортов и отслеживание статуса согласования
                            @endif
                        </p>
                    </a>



                    {{--9. ЗАДОЛЖЕННОСТИ --}}
                    <a href="{{ route('debts.index') }}" class="block p-6 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition border border-yellow-200">
                        <h4 class="font-semibold text-lg mb-2">Задолженности</h4>
                        <p class="text-sm text-gray-600">Список задолженностей и управление ими</p>
                    </a>


                </div>
            </div>
        </div>
    </div>
</x-app-layout>
