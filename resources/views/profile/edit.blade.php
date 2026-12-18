<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Мой профиль') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(Auth::user()->role === 'user')
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        <h3 class="text-lg font-medium text-gray-900">Данные курсанта</h3>
                        <p class="mt-1 text-sm text-gray-600">Эти данные заполняются классным руководителем. Изменить их самостоятельно нельзя.</p>

                        <div class="mt-4 space-y-2">
                            <p><strong>Логин (Email):</strong> {{ Auth::user()->email }}</p>

                            @if(Auth::user()->profile)
                                <p><strong>ФИО:</strong> {{ Auth::user()->profile->last_name }} {{ Auth::user()->profile->first_name }} {{ Auth::user()->profile->middle_name }}</p>
                                <p><strong>Дата рождения:</strong> {{ Auth::user()->profile->date_of_birth ?? 'Не указана' }}</p>
                                <p><strong>Курс:</strong> {{ Auth::user()->profile->course ?? 'Не указан' }}</p>
                                <p><strong>Группа:</strong> {{ Auth::user()->profile->group->name ?? Auth::user()->profile->group_name ?? 'Не назначена' }}</p>
                            @else
                                <p class="text-rose-700 mt-2">Профиль еще не заполнен куратором.</p>
                            @endif
                            @if(Auth::user()->role === 'user')
    <section class="p-4 sm:p-6 bg-white shadow sm:rounded-lg"
             aria-labelledby="profile-achievements-heading">
        <h3 id="profile-achievements-heading"
            class="text-lg font-medium text-gray-900">
            Мои одобренные достижения
        </h3>

        <div class="mt-3 space-y-3">
            @forelse($achievements as $achievement)
                <article class="rounded-md border border-gray-200 bg-gray-50 p-3">
                    <h4 class="font-semibold text-gray-900">
                        {{ $achievement->title }}
                    </h4>

                    <p class="mt-1 text-xs text-gray-600">
                        {{ $achievement->category?->name ?? 'Категория не указана' }}
                        · {{ $achievement->level?->name ?? 'Уровень не указан' }}
                        · {{ $achievement->achieved_at?->format('d.m.Y') ?? 'Дата не указана' }}
                    </p>

                    @if($achievement->document_path)
                        <div class="mt-3 overflow-hidden rounded border border-gray-200 bg-white">
                            @if($achievement->isPdf())
                                <iframe
                                    src="{{ route('achievements.document', $achievement) }}"
                                    title="Документ к достижению {{ $achievement->title }}"
                                    class="h-48 w-full">
                                </iframe>
                            @elseif($achievement->isImage())
                                <img
                                    src="{{ route('achievements.document', $achievement) }}"
                                    alt="Документ к достижению {{ $achievement->title }}"
                                    class="mx-auto max-h-40 max-w-full object-contain p-2">
                            @endif
                        </div>

                        <a href="{{ route('achievements.document', $achievement) }}"
                           target="_blank"
                           rel="noopener"
                           class="mt-2 inline-block text-xs text-indigo-600 hover:underline">
                            Открыть документ отдельно
                        </a>
                    @endif
                </article>
            @empty
                <p class="text-sm text-gray-500">
                    Пока нет достижений, доступных для показа в профиле.
                </p>
            @endforelse
        </div>
    </section>
@endif
                        </div>
                    </div>
                </div>
            @else
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>
            @endif

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-avatar-form') {{-- Сюда подключите вашу форму аватарки --}}
                </div>
            </div>


        </div>
    </div>
</x-app-layout>
