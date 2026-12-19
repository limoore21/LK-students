<?php

namespace App\Http\Controllers\Debts;

use App\Http\Controllers\Controller;
use App\Models\Debts\Debt;
use App\Models\User;
use App\Models\Subject;
use App\Http\Requests\Debts\DebtRequest;

class DebtController extends Controller
{
    private function canCreate(): bool
    {
        return in_array(auth()->user()->role, ['admin', 'teacher', 'curator'], true);
    }

    private function canEdit(): bool
    {
        return in_array(auth()->user()->role, ['admin', 'teacher', 'curator', 'study_office'], true);
    }

    private function canDelete(): bool
    {
        return auth()->user()->role === 'admin';
    }

    public function index()
    {
        if (auth()->user()->role === 'user') {
            $debts = Debt::with(['student', 'subject', 'creator'])
                        ->where('student_id', auth()->id())
                        ->latest()
                        ->get();
        } else {
            $debts = Debt::with(['student', 'subject', 'creator'])->latest()->get();
        }

        return view('debts.index', compact('debts'));
    }

    public function create()
    {
        if (!$this->canCreate()) {
            abort(403, 'У вас нет прав на создание задолженности.');
        }

        $students = User::where('role', 'user')->get();
        $subjects = Subject::all();
        return view('debts.create', compact('students', 'subjects'));
    }

    public function store(DebtRequest $request)
    {
        if (!$this->canCreate()) {
            abort(403, 'У вас нет прав на создание задолженности.');
        }

        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['status'] = $data['status'] ?? 'open';

        $exists = Debt::where('student_id', $data['student_id'])
                      ->where('subject_id', $data['subject_id'])
                      ->where('status', 'open')
                      ->exists();

        if ($exists) {
            return back()->withErrors(['student_id' => 'У этого курсанта уже есть открытая задолженность по этому предмету.']);
        }

        Debt::create($data);
        return redirect()->route('debts.index')->with('success', 'Задолженность добавлена');
    }

    public function edit(Debt $debt)
    {
        if (!$this->canEdit()) {
            abort(403, 'У вас нет прав на редактирование.');
        }

        $students = User::where('role', 'user')->get();
        $subjects = Subject::all();
        return view('debts.edit', compact('debt', 'students', 'subjects'));
    }

    public function update(DebtRequest $request, Debt $debt)
    {
        if (!$this->canEdit()) {
            abort(403, 'У вас нет прав на редактирование.');
        }

        $data = $request->validated();
        
        if ($data['status'] === 'closed' && $debt->status !== 'closed') {
            $data['closed_by'] = auth()->id();
        }
        
        $debt->update($data);
        return redirect()->route('debts.index')->with('success', 'Задолженность обновлена');
    }

    public function destroy(Debt $debt)
    {
        if (!$this->canDelete()) {
            abort(403, 'У вас нет прав на удаление.');
        }

        $debt->delete();
        return redirect()->route('debts.index')->with('success', 'Задолженность удалена');
    }
}