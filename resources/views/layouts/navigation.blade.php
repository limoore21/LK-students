<nav x-data="{ open: false }" class="bg-white border-b border-slate-200">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-slate-900" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    @if(Auth::user()->role === 'user')
                        <x-nav-link :href="route('achievements.index')" :active="request()->routeIs('achievements.*')">
                            {{ __('Мои достижения') }}
                        </x-nav-link>
                        <x-nav-link :href="route('student.requests.index')" :active="request()->routeIs('student.requests.*')">
                            {{ __('Мои справки') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->role === 'study_office')
                        <x-nav-link :href="route('study-office.requests.index')" :active="request()->routeIs('study-office.requests.*')">
                            {{ __('Заявки на справки') }}
                        </x-nav-link>
                    @endif

                    <x-nav-link :href="route('study-schedule.index')" :active="request()->routeIs('study-schedule.*')">
                        {{ __('Расписание') }}
                    </x-nav-link>

                    {{-- Оценки и Посещаемость (только куратор и админ) --}}
                    @if(in_array(Auth::user()->role, ['curator', 'admin']))
                        <x-nav-link :href="route('journal-grades.grades.index')" :active="request()->is('journal-grades/grades*')">
                            Оценки
                        </x-nav-link>
                        <x-nav-link :href="route('journal-grades.journal.index')" :active="request()->is('journal-grades/journal*')">
                            Посещаемость
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-slate-700 bg-white hover:text-slate-900 focus:outline-none transition ease-in-out duration-150">
                            @if(Auth::user()->avatar_status === 'approved' && Auth::user()->avatar_path)
                                <img src="{{ Storage::url(Auth::user()->avatar_path) }}"
                                     alt="Avatar"
                                     class="h-8 w-8 rounded-full object-cover mr-2 border border-slate-300">
                            @else
                                <div class="h-8 w-8 rounded-full bg-blue-50 border border-blue-200 flex items-center justify-center mr-2 text-xs font-bold text-blue-900">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                </div>
                            @endif
                            <div>{{ Auth::user()->name }}</div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-slate-500 hover:text-slate-900 hover:bg-slate-100 focus:outline-none focus:bg-slate-100 focus:text-slate-900 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            @if(Auth::user()->role === 'user')
                <x-responsive-nav-link :href="route('achievements.index')" :active="request()->routeIs('achievements.*')">
                    {{ __('Мои достижения') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('student.requests.index')" :active="request()->routeIs('student.requests.*')">
                    {{ __('Мои справки') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->role === 'study_office')
                <x-responsive-nav-link :href="route('study-office.requests.index')" :active="request()->routeIs('study-office.requests.*')">
                    {{ __('Заявки на справки') }}
                </x-responsive-nav-link>
            @endif

            <x-responsive-nav-link :href="route('study-schedule.index')" :active="request()->routeIs('study-schedule.*')">
                {{ __('Расписание') }}
            </x-responsive-nav-link>

            {{-- НАШ МОДУЛЬ (мобильная версия) --}}
            @if(in_array(Auth::user()->role, ['curator', 'admin']))
                <x-responsive-nav-link :href="route('journal-grades.grades.index')" :active="request()->is('journal-grades/grades*')">
                    Оценки
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('journal-grades.journal.index')" :active="request()->is('journal-grades/journal*')">
                    Посещаемость
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-slate-200">
            <div class="px-4">
                <div class="font-medium text-base text-slate-900">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-slate-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>