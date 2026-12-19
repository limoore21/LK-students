<?php

namespace App\Http\Controllers\JournalGradesAndAttendance\Web;

use App\Http\Controllers\Controller;
use App\Models\JournalGradesAndAttendance\Grade;
use App\Models\Schedule\ScheduleLesson;
use App\Models\StudentProfile;
use App\Models\Structure\Group;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Journal\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GradeController extends Controller
{
    public function __construct(
        private readonly AccessService $accessService,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $accessibleIds = $this->accessibleGroupIds($user);
        $groups = Group::whereIn('id', $accessibleIds)->orderBy('name')->get();

        $selectedGroupId = $request->integer('group_id') ?: $groups->first()?->id;

        if ($selectedGroupId && ! in_array($selectedGroupId, $accessibleIds, true)) {
            abort(403, 'Нет доступа к этой группе.');
        }

        $subjects = Subject::query()->orderBy('name')->get();

        $students = $selectedGroupId
            ? User::query()
                ->where('role', 'user')
                ->whereIn('id', StudentProfile::query()->where('group_id', $selectedGroupId)->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $grades = $students->isEmpty()
            ? collect()
            : Grade::query()
                ->where('grade_type', 'semester')
                ->whereIn('student_id', $students->pluck('id'))
                ->get();

        $gradesMatrix = [];
        foreach ($grades as $grade) {
            $gradesMatrix[$grade->student_id][$grade->subject_id] = $grade;
        }

        return view('journal-grades-and-attendance.index', compact(
            'groups', 'selectedGroupId', 'students', 'subjects', 'gradesMatrix'
        ));
    }

    public function inlineUpdate(Request $request): JsonResponse
    {
        $user = $request->user();

        // Кто может изменять: curator, admin, teacher (teacher — только свои группы)
        if (! in_array($user->role, ['curator', 'admin', 'teacher'], true)) {
            return response()->json(['error' => 'Нет прав на изменение оценок'], 403);
        }

        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'exists:users,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'grade_value' => ['nullable', 'integer', 'min:2', 'max:5'],
        ]);

        if ($validator->fails()) {
            $firstError = $validator->errors()->first();

            return response()->json([
                'message' => $firstError,
                'error' => $firstError,
                'errors' => $validator->errors(),
            ], 422);
        }

        $studentId = (int) $request->input('student_id');
        $subjectId = (int) $request->input('subject_id');

        if ($user->role === 'curator') {
            $groupIds = $this->accessService->accessibleGroupIds($user);
            $canManageStudent = $groupIds !== [] && StudentProfile::query()
                ->where('user_id', $studentId)
                ->whereIn('group_id', $groupIds)
                ->exists();

            if (! $canManageStudent) {
                return response()->json(['error' => 'Нет прав на изменение оценок этого курсанта.'], 403);
            }
        } elseif ($user->role === 'teacher') {
            $teacherGroupIds = $this->teacherGroupIds($user);
            $canManageStudent = $teacherGroupIds !== [] && StudentProfile::query()
                ->where('user_id', $studentId)
                ->whereIn('group_id', $teacherGroupIds)
                ->exists();

            if (! $canManageStudent) {
                return response()->json(['error' => 'Вы можете изменять оценки только по своим группам.'], 403);
            }
        }

        $grade = Grade::firstOrNew([
            'student_id' => $studentId,
            'subject_id' => $subjectId,
            'grade_type' => 'semester',
            'semester' => 1,
            'academic_year' => '2026/2027',
        ]);

        $gradeValue = $request->input('grade_value');

        if ($gradeValue === '' || $gradeValue === null) {
            if ($grade->exists) {
                $grade->delete();
            }

            return response()->json(['success' => true, 'deleted' => true]);
        }

        $grade->grade_value = (int) $gradeValue;
        $grade->entered_by = $user->id;
        $grade->save();

        return response()->json([
            'success' => true,
            'grade_id' => $grade->id,
            'new_value' => $grade->grade_value,
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function accessibleGroupIds(User $user): array
    {
        if (in_array($user->role, ['admin', 'study_office'], true)) {
            return Group::query()->pluck('id')->all();
        }

        if ($user->role === 'teacher') {
            return $this->teacherGroupIds($user);
        }

        return $this->accessService->accessibleGroupIds($user);
    }

    /**
     * @return array<int, int>
     */
    private function teacherGroupIds(User $user): array
    {
        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

        if ($teacherId === null) {
            return [];
        }

        return ScheduleLesson::query()
            ->where('teacher_id', $teacherId)
            ->pluck('group_id')
            ->unique()
            ->values()
            ->all();
    }
}