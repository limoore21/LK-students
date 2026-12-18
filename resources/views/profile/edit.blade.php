<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            {{ __('Мой профиль') }}
        </h2>
    </x-slot>

    @php
        $profile    = $user->profile;
        $group      = $profile?->group;
        $company    = $group?->company;
        $department = $company?->department;
        $curator    = $group?->curator;
        $commander  = $company?->commander;

        $teacher     = $user->teacher;
        $teacherRoom = $teacher?->defaultRoom;

        $fio = $profile
            ? trim(($profile->last_name ?? '') . ' ' . ($profile->first_name ?? '') . ' ' . ($profile->middle_name ?? ''))
            : '';
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">


            {{-- Личные данные --}}
            <div class="p-4 sm:p-8 bg-white border border-slate-200 shadow-sm sm:rounded-lg">
                <div class="max-w-3xl">
                    <h3 class="text-lg font-medium text-slate-900 mb-4">Личные данные</h3>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-3 text-sm">

                        @if($profile)
                            <div class="sm:col-span-2">
                                <dt class="text-slate-500">ФИО</dt>
                                <dd class="text-slate-900 font-medium">
                                    {{ $fio !== '' ? $fio : 'Не указано' }}
                                </dd>
                            </div>
                        @else
                            <div class="sm:col-span-2">
                                <dt class="text-slate-500">Имя в системе</dt>
                                <dd class="text-slate-900 font-medium">{{ $user->name }}</dd>
                            </div>
                        @endif

                        <div>
                            <dt class="text-slate-500">Логин (Email)</dt>
                            <dd class="text-slate-900">{{ $user->email }}</dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">Роль</dt>
                            <dd class="text-slate-900">{{ $roleLabel }}</dd>
                        </div>

                        @if($profile)
                            <div>
                                <dt class="text-slate-500">Дата рождения</dt>
                                <dd class="text-slate-900">
                                    {{ $profile->date_of_birth
                                        ? $profile->date_of_birth->format('d.m.Y')
                                        : 'Не указана' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">Курс</dt>
                                <dd class="text-slate-900">
                                    {{ $profile->course ?? $group?->course ?? 'Не указан' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">Учебная группа</dt>
                                <dd class="text-slate-900">
                                    {{ $group?->name ?? $profile->group_name ?? 'Не назначена' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">Подгруппа</dt>
                                <dd class="text-slate-900">
                                    @if((int) $profile->subgroup === 0)
                                        Вся группа
                                    @elseif($profile->subgroup !== null)
                                        Подгруппа {{ $profile->subgroup }}
                                    @else
                                        Не указана
                                    @endif
                                </dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">Рота</dt>
                                <dd class="text-slate-900">
                                    @if($company)
                                        Рота #{{ $company->id }}
                                        @if($commander)
                                            <span class="text-slate-500">(командир: {{ $commander->name }})</span>
                                        @endif
                                    @else
                                        Не назначена
                                    @endif
                                </dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">Отделение</dt>
                                <dd class="text-slate-900">
                                    {{ $department?->name ?? 'Не назначено' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">Классный руководитель</dt>
                                <dd class="text-slate-900">
                                    {{ $curator?->name ?? 'Не назначен' }}
                                </dd>
                            </div>
                        @endif

                        @if($user->role === 'teacher' && $teacher)
                            <div>
                                <dt class="text-slate-500">ФИО преподавателя</dt>
                                <dd class="text-slate-900">{{ $teacher->full_name }}</dd>
                            </div>

                            <div>
                                <dt class="text-slate-500">Кабинет по умолчанию</dt>
                                <dd class="text-slate-900">
                                    {{ $teacherRoom?->number ?? 'Не закреплён' }}
                                </dd>
                            </div>
                        @endif

                    </dl>
                </div>
            </div>

            {{-- Аватарка --}}
            <div class="p-4 sm:p-8 bg-white border border-slate-200 shadow-sm sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-avatar-form')
                </div>
            </div>

            {{-- Достижения курсанта --}}
            @if($user->role === 'user')
                <section class="p-4 sm:p-6 bg-white border border-slate-200 shadow-sm sm:rounded-lg" aria-labelledby="profile-achievements-heading">
                    <h3 id="profile-achievements-heading" class="text-lg font-medium text-slate-900">
                        Мои одобренные достижения
                    </h3>

                    <div class="mt-3 space-y-3">
                        @forelse($achievements as $achievement)
                            <article class="rounded-md border border-slate-200 bg-slate-50 p-3">
                                <h4 class="font-semibold text-slate-900">{{ $achievement->title }}</h4>
                                <p class="mt-1 text-xs text-slate-600">
                                    {{ $achievement->category?->name ?? 'Категория не указана' }}
                                    · {{ $achievement->level?->name ?? 'Уровень не указан' }}
                                    · {{ $achievement->achieved_at?->format('d.m.Y') ?? 'Дата не указана' }}
                                </p>

                                @if($achievement->document_path)
                                    <div class="mt-3 overflow-hidden rounded border border-slate-200 bg-white">
                                        @if($achievement->isPdf())
                                            <iframe src="{{ route('achievements.document', $achievement) }}"
                                                    title="Документ к достижению {{ $achievement->title }}"
                                                    class="h-48 w-full"></iframe>
                                        @elseif($achievement->isImage())
                                            <img src="{{ route('achievements.document', $achievement) }}"
                                                 alt="Документ к достижению {{ $achievement->title }}"
                                                 class="mx-auto max-h-40 max-w-full object-contain p-2">
                                        @endif
                                    </div>
                                    <a href="{{ route('achievements.document', $achievement) }}"
                                       target="_blank" rel="noopener"
                                       class="mt-2 inline-block text-xs text-blue-900 hover:underline font-medium">
                                        Открыть документ отдельно
                                    </a>
                                @endif
                            </article>
                        @empty
                            <p class="text-sm text-slate-500">
                                Пока нет достижений, доступных для показа в профиле.
                            </p>
                        @endforelse
                    </div>
                </section>
            @endif


        </div>
    </div>
</x-app-layout>