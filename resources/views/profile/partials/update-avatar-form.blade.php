@php
    $user = Auth::user();
    $avatarUrl = $user->avatar_path
        ? Storage::disk('public')->url($user->avatar_path)
        : null;
@endphp

<section>
    <header>

        <h2 class="text-lg font-medium text-slate-900">Аватарка</h2>
        <p class="mt-1 text-sm text-slate-600">
            JPG/PNG до 2 МБ. Курсантам аватарка становится видна после модерации старшиной.
        </p>
    </header>

    <div class="mt-4 flex items-start gap-4">
        @if($avatarUrl)
            <img src="{{ $avatarUrl }}" alt="Аватар" class="h-20 w-20 rounded-full object-cover border border-slate-300">
        @else
            <div class="h-20 w-20 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-500 text-xs">
                Нет фото
            </div>
        @endif

        <div class="space-y-2">
            <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" class="space-y-2">
                @csrf
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/jpg" class="block text-sm text-slate-600
                    file:mr-3 file:py-1.5 file:px-3
                    file:rounded-md file:border file:border-blue-200
                    file:text-sm file:font-medium
                    file:bg-blue-50 file:text-blue-900
                    hover:file:bg-blue-100">
                @error('avatar')
                    <p class="text-sm text-rose-800">{{ $message }}</p>
                @enderror
                <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black transition">
                    Загрузить
                </button>
            </form>

            @if($user->avatar_path)
                <form method="POST" action="{{ route('profile.avatar.destroy') }}"
                      onsubmit="return confirm('Удалить аватарку?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-rose-700 text-white text-sm rounded-md hover:bg-rose-800 transition">
                        Удалить аватарку
                    </button>
                </form>
            @endif

            @if($user->avatar_status === 'pending')
                <p class="text-xs text-amber-800">Аватарка на модерации.</p>
            @elseif($user->avatar_status === 'rejected')
                <p class="text-xs text-rose-800">Аватарка отклонена. Загрузите другую.</p>
            @endif

        </div>
    </div>
</section>
