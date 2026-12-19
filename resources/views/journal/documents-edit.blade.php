<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Изменить документ
            </h2>
            <a href="{{ route('journal.documents.index') }}" class="text-sm text-blue-900 hover:underline font-medium">
                ← Вернуться к списку
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if ($errors->any())
                <div class="p-3 bg-rose-50/70 border border-rose-200 text-rose-800 rounded-lg text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white p-6 rounded-lg border border-slate-200 shadow-sm">
                <p class="text-sm text-slate-600 mb-4">
                    Курсант: <strong>{{ $document->user?->name ?? '—' }}</strong>.
                    Текущий файл:
                    <a href="{{ route('journal.documents.file', $document) }}" target="_blank" class="text-blue-900 hover:underline">
                        открыть ({{ $document->fileExtension() }})
                    </a>.
                </p>

                @if ($document->validation_status === 'approved')
                    <div class="mb-4 p-3 bg-amber-50/70 border border-amber-200 text-amber-800 rounded-lg text-sm">
                        Документ уже одобрен. После сохранения отметки в журнале будут сняты за старый период
                        и поставлены за новый.
                    </div>
                @endif

                <form method="POST" action="{{ route('journal.documents.update', $document) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Тип документа</label>
                        <select name="status_id" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->id }}" @selected((int) $st->id === (int) $document->status_id)>{{ $st->name }} ({{ $st->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Новый файл (необязательно)</label>
                        <input type="file" name="file" class="mt-1 w-full text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-slate-200">
                        <p class="mt-1 text-xs text-slate-500">
                            PDF, JPG или PNG до 5 МБ. Если новый файл не выбрать, останется прежний.
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Дата начала</label>
                        <input type="date" name="date_from" value="{{ $document->date_from?->format('Y-m-d') }}" required class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Дата окончания</label>
                        <input type="date" name="date_to" value="{{ $document->date_to?->format('Y-m-d') }}" required class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5 focus:border-blue-900 focus:ring-blue-900 text-sm">
                    </div>

                    <div class="sm:col-span-2 flex flex-wrap gap-3">
                        <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm rounded-md hover:bg-black">
                            Сохранить
                        </button>
                        <a href="{{ route('journal.documents.index') }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-800 text-sm rounded-md hover:bg-slate-50">
                            Отмена
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>