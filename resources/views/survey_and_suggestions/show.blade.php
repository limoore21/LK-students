<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Просмотр обращения</h2>
            <a href="{{ route('appeals.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-300 transition">← Назад к списку</a>
        </div>
    </x-slot>

    @php
        $appeal = $appeal ?? null;
        $isPoll = ($appeal?->type ?? 'suggestion') === 'poll';
        $userId = auth()->id();
        $canModerate = in_array(Auth::user()->role ?? '', ['sergeant', 'curator', 'admin']);

        $statusLabels = [
            'open' => 'Новое / Активно',
            'in_progress' => 'На рассмотрении',
            'apply' => 'Принято / Завершено',
            'reject' => 'Отклонено',
        ];

        $isExpired = $appeal && method_exists($appeal, 'isExpired') ? $appeal->isExpired() : false;
        $userVotedId = $appeal && method_exists($appeal, 'userVoteId') ? $appeal->userVoteId($userId) : null;
        $showResults = $isPoll && ($isExpired || !empty($userVotedId));
    @endphp

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded-lg shadow-sm">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-lg shadow-sm">{{ session('error') }}</div>
            @endif

            @if (!$appeal)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-center">
                    <p class="text-gray-500">Обращение не найдено.</p>
                </div>
            @else
                {{-- 1. КАРТОЧКА ОБРАЩЕНИЯ --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-4">
                    <div class="flex flex-wrap justify-between items-center gap-2 text-xs font-semibold">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded {{ $isPoll ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                {{ $isPoll ? 'Опрос' : 'Предложение' }}
                            </span>
                            <span class="px-2.5 py-1 bg-gray-200 text-gray-700 rounded">{{ optional($appeal->category)->name ?? 'Категория' }}</span>
                            @if (!$isPoll)
                                @php $statusLabel = $statusLabels[$appeal->status ?? 'open'] ?? ($appeal->status ?? 'Новое'); @endphp
                                <span class="px-2.5 py-1 rounded {{ $appeal->status === 'apply' ? 'bg-green-100 text-green-800' : ($appeal->status === 'reject' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                    {{ $statusLabel }}
                                </span>
                            @endif
                        </div>
                        <span class="text-gray-500 font-normal">
                            Отправлено: {{ optional($appeal->created_at)->format('d.m.Y H:i') }}
                        </span>
                    </div>

                    <h1 class="text-2xl font-bold text-gray-900">{{ $appeal->title }}</h1>
                    <p class="text-gray-700 leading-relaxed whitespace-pre-line">{{ $appeal->content }}</p>

                    <div class="flex flex-wrap justify-between items-center text-sm text-gray-500 pt-4 border-t border-gray-200">
                        <span>Автор: <strong class="text-gray-800">{{ ($appeal->is_anonymously ?? false) ? 'Аноним' : (optional($appeal->user)->name ?? 'Курсант') }}</strong></span>
                        @if ($isPoll && !empty($appeal->expired_at))
                            <span class="text-purple-700 font-medium">
                                {{ $appeal->isExpired() ? 'Опрос завершён' : 'Голосование до: ' . optional($appeal->expired_at)->format('d.m.Y H:i') }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- 2. БЛОК ОПРОСА И ГОЛОСОВАНИЯ --}}
                @if ($isPoll)
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-bold text-gray-800">{{ $showResults ? 'Результаты голосования' : 'Выберите вариант ответа' }}</h3>
                            @if ($appeal->isExpired())
                                <span class="px-2.5 py-1 bg-gray-200 text-gray-700 text-xs font-semibold rounded">Опрос завершён</span>
                            @endif
                        </div>

                        @if (!$showResults)
                            <form method="POST" action="{{ route('appeals.surveys.vote', ['id' => $appeal->id]) }}" class="space-y-3">
                                @csrf
                                @foreach (($variations ?? []) as $var)
                                    <label class="flex items-center gap-3 p-3.5 border border-gray-200 rounded-lg cursor-pointer hover:bg-purple-50 hover:border-purple-300 transition">
                                        <input type="radio" name="answer_variant_id" value="{{ $var['id'] }}" class="vote-radio text-purple-600 focus:ring-purple-500">
                                        <span class="text-gray-800 font-medium text-sm">{{ $var['content'] }}</span>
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
                                @foreach (($variations ?? []) as $var)
                                    @php $isMyChoice = (!empty($userVotedId) && $var['id'] == $userVotedId); @endphp
                                    <div class="p-3.5 rounded-lg border {{ $isMyChoice ? 'border-purple-500 bg-purple-50' : 'border-gray-200 bg-gray-50' }}">
                                        <div class="flex justify-between text-sm font-medium mb-1.5">
                                            <span class="text-gray-900">{{ $var['content'] }} @if($isMyChoice) <span class="text-purple-700 font-bold">(Ваш выбор)</span> @endif</span>
                                            <span class="text-gray-700">{{ $var['votes_count'] ?? 0 }} гол. ({{ $var['percent'] ?? 0 }}%)</span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-2.5">
                                            <div class="bg-purple-600 h-2.5 rounded-full" style="width: {{ $var['percent'] ?? 0 }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                                <div class="mt-2 text-xs text-gray-500">Всего голосов: {{ $totalVotes ?? 0 }}</div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- 3. КОММЕНТАРИИ И ОТВЕТ РУКОВОДИТЕЛЯ (только для предложений) --}}
                @if (!$isPoll)
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-5">
                        <h3 class="text-lg font-bold text-gray-800">Комментарии и ответ по обращению</h3>

                        <div class="space-y-3">
                            @forelse (($appeal->comments ?? []) as $comment)
                                <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                                    <div class="flex justify-between items-center text-xs text-gray-500 mb-1">
                                        <span class="font-semibold text-gray-800">{{ optional($comment->user)->name ?? 'Руководитель' }}</span>
                                        <span>{{ optional($comment->created_at)->format('d.m.Y H:i') }}</span>
                                    </div>
                                    <p class="text-sm text-gray-700 whitespace-pre-line">{{ $comment->content }}</p>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">Комментариев пока нет.</p>
                            @endforelse
                        </div>

                        @if ($canModerate)
                            <form method="POST" action="{{ route('appeals.suggestions.create-comment', ['suggestion_id' => $appeal->id]) }}" class="pt-4 border-t border-gray-200 space-y-3">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ auth()->id() }}">
                                <input type="hidden" name="suggestion_id" value="{{ $appeal->id }}">

                                <div>
                                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Изменить статус обращения</label>
                                    <select id="status" name="status" class="w-full border-gray-300 rounded-lg shadow-sm text-sm">
                                        <option value="open" {{ $appeal->status === 'open' ? 'selected' : '' }}>Новое / Активно</option>
                                        <option value="in_progress" {{ $appeal->status === 'in_progress' ? 'selected' : '' }}>На рассмотрении</option>
                                        <option value="apply" {{ $appeal->status === 'apply' ? 'selected' : '' }}>Принято / Завершено</option>
                                        <option value="reject" {{ $appeal->status === 'reject' ? 'selected' : '' }}>Отклонено</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="comment_content" class="block text-sm font-medium text-gray-700 mb-1">Оставить ответ или пояснение</label>
                                    <textarea id="comment_content" name="content" rows="3" required placeholder="Введите комментарий..." class="w-full border-gray-300 rounded-lg shadow-sm text-sm"></textarea>
                                    <x-input-error :messages="$errors->get('content')" class="mt-1" />
                                </div>

                                <button type="submit" class="px-5 py-2 bg-gray-800 text-white text-sm font-semibold rounded-lg hover:bg-gray-700 transition">Отправить комментарий</button>
                            </form>
                        @endif
                    </div>
                @endif

            @endif

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const radios = document.querySelectorAll('.vote-radio'), btn = document.getElementById('vote-submit-btn');
            if (radios.length && btn) radios.forEach(r => r.onchange = () => btn.disabled = false);
        });
    </script>
</x-app-layout>
