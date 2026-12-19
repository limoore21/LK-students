@props(['status' => 'open', 'label' => null, 'color' => null])

@php
    $computedLabel = $label ?? match ($status) {
        'open' => 'Новое / Активно',
        'in_progress' => 'На рассмотрении',
        'apply' => 'Принято / Завершено',
        'reject' => 'Отклонено',
        default => $status ?? 'Новое',
    };

    $computedColor = $color ?? match ($status) {
        'apply' => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
        'reject' => 'bg-rose-50 text-rose-800 border border-rose-200',
        'in_progress' => 'bg-blue-50 text-blue-900 border border-blue-200',
        default => 'bg-amber-50 text-amber-800 border border-amber-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex px-2.5 py-1 text-xs font-medium rounded {$computedColor}"]) }}>
    {{ $computedLabel }}
</span>