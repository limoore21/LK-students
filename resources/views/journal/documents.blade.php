<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Справки и рапорты
            </h2>
            {{-- Курсант возвращается в «Мой журнал», сотрудники — в журнал группы --}}
            <a href="{{ auth()->user()->role === 'user' ? route('journal.cabinet') : route('journal.index') }}" class="text-sm text-blue-900 hover:underline font-medium">
                ← Вернуться в журнал
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-3 bg-emerald-50/70 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-lg text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($canUpload ?? false)
            {{-- Форма загрузки документа --}}
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm">
                <h3 class="text-lg font-medium text-slate-900 mb-4">Загрузить справку или рапорт</h3>
                <form method="POST" action="{{ route('journal.documents.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Тип документа</label>
                        <select name="status_id" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Файл (PDF, JPG, PNG до 5 МБ)</label>
                        <input type="file" name="file" required class="mt-1 w-full text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-slate-200">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Дата начала</label>
                        <input type="date" name="date_from" required class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Дата окончания</label>
                        <input type="date" name="date_to" required class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                    </div>

                    <div class="sm:col-span-2">
                        <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">
                            Отправить на проверку
                        </button>
                    </div>
                </form>
            </div>

            @endif

            {{-- Список документов --}}
            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm overflow-x-auto">
                <h3 class="text-lg font-medium text-slate-900 mb-4">Список документов</h3>
                @if ($documents->isEmpty())
                    <p class="text-slate-500 text-sm">Документов пока нет.</p>
                @else
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-slate-600">Курсант</th>
                                <th class="px-3 py-2 text-left text-slate-600">Тип</th>
                                <th class="px-3 py-2 text-left text-slate-600">Период</th>
                                <th class="px-3 py-2 text-left text-slate-600">Статус</th>
                                <th class="px-3 py-2 text-left text-slate-600">Действия</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($documents as $doc)
                                @php
                                    $docStatus = match ($doc->validation_status) {
                                        'approved' => 'Одобрено',
                                        'rejected' => 'Отклонено',
                                        default => 'На проверке',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-2 text-slate-900">{{ $doc->user?->name ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-900">{{ $doc->status?->name ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-700">
                                        {{ $doc->date_from?->format('d.m.Y') }} — {{ $doc->date_to?->format('d.m.Y') }}
                                    </td>
                                    <td class="px-3 py-2 font-medium">
                                        @if ($doc->validation_status === 'approved')
                                            <span class="text-emerald-800">Одобрено</span>
                                        @elseif ($doc->validation_status === 'rejected')
                                            <span class="text-rose-800">Отклонено</span>
                                        @else
                                            <span class="text-amber-800">На проверке</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        <div class="flex flex-wrap gap-2">
                                            <button type="button"
                                                class="js-open-document px-2 py-1 bg-slate-900 text-white text-xs rounded hover:bg-black"
                                                data-url="{{ route('journal.documents.file', $doc) }}"
                                                data-download="{{ route('journal.documents.file', ['document' => $doc, 'download' => 1]) }}"
                                                data-title="{{ $doc->user?->name ?? 'Курсант' }} — {{ $doc->status?->name ?? 'документ' }}"
                                                data-info="Период: {{ $doc->date_from?->format('d.m.Y') }} — {{ $doc->date_to?->format('d.m.Y') }} · Статус: {{ $docStatus }}"
                                                data-kind="{{ $doc->isImage() ? 'image' : ($doc->isPdf() ? 'pdf' : 'other') }}">
                                                Просмотр
                                            </button>

                                            @can('update', $doc)
                                                <a href="{{ route('journal.documents.edit', $doc) }}" class="px-2 py-1 bg-amber-50 text-amber-900 border border-amber-200 text-xs rounded hover:bg-amber-100">
                                                    Изменить
                                                </a>
                                            @endcan

                                            @if ($doc->validation_status === 'pending')
                                                @can('approve', $doc)
                                                    <form method="POST" action="{{ route('journal.documents.approve', $doc) }}">
                                                        @csrf
                                                        <button type="submit" class="px-2 py-1 bg-emerald-700 text-white text-xs rounded hover:bg-emerald-800">
                                                            Одобрить
                                                        </button>
                                                    </form>
                                                @endcan
                                                @can('reject', $doc)
                                                    <form method="POST" action="{{ route('journal.documents.reject', $doc) }}">
                                                        @csrf
                                                        <button type="submit" class="px-2 py-1 bg-rose-700 text-white text-xs rounded hover:bg-rose-800">
                                                            Отклонить
                                                        </button>
                                                    </form>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
    {{-- Окно просмотра документа --}}
    <div id="document-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4">
        <div class="bg-white rounded-lg border border-slate-200 shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col">
            <div class="flex items-start justify-between gap-4 px-4 py-3 border-b border-slate-200">
                <div>
                    <h3 id="document-modal-title" class="text-sm font-medium text-slate-900"></h3>
                    <p id="document-modal-info" class="text-xs text-slate-500"></p>
                </div>
                <button type="button" id="document-modal-close" class="text-slate-500 hover:text-slate-800 text-xl leading-none" aria-label="Закрыть">&times;</button>
            </div>

            <div id="document-modal-body" class="flex-1 overflow-auto p-4 bg-slate-100 flex items-center justify-center" style="min-height: 300px;">
                <p class="text-sm text-slate-500">Загрузка…</p>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 px-4 py-3 border-t border-slate-200">
                <a id="document-modal-open" href="#" target="_blank" rel="noopener" class="px-3 py-1.5 bg-white border border-slate-300 text-slate-800 text-sm rounded hover:bg-slate-50">
                    Открыть в новой вкладке
                </a>
                <a id="document-modal-download" href="#" class="px-3 py-1.5 bg-slate-900 text-white text-sm rounded hover:bg-black">
                    Скачать
                </a>
                <button type="button" id="document-modal-cancel" class="px-3 py-1.5 bg-white border border-slate-300 text-slate-800 text-sm rounded hover:bg-slate-50">
                    Закрыть
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('document-modal');
            var body = document.getElementById('document-modal-body');
            var title = document.getElementById('document-modal-title');
            var info = document.getElementById('document-modal-info');
            var openLink = document.getElementById('document-modal-open');
            var downloadLink = document.getElementById('document-modal-download');

            function openDocument(button) {
                var url = button.getAttribute('data-url');
                var kind = button.getAttribute('data-kind');

                title.textContent = button.getAttribute('data-title');
                info.textContent = button.getAttribute('data-info');
                openLink.href = url;
                downloadLink.href = button.getAttribute('data-download');
                body.innerHTML = '';

                if (kind === 'image') {
                    var image = document.createElement('img');
                    image.src = url;
                    image.alt = title.textContent;
                    image.style.maxWidth = '100%';
                    image.style.maxHeight = '70vh';
                    image.style.objectFit = 'contain';
                    body.appendChild(image);
                } else if (kind === 'pdf') {
                    var frame = document.createElement('iframe');
                    frame.src = url;
                    frame.title = title.textContent;
                    frame.style.width = '100%';
                    frame.style.height = '70vh';
                    frame.style.border = '0';
                    frame.style.backgroundColor = '#fff';
                    body.appendChild(frame);
                } else {
                    var message = document.createElement('p');
                    message.style.fontSize = '0.875rem';
                    message.style.color = '#475569';
                    message.textContent = 'Этот формат нельзя показать в окне. Скачайте файл.';
                    body.appendChild(message);
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeDocument() {
                body.innerHTML = '';
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = '';
            }

            document.querySelectorAll('.js-open-document').forEach(function (button) {
                button.addEventListener('click', function () {
                    openDocument(button);
                });
            });

            document.getElementById('document-modal-close').addEventListener('click', closeDocument);
            document.getElementById('document-modal-cancel').addEventListener('click', closeDocument);

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeDocument();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeDocument();
                }
            });
        })();
    </script>
</x-app-layout>