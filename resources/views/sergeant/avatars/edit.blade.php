<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мой профиль</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased py-10 px-4">
    <div class="max-w-md mx-auto bg-white border border-slate-200 rounded-lg shadow-sm p-6 text-center">
        <h2 class="text-xl font-semibold text-slate-900">Мой профиль</h2>

        <div class="mt-3 flex items-center justify-center gap-4 text-sm">
            <a href="{{ route('dashboard') }}" class="text-blue-900 hover:underline font-medium">На главную</a>
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="text-slate-700 hover:text-slate-900 hover:underline">Выйти</button>
            </form>
        </div>

        <hr class="my-4 border-slate-200">

        @if(session('success'))
            <p class="mb-4 px-3 py-2 rounded bg-emerald-50/70 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</p>
        @endif

        <h3 class="text-base font-medium text-slate-900 mb-3">Аватарка</h3>

        @if(auth()->user()->avatar_status === 'approved' && auth()->user()->avatar_path)
            <img src="{{ asset('storage/' . auth()->user()->avatar_path) }}" alt="Аватар" class="w-36 h-36 mx-auto rounded-full object-cover border border-slate-300">
        @elseif(auth()->user()->avatar_status === 'pending')
            <p class="text-sm text-amber-800">Ваша аватарка находится на модерации у старшины.</p>
        @else
            <p class="text-sm text-slate-600">У вас пока нет одобренной аватарки.</p>
        @endif

        <form action="{{ route('profile.avatar') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-3 text-left">
            @csrf
            <input type="file" name="avatar" required class="block w-full text-sm text-slate-600
                file:mr-3 file:py-2 file:px-3
                file:rounded-md file:border file:border-blue-200
                file:text-sm file:font-semibold
                file:bg-blue-50 file:text-blue-900
                hover:file:bg-blue-100">
            <button type="submit" class="w-full px-4 py-2 bg-slate-900 text-white text-sm font-semibold rounded-md hover:bg-black">
                Загрузить
            </button>
        </form>
        @error('avatar') <p class="mt-2 text-sm text-rose-800">{{ $message }}</p> @enderror
    </div>
</body>
</html>