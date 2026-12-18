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

{{--    <div class="py-12">--}}
{{--        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">--}}
{{--            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">--}}
{{--                <h3 class="text-lg font-bold text-gray-900 mb-6">Добро пожаловать, {{ Auth::user()->name }}!</h3>--}}
{{--                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">--}}

                @php
                    $user = Auth::user();
                    $avatarUrl = $user->avatar_path
                        ? Storage::disk('public')->url($user->avatar_path)
                        : null;
                @endphp

                {{-- Объединённый блок: приветствие + аватарка + переход в профиль --}}
                <a href="{{ route('profile.edit') }}"
                   class="flex items-center justify-between gap-4 p-6 mb-6 bg-slate-100/80 rounded-lg border border-slate-200/90 hover:bg-slate-200/70 hover:border-slate-300 transition group">
                    <div class="flex items-center gap-4 min-w-0">
                        @if($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="Аватар"
                                 class="h-16 w-16 rounded-full object-cover border border-slate-300 shrink-0">
                        @else
                            <div class="h-16 w-16 rounded-full bg-slate-200 flex items-center justify-center text-slate-500 text-xs shrink-0">
                                Нет фото
                            </div>
                        @endif

                        <div class="min-w-0">
                            <h3 class="text-lg font-bold text-gray-900 group-hover:text-indigo-700 transition truncate">
                                Добро пожаловать, {{ $user->name }}!
                            </h3>
                            <p class="text-sm text-gray-600">
                                Мой профиль — личные данные и управление аватаркой
                            </p>

                            @if($user->avatar_status === 'pending')
                                <p class="text-xs text-amber-600 mt-1">Аватарка на модерации</p>
                            @elseif($user->avatar_status === 'rejected')
                                <p class="text-xs text-rose-600 mt-1">Аватарка отклонена — загрузите новую</p>
                            @endif
                        </div>
                    </div>

                    <span class="text-sm font-medium text-indigo-600 group-hover:underline shrink-0">
                        Перейти в профиль →
                    </span>
                </a>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                    {{-- 2. Учебное расписание (для всех) --}}
                    <a href="{{ route('study-schedule.index') }}" class="block p-6 bg-sky-100/75 rounded-lg border border-sky-200/90 hover:bg-sky-200/65 hover:border-sky-300 transition">
                        <h4 class="font-semibold text-lg text-gray-900 mb-2">Учебное расписание</h4>
                        <p class="text-sm text-gray-600">Занятия на сегодня, текущую неделю и две недели, кабинеты</p>
                    </a>

                    {{-- 2.1. Панель расписания для учебной части --}}
                    @if(in_array(Auth::user()->role, ['study_office', 'admin'], true))
                        <a href="{{ route('study-schedule.manage') }}" class="block p-6 bg-indigo-100/70 rounded-lg border border-indigo-200/90 hover:bg-indigo-200/60 hover:border-indigo-300 transition">
                            <h4 class="font-semibold text-lg text-gray-900 mb-2">Загрузка расписания</h4>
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
                        <a href="{{ route('journal.index') }}" class="block p-6 bg-emerald-100/75 rounded-lg border border-emerald-200/90 hover:bg-emerald-200/65 hover:border-emerald-300 transition">
                            <h4 class="font-semibold text-lg text-gray-900 mb-2">Старшинский журнал</h4>
                            <p class="text-sm text-gray-600">Посещаемость, справки и рапорты</p>
                        </a>
                    @else
                        <a href="{{ route('journal.documents.index') }}" class="block p-6 bg-emerald-100/75 rounded-lg border border-emerald-200/90 hover:bg-emerald-200/65 hover:border-emerald-300 transition">
                            <h4 class="font-semibold text-lg text-gray-900 mb-2">Справки и рапорты</h4>
                            <p class="text-sm text-gray-600">Загрузка и статус моих документов</p>
                        </a>
                    @endif

                    {{-- 2.6. Мой журнал (только для курсанта) --}}
                    @if(in_array(Auth::user()->role, ['user', 'sergeant'], true))
                        <a href="{{ route('journal.cabinet') }}" class="block p-6 bg-teal-100/70 rounded-lg border border-teal-200/90 hover:bg-teal-200/60 hover:border-teal-300 transition">
                            <h4 class="font-semibold text-lg text-gray-900 mb-2">Мой журнал</h4>
                            <p class="text-sm text-gray-600">Мои отметки за неделю, замечания и личная статистика</p>
                        </a>
                    @endif

                    {{-- Опросы и предложения (Добавили для всех) --}}
                    <a dusk="open-appeals-index-btn" href="{{ route('appeals.index') }}" class="block p-6 bg-indigo-100/70 rounded-lg border border-indigo-200/90 hover:bg-indigo-200/60 hover:border-indigo-300 transition">
                        <h4 class="font-semibold text-lg text-gray-900 mb-2">Опросы и предложения</h4>
                        <p class="text-sm text-gray-600">Предложения по улучшению и опросы группы</p>
                    </a>

                    {{-- 3. Панель старшины --}}
                    @if(Auth::user()->role === 'sergeant' || Auth::user()->role === 'admin')
                        <a href="{{ route('sergeant.avatars.index') }}" class="block p-6 bg-violet-100/70 rounded-lg border border-violet-200/90 hover:bg-violet-200/60 hover:border-violet-300 transition">
                            <h4 class="font-semibold text-lg text-gray-900 mb-2">Модерация аватарок</h4>
                            <p class="text-sm text-gray-600">Одобрить или отклонить аватарки курсантов</p>
                        </a>
                    @endif

                    {{-- 4. Панель куратора --}}
                    @if(Auth::user()->role === 'curator' || Auth::user()->role === 'admin')
                        <a href="{{ route('curator.students.index') }}" class="block p-6 bg-sky-100/75 rounded-lg border border-sky-200/90 hover:bg-sky-200/65 hover:border-sky-300 transition">
                            <h4 class="font-semibold text-lg text-gray-900 mb-2">Управление курсантами</h4>
                            <p class="text-sm text-gray-600">Заполнить ФИО, группу, курс</p>
                        </a>
                    @endif

                    {{-- 5. Модерация достижений (классный руководитель, со счётчиком заявок) --}}
                    <x-achievements.moderation-card />

                    {{-- 6. МОИ ЗАЯВКИ НА СПРАВКИ (Только для курсанта) --}}
                    @if(Auth::user()->role === 'user')
                        <a href="{{ route('student.requests.index') }}" class="block p-6 bg-emerald-100/75 rounded-lg border border-emerald-200/90 hover:bg-emerald-200/65 hover:border-emerald-300 transition">
                            <h4 class="font-semibold text-lg text-gray-900 mb-2">Мои заявки</h4>
                            <p class="text-sm text-gray-600">Заказ справок и отслеживание статуса</p>
                        </a>
                    @endif

                    {{-- 7. ЗАЯВКИ НА СПРАВКИ (Только для учебного отделения) --}}
                    @if(Auth::user()->role === 'study_office')
                        <a href="{{ route('study-office.requests.index') }}" class="block p-6 bg-teal-100/70 rounded-lg border border-teal-200/90 hover:bg-teal-200/60 hover:border-teal-300 transition">
                            <h4 class="font-semibold text-lg text-gray-900 mb-2">Заявки на справки</h4>
                            <p class="text-sm text-gray-600">Обработка заявок курсантов, выдача PDF и отказы</p>
                        </a>
                    @endif

                    {{-- 8. Расписание звонков --}}
                    <a href="{{ route('bells.templates.index') }}" class="block p-6 bg-indigo-100/70 rounded-lg border border-indigo-200/90 hover:bg-indigo-200/60 hover:border-indigo-300 transition">
                        <h4 class="font-semibold text-lg text-gray-900 mb-2">Расписание звонков</h4>
                        <p class="text-sm text-gray-600">Управление шаблонами звонков и изменениями на дату</p>
                    </a>

                    <!-- Карточка для модуля рапортов -->

                    {{-- Карточка для модуля рапортов --}}
                    @php
                        $reportsRoute = match(auth()->user()->role) {
                            'curator' => route('curator.reports.index'),
                            'commander' => route('commander.reports.index'),
                            'study_office', 'admin' => route('study-office.reports.index'),
                            default => route('student.reports.index'),
                        };
                        $reportsText = match(auth()->user()->role) {
                            'curator' => 'Согласование рапортов курсантов',
                            'commander' => 'Согласование рапортов роты',
                            'study_office', 'admin' => 'Итоговое решение по рапортам',
                            default => 'Подача рапортов и отслеживание статуса',
                        };
                    @endphp

                    <a href="{{ $reportsRoute }}" class="block p-6 bg-purple-50 rounded-lg border border-purple-200 hover:bg-purple-100 transition">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Рапорты</h3>
                        <p class="text-sm text-gray-600">{{ $reportsText }}</p>
                    </a>

                    {{-- 9. ЗАДОЛЖЕННОСТИ --}}
                    <a href="{{ route('debts.index') }}" class="block p-6 bg-amber-100/70 rounded-lg border border-amber-200/90 hover:bg-amber-200/60 hover:border-amber-300 transition">
                        <h4 class="font-semibold text-lg text-gray-900 mb-2">Задолженности</h4>
                        <p class="text-sm text-gray-600">Список задолженностей и управление ими</p>
                    </a>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
