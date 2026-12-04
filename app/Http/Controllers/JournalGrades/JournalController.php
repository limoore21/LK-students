<?php

namespace App\Http\Controllers\JournalGrades;

use App\Http\Controllers\Controller;
use App\Http\Requests\JournalGrades\JournalRecordRequest;
use App\Models\JournalGrades\JournalRecord;
use App\Models\User;
use App\Models\Group;
use App\Models\Status;

class JournalController extends Controller
{
    public function index()
    {
        $records = JournalRecord::with(['student', 'group', 'status'])
                                ->orderBy('date', 'desc')
                                ->paginate(30);
        return view('journal-grades.journal-index', compact('records'));
    }

        public function create()
    {
        $students = \App\Models\User::all();
        $groups = \App\Models\Group::all();
        $statuses = \App\Models\Status::all();
        
        return view('journal-grades.journal-create', compact('students', 'groups', 'statuses'));
    }

    public function store(JournalRecordRequest $request)
    {
        // Проверка на дубликат (один студент, одна дата, одна пара)
        $exists = JournalRecord::where('user_id', $request->user_id)
                               ->where('date', $request->date)
                               ->where('lesson_number', $request->lesson_number)
                               ->exists();

        if ($exists) {
            return back()->with('error', 'Запись на эту дату и пару уже существует!');
        }

        JournalRecord::create($request->validated());
        
        // ИСПРАВЛЕННЫЙ РЕДИРЕКТ:
        return redirect()->route('journal-grades.journal.index')
                         ->with('success', 'Посещаемость отмечена.');
    }

    public function show(JournalRecord $journal)
    {
        return view('journal-grades.journal-show', compact('journal'));
    }

    public function edit(JournalRecord $journal)
    {
        $students = User::where('role', 'student')->get();
        $groups = Group::all();
        $statuses = Status::all();
        return view('journal-grades.journal-edit', compact('journal', 'students', 'groups', 'statuses'));
    }

    public function update(JournalRecordRequest $request, JournalRecord $journal)
    {
        $journal->update($request->validated());
        
        // ИСПРАВЛЕННЫЙ РЕДИРЕКТ:
        return redirect()->route('journal-grades.journal.index')
                         ->with('success', 'Запись обновлена.');
    }

    public function destroy(JournalRecord $journal)
    {
        $journal->delete();
        
        // ИСПРАВЛЕННЫЙ РЕДИРЕКТ:
        return redirect()->route('journal-grades.journal.index')
                         ->with('success', 'Запись удалена.');
    }
}