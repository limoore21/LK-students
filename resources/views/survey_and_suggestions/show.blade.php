<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">Просмотр обращения</h2>
           <div class="flex items-center gap-2">
    @if (!$isPoll && (int) $appeal->user_id === (int) Auth::id())
        {{-- Удалить --}}
        @if ($appeal->status === 'open')
            <a href="{{ route('appelas.suggestions.delete', $appeal->id) }}"
               class="px-4 py-2 bg-rose-700 text-white text-sm font-semibold rounded-lg hover:bg-rose-800 transition"
               onclick="return confirm('Вы уверены?')">
                Удалить
            </a>
        @else
            <span class="px-4 py-2 bg-slate-300 text-slate-500 text-sm font-semibold rounded-lg cursor-not-allowed select-none"
                  title="Удаление недоступно. Чтобы вы могли удалить своё обращениe, оно должно быть в статусе 'открыто'"
                  aria-disabled="true">
                Удалить
            </span>
        @endif

        {{-- Изменить --}}
        @if ($appeal->status === 'open' && now()->lt($appeal->created_at->copy()->addMinutes(30)))
            <a href="{{ route('appeals.suggestions.change', $appeal->id) }}"
               class="px-4 py-2 bg-slate-900 text-white text-sm font-semibold rounded-lg hover:bg-black transition">
                Изменить
            </a>
        @else
            <span class="px-4 py-2 bg-slate-300 text-slate-500 text-sm font-semibold rounded-lg cursor-not-allowed select-none"
                  title="Редактирование недоступно. Чтобы вы могли редактировать своё обращение, оно должно быть в статусе 'открыто' и пройти не более 30 минут после создания"
                  aria-disabled="true"> 
                Изменить
            </span>
        @endif
    @endif


                @if ($canModerate)
                    @if ($isPoll)
                        <a href="{{ route('appelas.surveys.delete', $appeal->id)  }}"
                            class="px-4 py-2 bg-rose-700 text-white text-sm font-semibold rounded-lg hover:bg-rose-800 transition" onclick="return confirm('Вы уверены?')">
                            Удалить
                        </a>
                    @else
                        <a href="{{ route('appelas.suggestions.delete', $appeal->id)  }}"
                            class="px-4 py-2 bg-rose-700 text-white text-sm font-semibold rounded-lg hover:bg-rose-800 transition" onclick="return confirm('Вы уверены?')">
                            Удалить
                        </a>
                    @endif
                @endif
                @if(($isPoll ?? false) && isset($appeal))
                    <a href="{{ \Illuminate\Support\Facades\Route::has('appeals.surveys.pdf') ? route('appeals.surveys.pdf', ['id' => $appeal->id]) : '#' }}"
                    class="px-4 py-2 bg-blue-50 border border-blue-200 text-blue-900 text-sm font-semibold rounded-lg hover:bg-blue-100 transition">
                        Экспорт в PDF
                    </a>
                @endif
                <a href="{{ route('appeals.index') }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-800 text-sm font-semibold rounded-lg hover:bg-slate-50 transition">Назад к списку</a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-lg shadow-sm">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-lg shadow-sm">{{ session('error') }}</div>
            @endif

            @if (!$appeal)
                <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg p-6 text-center">
                    <p class="text-slate-500">Обращение не найдено.</p>
                </div>
            @else
                {{-- 1. КАРТОЧКА ОБРАЩЕНИЯ --}}
                <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg p-6 space-y-4">
                    <div class="flex flex-wrap justify-between items-center gap-2 text-xs font-semibold">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded border {{ $isPoll ? 'bg-blue-50 text-blue-900 border-blue-200' : 'bg-slate-100 text-slate-800 border-slate-200' }}">
                                {{ $isPoll ? 'Опрос' : 'Предложение' }}
                            </span>
                            <span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded border border-slate-200">{{ optional($appeal->category)->name ?? 'Категория' }}</span>
                            @if (!$isPoll)
                                <x-survey_and_suggestions.status-badge
                                    :status="$appeal->status"
                                    :label="$statusLabel ?? ($appeal->status_label ?? null)"
                                    :color="$appeal->status_color ?? null" />
                            @endif
                        </div>
                        <span class="text-slate-500 font-normal">
                            Отправлено: {{ optional($appeal->created_at)->format('d.m.Y H:i') }}
                        </span>
                    </div>

                    <h1 class="text-2xl font-bold text-slate-900">{{ $appeal->title }}</h1>
                    <p class="text-slate-700 leading-relaxed whitespace-pre-line">{{ $appeal->content }}</p>

                    <div class="flex flex-wrap justify-between items-center text-sm text-slate-500 pt-4 border-t border-slate-200">
                        <span>Автор: <strong class="text-slate-900">{{ ($appeal->is_anonymously ?? false) ? 'Аноним' : (optional($appeal->user)->name ?? 'Курсант') }}</strong></span>
                        @if ($isPoll && !empty($appeal->expired_at))
                            <span class="text-blue-900 font-medium">
                                {{ $appeal->isExpired() ? 'Опрос завершён' : 'Голосование до: ' . optional($appeal->expired_at)->format('d.m.Y H:i') }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- 2. БЛОК ОПРОСА И ГОЛОСОВАНИЯ --}}
                @if ($isPoll)
                    <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-bold text-slate-900">{{ $showResults ? 'Результаты голосования' : 'Выберите вариант ответа' }}</h3>
                            @if ($appeal->isExpired())
                                <span class="px-2.5 py-1 bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold rounded">Опрос завершён</span>
                            @endif
                        </div>

                        @if (!$showResults)
                            <form method="POST" action="{{ route('appeals.surveys.vote', ['id' => $appeal->id]) }}" class="space-y-3">
                                @csrf
                                @foreach (($variations ?? []) as $var)
                                    <label class="flex items-center gap-3 p-3.5 border border-slate-200 rounded-lg cursor-pointer hover:bg-blue-50/60 hover:border-blue-300 transition">
                                        <input dusk="select-survey-answer-{{ $var['id'] }}" type="radio" name="answer_variant_id" value="{{ $var['id'] }}" class="vote-radio text-blue-900 focus:ring-blue-900">
                                        <span class="text-slate-800 font-medium text-sm">{{ $var['content'] }}</span>
                                    </label>
                                @endforeach
                                <div class="pt-3">
                                    <button dusk="survey-vote-submit" type="submit" id="vote-submit-btn" disabled class="px-6 py-2.5 bg-slate-900 text-white text-sm font-semibold rounded-lg disabled:opacity-50 disabled:cursor-not-allowed hover:bg-black transition">
                                        Проголосовать
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="space-y-4">
                                @foreach (($variations ?? []) as $var)
                                    <x-survey_and_suggestions.poll-progress :variation="$var" />
                                @endforeach
                                <div class="mt-2 text-xs text-slate-500">Всего голосов: {{ $totalVotes ?? 0 }}</div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- 3. КОММЕНТАРИИ И ОТВЕТ РУКОВОДИТЕЛЯ (только для предложений) --}}
               @if (!$isPoll)
                    <div class="bg-white overflow-hidden border border-slate-200 shadow-sm sm:rounded-lg p-6 space-y-5">
                        <h3 class="text-lg font-bold text-slate-900">Комментарии и ответ по обращению</h3>

                        <div class="space-y-3">
                            @forelse (($comments ?? []) as $comment)
                                <div class="p-4 bg-slate-50 rounded-lg border border-slate-200">
                                    <div class="flex justify-between items-center text-xs text-slate-500 mb-1">
                                        <span class="font-semibold text-slate-900">{{ optional($comment->user)->name ?? 'Руководитель' }}</span>
                                        <span>{{ optional($comment->created_at)->format('d.m.Y H:i') }}</span>
                                    </div>
                                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $comment->content }}</p>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500">Комментариев пока нет.</p>
                            @endforelse
                        </div>

                        @if ($canModerate)
                            <form method="POST" action="{{ route('appeals.suggestions.create-comment', ['suggestion_id' => $appeal->id]) }}" class="pt-4 border-t border-slate-200 space-y-3">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ auth()->id() }}">
                                <input type="hidden" name="suggestion_id" value="{{ $appeal->id }}">

                                <div>
                                    <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Изменить статус обращения</label>
                                    <select id="status" name="status" class="w-full border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-lg shadow-sm text-sm">
                                        <option value="open" {{ $appeal->status === 'open' ? 'selected' : '' }}>Новое / Активно</option>
                                        <option value="in_progress" {{ $appeal->status === 'in_progress' ? 'selected' : '' }}>На рассмотрении</option>
                                        <option value="apply" {{ $appeal->status === 'apply' ? 'selected' : '' }}>Принято / Завершено</option>
                                        <option value="reject" {{ $appeal->status === 'reject' ? 'selected' : '' }}>Отклонено</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="comment_content" class="block text-sm font-medium text-slate-700 mb-1">Оставить ответ или пояснение</label>
                                    <textarea id="comment_content" name="content" rows="3" required placeholder="Введите комментарий..." class="w-full border-slate-300 focus:border-blue-900 focus:ring-blue-900 rounded-lg shadow-sm text-sm"></textarea>
                                    <x-input-error :messages="$errors->get('content')" class="mt-1" />
                                </div>

                                <button type="submit" class="px-5 py-2 bg-slate-900 text-white text-sm font-semibold rounded-lg hover:bg-black transition">Отправить комментарий</button>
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