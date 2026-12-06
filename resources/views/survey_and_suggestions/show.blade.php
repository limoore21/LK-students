<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Просмотр обращения</h2>
            <a href="{{ route('appeals.index')  }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-300 transition">← Назад к списку</a>
        </div>
    </x-slot>

    @php
        $item = $appeal ?? (object)[
            'id' => 1, 'type' => 'poll', 'title' => 'В какое время удобнее проводить дополнительные консультации?',
            'content' => 'Просим курсантов группы проголосовать за оптимальное время проведения консультаций перед сессией.',
            'status' => 'in_progress', 'is_anonymously' => false, 'created_at' => '03.12.2026 11:15',
            'expired_at' => '07.12.2026 18:00', 'is_expired' => false, 'user_voted_id' => null,
            'category' => (object)['name' => 'Учебный процесс'], 'user' => (object)['name' => 'Старшина Петров Д.В.'],
            'variations' => collect([
                (object)['id' => 1, 'content' => 'После 4-й пары (в 15:30)', 'votes_count' => 12, 'percent' => 60],
                (object)['id' => 2, 'content' => 'Во время самоподготовки (в 17:00)', 'votes_count' => 5, 'percent' => 25],
                (object)['id' => 3, 'content' => 'В субботу утром (в 10:00)', 'votes_count' => 3, 'percent' => 15],
            ]),
            'comments' => collect([
                (object)['user' => (object)['name' => 'Куратор Сидоров И.П.'], 'content' => 'Учтём большинство голосов при составлении графика на следующую неделю.', 'created_at' => '04.12.2026 09:40'],
            ]),
        ];
        $isPoll = ($item->type ?? 'suggestion') === 'poll';
        $showResults = ($item->is_expired ?? false) || !empty($item->user_voted_id);
    @endphp

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded-lg shadow-sm">{{ session('success') }}</div>
            @endif

            {{-- 1. КАРТОЧКА ОБРАЩЕНИЯ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-4">
                <div class="flex flex-wrap justify-between items-center gap-2 text-xs font-semibold">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded {{ $isPoll ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                            {{ $isPoll ? 'Опрос' : 'Предложение' }}
                        </span>
                        <span class="px-2.5 py-1 bg-gray-200 text-gray-700 rounded">{{ $item->category->name ?? 'Категория' }}</span>
                        <span class="px-2.5 py-1 bg-yellow-100 text-yellow-800 rounded">{{ $item->status ?? 'Новое' }}</span>
                    </div>
                    <span class="text-gray-500 font-normal">Отправлено: {{ is_string($item->created_at) ? $item->created_at : optional($item->created_at)->format('d.m.Y H:i') }}</span>
                </div>

                <h1 class="text-2xl font-bold text-gray-900">{{ $item->title }}</h1>
                <p class="text-gray-700 leading-relaxed whitespace-pre-line">{{ $item->content }}</p>

                <div class="flex flex-wrap justify-between items-center text-sm text-gray-500 pt-4 border-t border-gray-200">
                    <span>Автор: <strong class="text-gray-800">{{ ($item->is_anonymously ?? false) ? 'Аноним' : ($item->user->name ?? 'Курсант') }}</strong></span>
                    @if($isPoll && !empty($item->expired_at))
                        <span class="text-purple-700 font-medium">
                            {{ ($item->is_expired ?? false) ? 'Опрос завершён' : 'Голосование до: ' . (is_string($item->expired_at) ? $item->expired_at : optional($item->expired_at)->format('d.m.Y H:i')) }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- 2. БЛОК ОПРОСА И ГОЛОСОВАНИЯ --}}
            @if($isPoll)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-gray-800">{{ $showResults ? 'Результаты голосования' : 'Выберите вариант ответа' }}</h3>
                        @if($item->is_expired ?? false)
                            <span class="px-2.5 py-1 bg-gray-200 text-gray-700 text-xs font-semibold rounded">Опрос завершён</span>
                        @endif
                    </div>

                    @if(!$showResults)
                        <form method="POST" action="#" id="vote-form" class="space-y-3">
                            @csrf
                            @foreach(($item->variations ?? []) as $var)
                                <label class="flex items-center gap-3 p-3.5 border border-gray-200 rounded-lg cursor-pointer hover:bg-purple-50 hover:border-purple-300 transition">
                                    <input type="radio" name="answer_poll_variant" value="{{ $var->id }}" class="vote-radio text-purple-600 focus:ring-purple-500">
                                    <span class="text-gray-800 font-medium text-sm">{{ $var->content }}</span>
                                </label>
                            @endforeach
                            <div class="pt-3">
                                <button type="submit" id="vote-submit-btn" disabled class="px-6 py-2.5 bg-purple-600 text-white text-sm font-semibold rounded-lg disabled:opacity-50 disabled:cursor-not-allowed hover:bg-purple-700 transition">
                                    Проголосовать
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="space-y-4">
                            @foreach(($item->variations ?? []) as $var)
                                @php $isMyChoice = ($item->user_voted_id ?? null) == $var->id; @endphp
                                <div class="p-3.5 rounded-lg border {{ $isMyChoice ? 'border-purple-500 bg-purple-50' : 'border-gray-200 bg-gray-50' }}">
                                    <div class="flex justify-between text-sm font-medium mb-1.5">
                                        <span class="text-gray-900">{{ $var->content }} @if($isMyChoice) <span class="text-purple-700 font-bold">(Ваш выбор)</span> @endif</span>
                                        <span class="text-gray-700">{{ $var->votes_count ?? 0 }} гол. ({{ $var->percent ?? 0 }}%)</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2.5">
                                        <div class="bg-purple-600 h-2.5 rounded-full" style="width: {{ $var->percent ?? 0 }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            {{-- 3. КОММЕНТАРИИ И ОТВЕТ РУКОВОДИТЕЛЯ --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-5">
                <h3 class="text-lg font-bold text-gray-800">Комментарии и ответ по обращению</h3>

                <div class="space-y-3">
                    @forelse(($item->comments ?? []) as $comment)
                        <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                            <div class="flex justify-between items-center text-xs text-gray-500 mb-1">
                                <span class="font-semibold text-gray-800">{{ $comment->user->name ?? 'Руководитель' }}</span>
                                <span>{{ is_string($comment->created_at) ? $comment->created_at : optional($comment->created_at)->format('d.m.Y H:i') }}</span>
                            </div>
                            <p class="text-sm text-gray-700">{{ $comment->content }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Комментариев пока нет.</p>
                    @endforelse
                </div>

                @if(in_array(Auth::user()->role ?? '', ['sergeant', 'curator', 'study_office', 'commander', 'admin']))
                    <form method="POST" action="#" class="pt-4 border-t border-gray-200 space-y-3">
                        @csrf
                        <label for="comment_content" class="block text-sm font-medium text-gray-700">Оставить ответ или пояснение</label>
                        <textarea id="comment_content" name="content" rows="3" required placeholder="Введите комментарий..." class="w-full border-gray-300 rounded-lg shadow-sm text-sm"></textarea>
                        <x-input-error :messages="$errors->get('content')" class="mt-1" />
                        <button type="submit" class="px-5 py-2 bg-gray-800 text-white text-sm font-semibold rounded-lg hover:bg-gray-700 transition">Отправить комментарий</button>
                    </form>
                @endif
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const radios = document.querySelectorAll('.vote-radio'), btn = document.getElementById('vote-submit-btn');
            if (radios.length && btn) radios.forEach(r => r.onchange = () => btn.disabled = false);
        });
    </script>
</x-app-layout>