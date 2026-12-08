@props(['item', 'isPoll' => false])

@php
    $route = $isPoll
        ? route('appeals.surveys.show', $item->id)
        : route('appeals.suggestions.show', $item->id);
    $hoverBorder = $isPoll ? 'hover:border-purple-400' : 'hover:border-blue-400';
    $text = $isPoll ? ($item->description ?? $item->content) : $item->content;
@endphp

<a dusk="survey-card-{{ $item->id  }}" href="{{ $route }}"
    class="block p-5 bg-gray-50 rounded-lg border border-gray-200 hover:bg-white {{ $hoverBorder }} hover:shadow transition">
    <div class="flex flex-wrap justify-between items-center gap-2 mb-2 text-xs font-semibold">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded {{ $isPoll ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                {{ $isPoll ? 'Опрос' : 'Предложение' }}
            </span>

            <span class="px-2.5 py-1 bg-gray-200 text-gray-700 rounded">
                {{ $item->category->name ?? 'Категория' }}
            </span>

            @if(!$isPoll)
                <x-survey_and_suggestions.status-badge
                    :status="$item->status"
                    :label="$item->status_label ?? null"
                    :color="$item->status_color ?? null" />
            @elseif(!empty($item->expired_at))
                <span class="px-2.5 py-1 bg-indigo-100 text-indigo-800 rounded">
                    До {{ \Illuminate\Support\Carbon::parse($item->expired_at)->format('d.m.Y H:i') }}
                </span>
            @endif
        </div>

        <span class="text-gray-500 font-normal">
            {{ optional($item->created_at)->format('d.m.Y H:i') }}
        </span>
    </div>

    <h4 class="font-bold text-lg text-gray-900 mb-1">{{ $item->title }}</h4>
    <p class="text-sm text-gray-600 mb-3">{{ \Illuminate\Support\Str::limit($text, 140) }}</p>

    <div class="flex justify-between items-center text-xs text-gray-500 pt-3 border-t border-gray-200">
        <span>
            Автор:
            <strong class="text-gray-700">
                {{ ($item->is_anonymously ?? false) ? 'Аноним' : ($item->user->name ?? ($isPoll ? 'Руководитель' : 'Курсант')) }}
            </strong>
        </span>
        <span class="{{ $isPoll ? 'text-purple-700' : 'text-blue-600' }} font-semibold">Открыть</span>
    </div>
</a>