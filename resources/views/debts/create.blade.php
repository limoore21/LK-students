@extends('layouts.app')

@section('title', 'Добавить задолженность')

@section('content')
<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="mb-6">
        <a href="{{ route('debts.index') }}" class="text-slate-600 hover:underline">&larr; Назад к списку</a>
    </div>

    <div class="bg-white border border-slate-200 shadow-sm rounded-lg px-8 pt-6 pb-8 mb-4">
        <h1 class="text-2xl font-bold text-slate-900 mb-6">Новая задолженность</h1>

        <form action="{{ route('debts.store') }}" method="POST">
            @csrf

            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2" for="student_id">Курсант</label>
                <select name="student_id" id="student_id" class="w-full border border-slate-300 rounded p-2 select2">
                    <option value="">Выберите курсанта...</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                    @endforeach
                </select>
                @error('student_id') <span class="text-rose-700 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2" for="subject_id">Предмет</label>
                <select name="subject_id" id="subject_id" class="w-full border border-slate-300 rounded p-2 select2">
                    <option value="">Выберите предмет...</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
                @error('subject_id') <span class="text-rose-700 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2" for="description">Описание</label>
                <textarea name="description" class="w-full border border-slate-300 p-2 rounded focus:outline-none focus:border-blue-900" rows="3" required></textarea>
                @error('description') <span class="text-rose-700 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="mb-4">
                <label class="block text-slate-700 text-sm font-bold mb-2" for="status">Статус</label>
                <select name="status" class="w-full border border-slate-300 p-2 rounded focus:outline-none focus:border-blue-900">
                    <option value="open">Открыта</option>
                    <option value="rescheduled">Перенесена</option>
                    <option value="pending_review">На проверке</option>
                    <option value="closed">Закрыта</option>
                </select>
                @error('status') <span class="text-rose-700 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="mb-6">
                <button class="bg-slate-900 hover:bg-black text-white font-semibold py-2 px-4 rounded transition" type="submit">
                    Сохранить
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
    });
</script>
@endpush