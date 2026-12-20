<nav x-data="{ open: false }" class="bg-white border-b border-slate-200 shadow-sm sticky top-0 z-40">
    @php
        $user = Auth::user();
        $role = $user->role;

        $roleLabels = [
            'user'         => 'Курсант',
            'sergeant'     => 'Старшина',
            'teacher'      => 'Преподаватель',
            'curator'      => 'Классный руководитель',
            'study_office' => 'Учебное отделение',
            'admin'        => 'Администратор',
            'dispatcher'   => 'Диспетчер',
            'commander'    => 'Командир роты',
        ];
        $roleLabel = $roleLabels[$role] ?? $role;

        $daysRu = [
            1 => 'Понедельник', 2 => 'Вторник', 3 => 'Среда',
            4 => 'Четверг', 5 => 'Пятница', 6 => 'Суббота', 7 => 'Воскресенье',
        ];
        $todayLabel = $daysRu[now()->dayOfWeekIso] . ', ' . now()->format('d.m.Y');
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center gap-4">

            {{-- 1. БРЕНД + НАВИГАЦИЯ --}}
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0">
                    <x-application-logo class="block h-8 w-auto fill-current text-slate-800" />
                    <div class="leading-tight">
                        <span class="block text-sm font-bold text-slate-900">ЛК Курсанта</span>
                        <span class="hidden lg:block text-[10px] uppercase tracking-wider text-slate-400 font-semibold">КИМРТ</span>
                    </div>
                </a>

                {{-- Десктопная навигация --}}
                <div class="hidden md:flex items-center gap-1 bg-slate-100/80 p-1 rounded-lg border border-slate-200/70">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="!rounded-md !px-3 !py-1.5 !text-sm">
                        {{ __('Главная') }}
                    </x-nav-link>

                    {{-- Выпадающее меню «Разделы» --}}
                    <x-dropdown align="left" width="64">
                        <x-slot name="trigger">
                            <button type="button"
                                    class="inline-flex items-center gap-1 rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 hover:text-slate-900 hover:bg-white/70 transition">
                                Разделы
                                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <div class="px-4 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Учёба</div>
                            <x-dropdown-link :href="route('study-schedule.index')">Учебное расписание</x-dropdown-link>
                            <x-dropdown-link :href="route('examSchedules.index')">Экзамены и диф. зачёты</x-dropdown-link>
                            <x-dropdown-link :href="route('bells.templates.index')">Расписание звонков</x-dropdown-link>

                            @if(in_array($role, ['sergeant', 'curator', 'commander', 'admin'], true))
                                <div class="px-4 py-1.5 mt-1 border-t border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Журнал</div>
                                <x-dropdown-link :href="route('journal.index')">Старшинский журнал</x-dropdown-link>
                                <x-dropdown-link :href="route('journal.documents.index')">Справки и рапорты</x-dropdown-link>
                            @elseif($role === 'user')
                                <div class="px-4 py-1.5 mt-1 border-t border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Мои данные</div>
                                <x-dropdown-link :href="route('journal.cabinet')">Мой журнал</x-dropdown-link>
                                <x-dropdown-link :href="route('journal.documents.index')">Справки и рапорты</x-dropdown-link>
                            @endif

                            @if(in_array($role, ['curator', 'admin', 'study_office', 'teacher'], true))
                                <div class="px-4 py-1.5 mt-1 border-t border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Оценки и посещаемость</div>
                                <x-dropdown-link :href="route('journal-grades.grades.index')">Оценки</x-dropdown-link>
                                <x-dropdown-link :href="route('journal-grades.journal.index')">Посещаемость</x-dropdown-link>
                            @endif

                            <div class="px-4 py-1.5 mt-1 border-t border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Документы и сервисы</div>
                            @if($role === 'user')
<<<<<<< HEAD
                                <x-dropdown-link :href="route('student.requests.index')">Мои заявки на справки</x-dropdown-link>
                                <x-dropdown-link :href="route('achievements.index')">Мои достижения</x-dropdown-link>
                                <x-dropdown-link :href="route('student.reports.index')">Рапорты</x-dropdown-link>
                            @elseif($role === 'study_office')
                                <x-dropdown-link :href="route('study-office.requests.index')">Заявки на справки</x-dropdown-link>
=======
                                <x-dropdown-link :href="route('achievements.index')">Мои достижения</x-dropdown-link>
                                <x-dropdown-link :href="route('student.reports.index')">Рапорты</x-dropdown-link>
                            @elseif($role === 'study_office')
>>>>>>> origin/develop
                                <x-dropdown-link :href="route('study-office.reports.index')">Рапорты</x-dropdown-link>
                            @elseif($role === 'curator')
                                <x-dropdown-link :href="route('curator.reports.index')">Согласование рапортов</x-dropdown-link>
                                <x-dropdown-link :href="route('curator.students.index')">Управление курсантами</x-dropdown-link>
                            @elseif($role === 'commander')
                                <x-dropdown-link :href="route('commander.reports.index')">Рапорты роты</x-dropdown-link>
                            @elseif($role === 'sergeant')
                                <x-dropdown-link :href="route('sergeant.avatars.index')">Модерация аватарок</x-dropdown-link>
                            @endif
                            <x-dropdown-link :href="route('appeals.index')">Опросы и предложения</x-dropdown-link>
                            <x-dropdown-link :href="route('debts.index')">Задолженности</x-dropdown-link>
                        </x-slot>
                    </x-dropdown>

<<<<<<< HEAD
                    {{-- Одна быстрая ролевая ссылка рядом --}}
                    @if($role === 'user')
                        <x-nav-link :href="route('study-schedule.index')" :active="request()->routeIs('study-schedule.*')" class="!rounded-md !px-3 !py-1.5 !text-sm">
                            {{ __('Расписание') }}
                        </x-nav-link>
                    @elseif($role === 'curator' || $role === 'study_office')
                        <x-nav-link :href="route('journal.index')" :active="request()->routeIs('journal.*')" class="!rounded-md !px-3 !py-1.5 !text-sm">
                            {{ __('Журнал') }}
                        </x-nav-link>
                    @endif
=======
                            {{-- Одна быстрая ролевая ссылка рядом --}}
                            @if($role === 'curator' || $role === 'study_office')
                                <x-nav-link :href="route('journal.index')" :active="request()->routeIs('journal.*')" class="!rounded-md !px-3 !py-1.5 !text-sm">
                                {{ __('Журнал') }}
                                </x-nav-link>
                            @endif
>>>>>>> origin/develop
                </div>
            </div>

            {{-- 2. ДАТА + GITHUB + ПРОФИЛЬ --}}
            <div class="hidden md:flex items-center gap-2 shrink-0">
                {{-- Дата --}}
                <div class="hidden xl:flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-50 border border-slate-200 text-xs text-slate-600 mr-1">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span>{{ $todayLabel }}</span>
                </div>

                {{-- GitHub --}}
                <a href="https://github.com/limoore21/LK-students"
                   target="_blank"
                   rel="noopener noreferrer"
                   title="Репозиторий проекта на GitHub"
                   class="p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition">
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill-rule="evenodd" clip-rule="evenodd"
                              d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" />
                    </svg>
                </a>

                {{-- Дропдаун пользователя --}}
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2.5 px-2.5 py-1.5 border border-slate-200 rounded-lg text-sm bg-white hover:bg-slate-50 transition">
                            @if($user->avatar_status === 'approved' && $user->avatar_path)
                                <img src="{{ asset('storage/' . $user->avatar_path) }}"
                                     alt="Аватар"
                                     class="h-8 w-8 rounded-full object-cover border border-slate-200">
                            @else
                                <span class="h-8 w-8 rounded-full bg-slate-200 flex items-center justify-center text-xs font-bold text-slate-600">
                                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                </span>
                            @endif
                            <div class="text-left leading-tight">
                                <div class="text-sm font-medium text-slate-900 max-w-[140px] truncate">{{ $user->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $roleLabel }}</div>
                            </div>
                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Мой профиль') }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ __('Выйти') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            {{-- Гамбургер (мобилка) --}}
            <div class="-me-2 flex items-center md:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-slate-400 hover:text-slate-500 hover:bg-slate-100 focus:outline-none transition">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Мобильное меню --}}
    <div :class="{'block': open, 'hidden': ! open}" class="hidden md:hidden border-t border-slate-200 bg-white">
        <div class="pt-2 pb-3 space-y-1 px-2">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Главная') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('study-schedule.index')" :active="request()->routeIs('study-schedule.*')">
                {{ __('Учебное расписание') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('examSchedules.index')" :active="request()->routeIs('examSchedules.*')">
                {{ __('Экзамены и диф. зачёты') }}
            </x-responsive-nav-link>
            @if($role === 'user')
<<<<<<< HEAD
                <x-responsive-nav-link :href="route('student.requests.index')" :active="request()->routeIs('student.requests.*')">
                    {{ __('Мои заявки на справки') }}
                </x-responsive-nav-link>
=======
>>>>>>> origin/develop
                <x-responsive-nav-link :href="route('achievements.index')" :active="request()->routeIs('achievements.*')">
                    {{ __('Мои достижения') }}
                </x-responsive-nav-link>
            @endif
<<<<<<< HEAD
            <a href="https://github.com/limoore21/LK-students"
=======
            <a href="https://github.com"
>>>>>>> origin/develop
               target="_blank"
               rel="noopener noreferrer"
               class="flex items-center gap-2 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" />
                </svg>
                GitHub репозиторий
            </a>
        </div>

        <div class="pt-4 pb-2 border-t border-slate-200">
            <div class="px-4 flex items-center gap-3">
                @if($user->avatar_status === 'approved' && $user->avatar_path)
                    <img src="{{ asset('storage/' . $user->avatar_path) }}" alt="Аватар" class="h-10 w-10 rounded-full object-cover border">
                @else
                    <span class="h-10 w-10 rounded-full bg-slate-200 flex items-center justify-center text-sm font-bold text-slate-600">
                        {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                    </span>
                @endif
                <div class="leading-tight">
                    <div class="font-medium text-base text-slate-800">{{ $user->name }}</div>
                    <div class="text-xs text-slate-500">{{ $roleLabel }} · {{ $user->email }}</div>
                </div>
            </div>

            <div class="mt-3 space-y-1 px-2">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Мой профиль') }}
                </x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Выйти') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
<<<<<<< HEAD
</nav>
=======
</nav>

>>>>>>> origin/develop
