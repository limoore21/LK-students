@use('App\Enums\Achievements\AchievementStatus')
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Заявка {{ $achievement->request_number }}
            </h2>
            @include('achievements.curator.partials.status-badge', ['status' => $achievement->status])
        </div>
    </x-slot>

    <style>[x-cloak] { display: none !important; }</style>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('error'))
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-md">
                    {{ session('error') }}
                </div>
            @endif

            @if($achievement->parent)
                <div class="p-4 bg-blue-50/70 border border-blue-200 rounded-md text-sm text-slate-900">
                    <strong>Повторная подача.</strong>
                    Предыдущая заявка
                    <a href="{{ route('curator.achievements.show', $achievement->parent) }}" class="font-mono underline text-blue-900">{{ $achievement->parent->request_number }}</a>
                    была отклонена.
                    @if($achievement->parent->rejection_reason)
                        Причина: «{{ $achievement->parent->rejection_reason }}»
                    @endif
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- Сведения о заявке и документ --}}
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white shadow-sm sm:rounded-lg border border-slate-200 p-6">
                        <h3 class="text-lg font-semibold text-slate-900 mb-4">{{ $achievement->title }}</h3>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                            <div>
                                <dt class="text-slate-500">Курсант</dt>
                                <dd class="font-medium text-slate-900">{{ $achievement->student_name }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Группа</dt>
                                <dd class="font-medium text-slate-900">{{ $achievement->group?->name ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Категория</dt>
                                <dd class="font-medium text-slate-900">{{ $achievement->category->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Уровень</dt>
                                <dd class="font-medium text-slate-900">{{ $achievement->level->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Дата получения</dt>
                                <dd class="font-medium text-slate-900">{{ $achievement->achieved_at->format('d.m.Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Подана на проверку</dt>
                                <dd class="font-medium text-slate-900">{{ $achievement->submitted_at?->format('d.m.Y H:i') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Показывать в профиле</dt>
                                <dd class="font-medium text-slate-900">{{ $achievement->show_in_profile ? 'Да' : 'Нет' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 text-sm">
                            <div class="text-slate-500">Комментарий курсанта</div>
                            @if($achievement->student_comment)
                                <p class="mt-1 p-3 bg-slate-50 rounded text-slate-800 whitespace-pre-line">{{ $achievement->student_comment }}</p>
                            @else
                                <p class="mt-1 text-slate-400">Без комментария</p>
                            @endif
                        </div>
                    </div>

                    {{-- Встроенный предпросмотр документа --}}
                    <div class="bg-white shadow-sm sm:rounded-lg border border-slate-200 p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <h3 class="text-lg font-semibold text-slate-900">Подтверждающий документ</h3>
                            @if($documentAvailable)
                                <a href="{{ route('curator.achievements.document', $achievement) }}" target="_blank" rel="noopener"
                                   class="text-sm text-blue-900 hover:underline">
                                    Открыть в новой вкладке ↗
                                </a>
                            @endif
                        </div>

                        @if(! $achievement->document_path)
                            <div class="p-8 text-center text-slate-500 bg-slate-50 border border-dashed border-slate-300 rounded">
                                Документ не приложен.
                            </div>
                        @elseif(! $documentAvailable)
                            <div class="p-8 text-center text-slate-500 bg-slate-50 border border-dashed border-slate-300 rounded">
                                Файл документа не найден в хранилище. Отклоните заявку с причиной — курсант подаст её повторно с новым файлом.
                            </div>
                        @elseif($achievement->isPdf())
                            <iframe src="{{ route('curator.achievements.document', $achievement) }}"
                                    title="Документ {{ $achievement->request_number }}"
                                    class="w-full h-[70vh] border border-slate-200 rounded"></iframe>
                        @elseif($achievement->isImage())
                            <img src="{{ route('curator.achievements.document', $achievement) }}"
                                 alt="Документ {{ $achievement->request_number }}"
                                 class="max-w-full max-h-[70vh] mx-auto border border-slate-200 rounded">
                        @else
                            <div class="p-8 text-center text-slate-500 bg-slate-50 border border-dashed border-slate-300 rounded">
                                Предпросмотр недоступен для этого формата.
                                <a href="{{ route('curator.achievements.document', $achievement) }}" target="_blank" rel="noopener" class="text-blue-900 hover:underline">Скачать файл</a>
                            </div>
                        @endif

                        @if($achievement->document_path)
                            <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-xs text-slate-500">
                                <div><dt class="inline">Файл:</dt> <dd class="inline font-medium text-slate-700">{{ $achievement->document_original_name ?? '—' }}</dd></div>
                                <div><dt class="inline">Формат:</dt> <dd class="inline font-medium text-slate-700">{{ $achievement->document_format ?? '—' }}</dd></div>
                                <div><dt class="inline">Размер:</dt> <dd class="inline font-medium text-slate-700">{{ $achievement->document_size_label ?? '—' }}</dd></div>
                            </dl>
                        @endif
                    </div>
                </div>

                {{-- Решение и история --}}
                <div class="space-y-6">
                    <div class="bg-white shadow-sm sm:rounded-lg border border-slate-200 p-6">
                        <h3 class="text-lg font-semibold text-slate-900 mb-4">Решение</h3>

                        @if($achievement->status === AchievementStatus::Pending)
                            <form method="POST"
                                  action="{{ route('curator.achievements.decide', $achievement) }}"
                                    x-data="{ decision: @js(old('decision', '')), submitting: false }"
                                    @submit="submitting = true" class="space-y-4">
                                @csrf

                                <div class="grid grid-cols-2 gap-3">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="decision" value="approved" x-model="decision" class="sr-only">
                                        <div class="p-3 text-center rounded border-2 text-sm font-medium transition"
                                             :class="decision === 'approved' ? 'border-emerald-700 bg-emerald-50/70 text-emerald-800' : 'border-slate-200 text-slate-600 hover:border-emerald-200'">
                                            Одобрить
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="decision" value="rejected" x-model="decision" class="sr-only">
                                        <div class="p-3 text-center rounded border-2 text-sm font-medium transition"
                                             :class="decision === 'rejected' ? 'border-rose-700 bg-rose-50/70 text-rose-800' : 'border-slate-200 text-slate-600 hover:border-rose-200'">
                                            Отклонить
                                        </div>
                                    </label>
                                </div>
                                <x-input-error :messages="$errors->get('decision')" />

                                <div x-show="decision === 'rejected'" x-cloak>
                                    <label for="rejection_reason" class="block text-sm font-medium text-slate-700">
                                        Причина отклонения <span class="text-rose-700">*</span>
                                    </label>
                                    <textarea id="rejection_reason" name="rejection_reason" rows="4" maxlength="1000"
                                              :required="decision === 'rejected'"
                                              placeholder="Например: документ не читается, ФИО в грамоте не совпадает, неверно выбран уровень"
                                              class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900 text-sm">{{ old('rejection_reason') }}</textarea>
                                    <x-input-error :messages="$errors->get('rejection_reason')" class="mt-1" />
                                </div>

                                <div x-show="decision === 'rejected'" x-cloak>
                                    <label for="reviewer_comment" class="block text-sm font-medium text-slate-700">
                                        Комментарий для курсанта
                                    </label>
                                    <textarea id="reviewer_comment" name="reviewer_comment" rows="3" maxlength="1000" :disabled="decision !== 'rejected'"
                                              class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-blue-900 focus:ring-blue-900 text-sm">{{ old('reviewer_comment') }}</textarea>
                                    <x-input-error :messages="$errors->get('reviewer_comment')" class="mt-1" />
                                </div>

                                <button type="submit"
                                        :disabled="decision === '' || submitting"
                                        class="w-full px-4 py-2 rounded-md text-sm font-semibold text-white transition disabled:opacity-50 disabled:cursor-not-allowed"
                                        :class="decision === 'rejected' ? 'bg-rose-700 hover:bg-rose-800' : (decision === 'approved' ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-slate-900 hover:bg-black')"
                                        x-text="submitting ? 'Сохранение…' : (decision === 'rejected' ? 'Отклонить заявку' : (decision === 'approved' ? 'Одобрить заявку' : 'Выберите решение'))">
                                    Сохранить решение
                                </button>
                            </form>
                        @else
                            <div class="space-y-2 text-sm">
                                <div>@include('achievements.curator.partials.status-badge', ['status' => $achievement->status])</div>
                                <p class="text-slate-600">
                                    {{ $achievement->reviewer?->name ?? '—' }},
                                    {{ $achievement->reviewed_at?->format('d.m.Y H:i') }}
                                </p>
                                @if($achievement->rejection_reason)
                                    <div class="p-3 bg-rose-50/70 border border-rose-200 rounded text-rose-800">
                                        <strong>Причина отклонения:</strong> {{ $achievement->rejection_reason }}
                                    </div>
                                @endif
                                @if($achievement->reviewer_comment)
                                    <div class="p-3 bg-slate-50 rounded text-slate-700">
                                        <strong>Комментарий:</strong> {{ $achievement->reviewer_comment }}
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="bg-white shadow-sm sm:rounded-lg border border-slate-200 p-6">
                        <h3 class="text-lg font-semibold text-slate-900 mb-4">История проверки</h3>

                        @if($achievement->history->isEmpty())
                            <p class="text-sm text-slate-500">Записей пока нет.</p>
                        @else
                            <ol class="relative border-s border-slate-200 ms-2 space-y-4">
                                @foreach($achievement->history as $entry)
                                    <li class="ms-4 text-sm">
                                        <span class="absolute -start-1.5 mt-1.5 h-3 w-3 rounded-full border border-white {{ $entry->resultStatus()?->dotColor() ?? 'bg-slate-300' }}"></span>
                                        <div class="text-xs text-slate-400">{{ $entry->created_at?->format('d.m.Y H:i') }}</div>
                                        <div>
                                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $entry->resultStatus()?->color() ?? 'bg-slate-100 text-slate-800' }}">
                                                {{ $entry->actionLabel() }}
                                            </span>
                                        </div>
                                        <div class="text-slate-500">{{ $entry->reviewer?->name }}</div>
                                        @if($entry->reason)
                                            <div class="mt-1 text-rose-700">Причина: {{ $entry->reason }}</div>
                                        @endif
                                        @if($entry->comment)
                                            <div class="mt-1 text-slate-600">{{ $entry->comment }}</div>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                </div>
            </div>

            <div>
                <a href="{{ route('curator.achievements.index') }}" class="text-blue-900 hover:underline">← К списку заявок</a>
            </div>
        </div>
    </div>
</x-app-layout>
