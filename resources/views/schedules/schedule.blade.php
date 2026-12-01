@extends('layouts.index')

@section('header')
    Расписание
@endsection

@section('table-content')
    <table border="1" cellpadding="5">
        <thead>
        <tr>
            <th>Тип</th>
            <th>Начало</th>
            <th>Конец</th>
            <th>Формат</th>
            <th>Предмет</th>
            <th>Группа</th>
            <th>Преподаватель</th>
            <th>Аудитория</th>
            <th>Семестр</th>
        </tr>
        </thead>
        <tbody>
        @foreach($schedules as $schedule)
            <tr>
                <td>{{ $schedule->type }}</td>
                <td>{{ $schedule->starts_at }}</td>
                <td>{{ $schedule->ends_at }}</td>
                <td>{{ $schedule->format_type }}</td>
                <td>{{ $schedule->subject->name }}</td>
                <td>{{ $schedule->group->name }}</td>
                <td>{{ $schedule->teacher->full_name }}</td>
                <td>{{ $schedule->room->number }}</td>
                <td>{{ $schedule->semester }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
