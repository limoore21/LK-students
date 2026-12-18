@php
    $user = Auth::user();
    $avatarUrl = $user->avatar_path
        ? Storage::disk('public')->url($user->avatar_path)
        : null;
@endphp

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">Аватарка</h2>
        <p class="mt-1 text-sm text-gray-600">
            JPG/PNG до 2 МБ. Курсантам аватарка становится видна после модерации старшиной.
        </p>
    </header>

    <div class="mt-4 flex items-start gap-4">
        @if($avatarUrl)
            <img src="{{ $avatarUrl }}" alt="Аватар" class="h-20 w-20 rounded-full object-cover border">
        @else
            <div class="h-20 w-20 rounded-full bg-slate-200 flex items-center justify-center text-slate-500 text-xs">
                Нет фото
            </div>
        @endif

        <div class="space-y-2">
            <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" class="space-y-2">
                @csrf
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/jpg" class="block text-sm text-gray-700">
                @error('avatar')
                    <p class="text-sm text-rose-600">{{ $message }}</p>
                @enderror
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                    Загрузить
                </button>
            </form>

            @if($user->avatar_path)
                <form method="POST" action="{{ route('profile.avatar.destroy') }}"
                      onsubmit="return confirm('Удалить аватарку?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-rose-600 text-white text-sm rounded-md hover:bg-rose-700">
                        Удалить аватарку
                    </button>
                </form>
            @endif

            @if($user->avatar_status === 'pending')
                <p class="text-xs text-amber-600">Аватарка на модерации.</p>
            @elseif($user->avatar_status === 'rejected')
                <p class="text-xs text-rose-600">Аватарка отклонена. Загрузите другую.</p>
            @endif
        </div>
    </div>
</section>
