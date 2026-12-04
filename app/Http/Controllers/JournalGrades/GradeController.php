<?php

namespace App\Http\Controllers\JournalGrades;

use App\Http\Controllers\Controller;
use App\Http\Requests\JournalGrades\GradeRequest;
use App\Models\JournalGrades\Grade;
use App\Models\User;
use App\Models\Subject;

class GradeController extends Controller
{
    public function index()
    {
        $grades = Grade::with(['student', 'subject'])->latest()->paginate(20);
        return view('journal-grades.index', compact('grades'));
    }

        public function create()
    {
        // Берем всех пользователей (пока всех, потом отфильтруем по роли)
        $students = \App\Models\User::all(); 
        $subjects = \App\Models\Subject::all();
        
        return view('journal-grades.create', compact('students', 'subjects'));
    }

    public function store(GradeRequest $request)
    {
        Grade::create($request->validated());
        
        // ИСПРАВЛЕННЫЙ РЕДИРЕКТ:
        return redirect()->route('journal-grades.grades.index')
                         ->with('success', 'Оценка успешно выставлена!');
    }

    public function show(Grade $grade)
    {
        return view('journal-grades.show', compact('grade'));
    }

    public function edit(Grade $grade)
    {
        $students = User::where('role', 'student')->get();
        $subjects = Subject::all();
        return view('journal-grades.edit', compact('grade', 'students', 'subjects'));
    }

    public function update(GradeRequest $request, Grade $grade)
    {
        $grade->update($request->validated());
        
        // ИСПРАВЛЕННЫЙ РЕДИРЕКТ:
        return redirect()->route('journal-grades.grades.index')
                         ->with('success', 'Оценка обновлена!');
    }

    public function destroy(Grade $grade)
    {
        $grade->delete();
        
        // ИСПРАВЛЕННЫЙ РЕДИРЕКТ:
        return redirect()->route('journal-grades.grades.index')
                         ->with('success', 'Оценка удалена.');
    }
}