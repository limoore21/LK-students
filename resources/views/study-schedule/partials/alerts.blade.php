@if (session('import_success'))
    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-sm text-emerald-900">
        <div class="flex items-start gap-3">
            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-xs font-bold text-white">✓</span>
            <div>
                <p class="font-semibold">Успешная загрузка данных</p>
                <p class="mt-1">{{ session('import_success') }}</p>
            </div>
        </div>
    </div>

    @if (! empty(session('import_warnings')))
        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 text-sm text-amber-900">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-700 text-xs font-bold text-white">!</span>
                <div>
                    <p class="font-semibold">Предупреждения импорта: {{ count(session('import_warnings')) }}</p>
                    <p class="mt-1">Занятия загружены. Проверьте пересечения и при необходимости поправьте кабинеты в редакторе.</p>
                    <ul class="mt-2 max-h-64 list-disc space-y-1 overflow-y-auto pl-5">
                        @foreach (session('import_warnings') as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif
@endif

@if (session('import_error'))
    <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4 text-sm text-rose-900">
        <div class="flex items-start gap-3">
            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-rose-700 text-xs font-bold text-white">✕</span>
            <div>
                <p class="font-semibold">Ошибка при импорте файла</p>
                <p class="mt-1">{{ session('import_error') }}</p>

                @if (! empty(session('import_errors')))
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach (session('import_errors') as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endif

@if (session('success'))
    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-sm font-medium text-emerald-900">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any() && ! session('import_error'))
    <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4 text-sm text-rose-900">
        <p class="font-semibold">Проверьте данные формы</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif