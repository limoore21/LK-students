@props(['item', 'isPoll' => false])

@php
    $route = $isPoll
        ? route('appeals.surveys.show', $item->id)
        : route('appeals.suggestions.show', $item->id);
    $hoverBorder = 'hover:border-blue-900';
    $text = $isPoll ? ($item->description ?? $item->content) : $item->content;
@endphp

<a dusk="survey-card-{{ $item->id  }}" href="{{ $route }}"
    class="block p-5 bg-white rounded-lg border border-slate-200 hover:bg-slate-50 {{ $hoverBorder }} hover:shadow-sm transition">
    <div class="flex flex-wrap justify-between items-center gap-2 mb-2 text-xs font-semibold">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded {{ $isPoll ? 'bg-blue-100 text-blue-900' : 'bg-blue-50 text-blue-900 border border-blue-200' }}">
                {{ $isPoll ? 'Опрос' : 'Предложение' }}
            </span>

            <span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded">
                {{ $item->category->name ?? 'Категория' }}
            </span>

            @if(!$isPoll)
                <x-survey_and_suggestions.status-badge
                    :status="$item->status"
                    :label="$item->status_label ?? null"
                    :color="$item->status_color ?? null" />
            @elseif(!empty($item->expired_at))
                <span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded">
                    До {{ \Illuminate\Support\Carbon::parse($item->expired_at)->format('d.m.Y H:i') }}
                </span>
            @endif
        </div>

        <span class="text-slate-500 font-normal">
            {{ optional($item->created_at)->format('d.m.Y H:i') }}
        </span>
    </div>

    <h4 class="font-bold text-lg text-slate-900 mb-1">{{ $item->title }}</h4>
    <p class="text-sm text-slate-600 mb-3">{{ \Illuminate\Support\Str::limit($text, 140) }}</p>

    <div class="flex justify-between items-center text-xs text-slate-500 pt-3 border-t border-slate-200">
        <span>
            Автор:
            <strong class="text-slate-700">
                {{ ($item->is_anonymously ?? false) ? 'Аноним' : ($item->user->name ?? ($isPoll ? 'Руководитель' : 'Курсант')) }}
            </strong>
        </span>
        <span class="text-blue-900 font-semibold">Открыть</span>
    </div>
</a>