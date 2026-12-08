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
                                <p class="text-red-500 mt-2">Профиль еще не заполнен куратором.</p>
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
