<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Web;

use App\Http\Controllers\Controller;
use App\Models\JournalGradesAndAttendance\Grade;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GradeController extends Controller
{
    public function index()
    {
        $students = User::where('role', 'user')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();

        $grades = Grade::where('grade_type', 'semester')->get();

        $gradesMatrix = [];
        foreach ($grades as $grade) {
            $gradesMatrix[$grade->student_id][$grade->subject_id] = $grade;
        }

        return view('journal-grades-and-attendance.index', compact('students', 'subjects', 'gradesMatrix'));
    }

    public function inlineUpdate(Request $request)
    {
        if (auth()->user()->role === 'user') {
            return response()->json(['error' => 'Нет прав'], 403);
        }

        $validator = Validator::make($request->all(), [
            'student_id'  => 'required|exists:users,id',
            'subject_id'  => 'required|exists:subjects,id',
            'grade_value' => 'nullable|integer|min:2|max:5',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 422);
        }

        $grade = Grade::firstOrNew([
            'student_id'    => $request->student_id,
            'subject_id'    => $request->subject_id,
            'grade_type'    => 'semester',
            'semester'      => 1,
            'academic_year' => '2026/2027',
        ]);

        if ($request->grade_value === '' || $request->grade_value === null) {
            if ($grade->exists) {
                $grade->delete();
            }
            return response()->json(['success' => true, 'deleted' => true]);
        }

        $grade->grade_value = $request->grade_value;
        $grade->entered_by = auth()->id() ?? 1;
        $grade->save();

        return response()->json([
            'success' => true,
            'grade_id' => $grade->id,
            'new_value' => $grade->grade_value,
        ]);
    }
}