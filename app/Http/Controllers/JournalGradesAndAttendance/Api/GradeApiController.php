<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalGradesAndAttendance\Grade;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class GradeApiController extends Controller
{
    #[OA\Get(
        path: '/api/journal-grades/grades',
        summary: 'Семестровые оценки (JSON)',
        tags: ['Оценки и посещаемость'],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function index(Request $request)
    {
        $grades = Grade::with(['student', 'subject'])
            ->where('grade_type', 'semester')
            ->get()
            ->map(fn ($g) => [
                'id' => $g->id,
                'student_id' => $g->student_id,
                'student_name' => $g->student?->name,
                'subject_id' => $g->subject_id,
                'subject_name' => $g->subject?->name,
                'grade_value' => $g->grade_value,
                'semester' => $g->semester,
                'academic_year' => $g->academic_year,
            ]);

        return response()->json(['grades' => $grades]);
    }
}