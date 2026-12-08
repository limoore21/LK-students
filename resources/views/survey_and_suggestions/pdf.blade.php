<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center print:hidden">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Отчёт по опросу</h2>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()"
                        class="px-4 py-2 bg-purple-600 text-white text-sm font-semibold rounded-lg hover:bg-purple-700 transition">
                    Печать / Сохранить PDF
                </button>
                <a href="{{ route('appeals.surveys.show', $appeal->id) }}"
                   class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-300 transition">
                    Назад к опросу
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12 print:py-0">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 print:max-w-full print:px-0">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-8 print:shadow-none print:p-0 space-y-6">

                {{-- Шапка документа --}}
                <div class="border-b-2 border-gray-800 pb-4">
                    <p class="text-xs uppercase tracking-wider text-gray-500 mb-1">
                        Отчёт по результатам голосования • Опросы и предложения
                    </p>
                    <h1 class="text-2xl font-bold text-gray-900">{{ $appeal->title }}</h1>
                </div>

                {{-- Метаданные --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-lg border border-gray-200 text-sm">
                    <div>
                        <span class="text-gray-500">Категория:</span>
                        <span class="font-semibold text-gray-900">{{ optional($appeal->category)->name ?? 'Без категории' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Инициатор:</span>
                        <span class="font-semibold text-gray-900">{{ ($appeal->is_anonymously ?? false) ? 'Аноним' : (optional($appeal->user)->name ?? 'Руководитель') }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Дата создания:</span>
                        <span class="font-semibold text-gray-900">{{ optional($appeal->created_at)->format('d.m.Y H:i') }}</span>
                    </div>
                    @if(!empty($appeal->expired_at))
                        <div>
                            <span class="text-gray-500">Срок проведения:</span>
                            <span class="font-semibold text-gray-900">До {{ \Illuminate\Support\Carbon::parse($appeal->expired_at)->format('d.m.Y H:i') }}</span>
                        </div>
                    @endif
                </div>

                {{-- Описание --}}
                <div>
                    <h3 class="text-base font-bold text-gray-800 mb-2">Описание опроса</h3>
                    <p class="text-gray-700 leading-relaxed whitespace-pre-line">{{ $appeal->content }}</p>
                </div>

                {{-- Результаты голосования --}}
                <div>
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="text-base font-bold text-gray-800">Результаты голосования</h3>
                        <span class="text-sm text-gray-600">Всего голосов: <strong>{{ $totalVotes ?? 0 }}</strong></span>
                    </div>

                    <div class="space-y-3">
                        @forelse(($variations ?? []) as $var)
                            @php
                                $content = is_array($var) ? ($var['content'] ?? '') : ($var->content ?? '');
                                $votes = is_array($var) ? ($var['votes_count'] ?? 0) : ($var->answers_count ?? $var->answers?->count() ?? 0);
                                $percent = is_array($var) ? ($var['percent'] ?? 0) : (($totalVotes ?? 0) > 0 ? round(($votes / $totalVotes) * 100) : 0);
                            @endphp
                            <div class="p-3.5 rounded-lg border border-gray-200 bg-gray-50">
                                <div class="flex justify-between text-sm font-medium mb-1.5">
                                    <span class="text-gray-900">{{ $content }}</span>
                                    <span class="text-gray-700">{{ $votes }} гол. ({{ $percent }}%)</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-purple-600 h-2.5 rounded-full" style="width: {{ $percent }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">Варианты ответа отсутствуют.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Подвал документа --}}
                <div class="pt-4 border-t border-gray-200 flex justify-between text-xs text-gray-500">
                    <span>Сформировано автоматически</span>
                    <span>{{ now()->format('d.m.Y H:i') }}</span>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>