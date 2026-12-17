<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Аватарка') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Загрузите свою фотографию. Она появится в профиле после проверки старшиной.') }}
        </p>
    </header>

    @if(auth()->user()->avatar_path)
        <div class="mt-4">
            <img src="{{ asset('storage/' . auth()->user()->avatar_path) }}" alt="Аватар" class="w-24 h-24 rounded-full object-cover">
            <p class="text-sm text-gray-500 mt-2">
                Статус:
                @if(auth()->user()->avatar_status === 'pending') <span class="text-yellow-600">На модерации</span>
                @elseif(auth()->user()->avatar_status === 'approved') <span class="text-emerald-700">Одобрена</span>
                @elseif(auth()->user()->avatar_status === 'rejected') <span class="text-rose-700">Отклонена</span>
                @endif
            </p>
        </div>
    @endif

    <form action="{{ route('profile.avatar') }}" method="POST" enctype="multipart/form-data" class="mt-4">
        @csrf
        <div>
            <input type="file" name="avatar" class="block w-full text-sm text-gray-500
                file:mr-4 file:py-2 file:px-4
                file:rounded-md file:border-0
                file:text-sm file:font-semibold
                file:bg-indigo-50 file:text-indigo-700
                hover:file:bg-indigo-100" required>
            @error('avatar') <p class="text-rose-700 text-sm mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="mt-4">
            <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                {{ __('Загрузить') }}
            </button>
        </div>
    </form>
</section>
