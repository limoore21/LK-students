@extends('layouts.app')

@section('title', 'Редактировать задолженность')

@section('content')
<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="mb-6">
        <a href="{{ route('debts.index') }}" class="text-gray-600 hover:underline">&larr; Назад к списку</a>
    </div>

    <div class="bg-white shadow-md rounded px-8 pt-6 pb-8 mb-4">
        <h1 class="text-2xl font-bold mb-6">Редактирование задолженности</h1>

        <form action="{{ route('debts.update', $debt->id) }}" method="POST" id="debt-edit-form">
            @csrf
            @method('PUT')

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="student_id">Курсант</label>
                <select name="student_id" id="student_id" class="w-full border rounded p-2 select2">
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" {{ $debt->student_id == $student->id ? 'selected' : '' }}>
                            {{ $student->name }} ({{ $student->email }})
                        </option>
                    @endforeach
                </select>
                @error('student_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="subject_id">Предмет</label>
                <select name="subject_id" id="subject_id" class="w-full border rounded p-2 select2">
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" {{ $debt->subject_id == $subject->id ? 'selected' : '' }}>
                            {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
                @error('subject_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="description">Описание</label>
                <textarea name="description" class="w-full border p-2 rounded" rows="3">{{ $debt->description }}</textarea>
                @error('description') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="status">Статус</label>
                <select name="status" id="status" class="w-full border p-2 rounded">
                    <option value="open" {{ $debt->status == 'open' ? 'selected' : '' }}>Открыта</option>
                    <option value="rescheduled" {{ $debt->status == 'rescheduled' ? 'selected' : '' }}>Перенесена</option>
                    <option value="pending_review" {{ $debt->status == 'pending_review' ? 'selected' : '' }}>На проверке</option>
                    <option value="closed" {{ $debt->status == 'closed' ? 'selected' : '' }}>Закрыта (удалить)</option>
                </select>
                @error('status') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="mb-6">
                <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded" type="submit">
                    Обновить
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: "Начните вводить для поиска...",
            allowClear: true
        });

        $('#debt-edit-form').on('submit', function(e) {
            if ($('#status').val() === 'closed') {
                if (!confirm('Вы уверены, что задолженность закрыта? После подтверждения она будет удалена из списка.')) {
                    e.preventDefault();
                }
            }
        });
    });
</script>
@endpush