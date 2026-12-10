@if($achievement->parent)
    <div class="p-4 bg-indigo-50 border border-indigo-200 rounded-md text-sm text-indigo-900">
        <strong>Повторная подача.</strong>
        Предыдущая заявка
        <a href="{{ route('curator.achievements.show', $achievement->parent) }}"
           class="font-mono underline">
            {{ $achievement->parent->request_number }}
        </a>
        была отклонена.

        @if($achievement->parent->rejection_reason)
            Причина: «{{ $achievement->parent->rejection_reason }}»
        @endif
    </div>
@endif