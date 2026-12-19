<x-app-layout>
    <x-slot name="header">
        <h2 class="font-sans font-semibold text-xl text-slate-900 leading-tight">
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

    <div class="py-8 sm:py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @php
                $user = Auth::user();
                $avatarUrl = $user->avatar_path
                    ? Storage::disk('public')->url($user->avatar_path)
                    : null;
            @endphp

            {{-- Объединённый блок: приветствие + аватарка + переход в профиль --}}
            <a href="{{ route('profile.edit') }}"
               class="flex items-center justify-between gap-4 p-6 mb-6 bg-slate-50 rounded-lg border border-slate-200 hover:bg-blue-50/40 hover:border-blue-200 transition group">
                <div class="flex items-center gap-4 min-w-0">
                    @if($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="Аватар"
                             class="h-16 w-16 rounded-full object-cover border border-slate-300 shrink-0">
                    @else
                        <div class="h-16 w-16 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-500 text-xs shrink-0">
                            Нет фото
                        </div>
                    @endif

                    <div class="min-w-0">
                        <h3 class="text-lg font-bold text-slate-900 group-hover:text-blue-900 transition truncate">
                            Добро пожаловать, {{ $user->name }}!
                        </h3>
                        <p class="text-sm text-slate-600">
                            Мой профиль — личные данные и управление аватаркой
                        </p>

                        @if($user->avatar_status === 'pending')
                            <p class="text-xs text-amber-800 mt-1">Аватарка на модерации</p>
                        @elseif($user->avatar_status === 'rejected')
                            <p class="text-xs text-rose-800 mt-1">Аватарка отклонена — загрузите новую</p>
                        @endif
                    </div>
                </div>

                <span class="text-sm font-medium text-blue-900 group-hover:underline shrink-0">
                    Перейти в профиль →
                </span>
            </a>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                {{-- Учебное расписание --}}
                <a href="{{ route('study-schedule.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                    <h4 class="font-semibold text-lg text-slate-900 mb-2">Учебное расписание</h4>
                    <p class="text-sm text-slate-600">Занятия на сегодня, текущую неделю и две недели, кабинеты</p>
                </a>

                {{-- Загрузка расписания (учебная часть) --}}
                @if(in_array(Auth::user()->role, ['study_office', 'admin'], true))
                    <a href="{{ route('study-schedule.manage') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Загрузка расписания</h4>
                        <p class="text-sm text-slate-600">Импорт Excel на 2 недели, назначение кабинетов, правка пар</p>
                    </a>
                @endif

                {{-- Расписание экзаменов --}}
                <a href="{{ route('examSchedules.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                    <h4 class="font-semibold text-lg text-slate-900 mb-2">Расписание экзаменов</h4>
                    <p class="text-sm text-slate-600">Расписание экзаменов и дифференцированных зачётов</p>
                </a>

                {{-- 2.5. Старшинский журнал / Справки и рапорты --}}
             @if(in_array(Auth::user()->role, ['sergeant', 'curator', 'commander', 'admin', 'study_office'], true))
                    <a href="{{ route('journal.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Старшинский журнал</h4>
                        <p class="text-sm text-slate-600">Посещаемость, справки и рапорты</p>
                    </a>
                @else
                    <a href="{{ route('journal.documents.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Справки и рапорты</h4>
                        <p class="text-sm text-slate-600">Загрузка и статус моих документов</p>
                    </a>
                @endif

                {{-- Мой журнал (курсант, старшина) --}}
                @if(in_array(Auth::user()->role, ['user', 'sergeant'], true))
                    <a href="{{ route('journal.cabinet') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Мой журнал</h4>
                        <p class="text-sm text-slate-600">Мои отметки за неделю, замечания и личная статистика</p>
                    </a>
                @endif

                {{-- Опросы и предложения --}}
                <a dusk="open-appeals-index-btn" href="{{ route('appeals.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                    <h4 class="font-semibold text-lg text-slate-900 mb-2">Опросы и предложения</h4>
                    <p class="text-sm text-slate-600">Предложения по улучшению и опросы группы</p>
                </a>

                {{-- Модерация аватарок --}}
                @if(Auth::user()->role === 'sergeant' || Auth::user()->role === 'admin')
                    <a href="{{ route('sergeant.avatars.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Модерация аватарок</h4>
                        <p class="text-sm text-slate-600">Одобрить или отклонить аватарки курсантов</p>
                    </a>
                @endif

                {{-- Управление курсантами (куратор, админ) --}}
                @if(Auth::user()->role === 'curator' || Auth::user()->role === 'admin')
                    <a href="{{ route('curator.students.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Управление курсантами</h4>
                        <p class="text-sm text-slate-600">Заполнить ФИО, группу, курс</p>
                    </a>
                @endif

                {{-- Модерация достижений --}}
                <x-achievements.moderation-card />

                {{-- Мои заявки (курсант) --}}
                @if(Auth::user()->role === 'user')
                    <a href="{{ route('student.requests.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Мои заявки</h4>
                        <p class="text-sm text-slate-600">Заказ справок и отслеживание статуса</p>
                    </a>
                @endif

                {{-- Заявки на справки (учебное отделение) --}}
                @if(Auth::user()->role === 'study_office')
                    <a href="{{ route('study-office.requests.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Заявки на справки</h4>
                        <p class="text-sm text-slate-600">Обработка заявок курсантов, выдача PDF и отказы</p>
                    </a>
                @endif

                {{-- Расписание звонков --}}
                <a href="{{ route('bells.templates.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                    <h4 class="font-semibold text-lg text-slate-900 mb-2">Расписание звонков</h4>
                    <p class="text-sm text-slate-600">Управление шаблонами звонков и изменениями на дату</p>
                </a>

                {{-- Рапорты --}}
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

                <a href="{{ $reportsRoute }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                    <h4 class="font-semibold text-lg text-slate-900 mb-2">Рапорты</h4>
                    <p class="text-sm text-slate-600">{{ $reportsText }}</p>
                </a>

                {{-- Задолженности --}}
                <a href="{{ route('debts.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                    <h4 class="font-semibold text-lg text-slate-900 mb-2">Задолженности</h4>
                    <p class="text-sm text-slate-600">Список задолженностей и управление ими</p>
                </a>

                {{-- НАШ МОДУЛЬ: Ведомость оценок и Посещаемость (curator, admin, study_office) --}}
                @if(in_array(Auth::user()->role, ['curator', 'admin', 'study_office'], true))
                    <a href="{{ route('journal-grades.grades.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Ведомость оценок</h4>
                        <p class="text-sm text-slate-600">Семестровые оценки и средний балл курсантов</p>
                    </a>

                    <a href="{{ route('journal-grades.journal.index') }}" class="block p-6 bg-white rounded-lg border border-slate-200 hover:border-blue-900 hover:bg-slate-50 transition">
                        <h4 class="font-semibold text-lg text-slate-900 mb-2">Посещаемость</h4>
                        <p class="text-sm text-slate-600">Недельная матрица, сводка за месяц и экспорт</p>
                    </a>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>