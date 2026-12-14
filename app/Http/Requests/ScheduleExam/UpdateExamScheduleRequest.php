<?php

namespace App\Http\Requests\ScheduleExam;

use App\Models\ExamSchedule\ExamSchedule;
use App\Models\Teacher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExamScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [
            'starts_at'       => $this->normalizeDate($this->starts_at),
            'ends_at'         => $this->normalizeDate($this->ends_at),
            'is_consultation' => $this->boolean('is_consultation'),
        ];

        $role = auth()->user()?->role;
        $schedule = $this->route('schedule');

        // Преподаватель: всегда diff_cert, свой teacher_id, без консультации
        if ($role === 'teacher') {
            $teacher = Teacher::where('user_id', auth()->id())->first();
            if ($teacher) {
                $merge['type']            = 'diff_cert';
                $merge['teacher_id']      = $teacher->id;
                $merge['is_consultation'] = false;
            }
        }

        // Не-преподаватель и не-старшина редактирует существующий diff_cert:
        // тип и преподаватель зафиксированы, консультация = нет
        if ($role !== 'teacher' && $role !== 'sergeant' && $schedule instanceof ExamSchedule && $schedule->type === 'diff_cert') {
            $merge['type']            = 'diff_cert';
            $merge['teacher_id']      = $schedule->teacher_id;
            $merge['is_consultation'] = false;
        }

        $this->merge($merge);
    }

    private function normalizeDate($value): ?string
    {
        if (!$value) {
            return null;
        }

        $value = str_replace('T', ' ', trim((string) $value));

        try {
            return \Carbon\Carbon::parse($value)->format('Y-m-d H:i');
        } catch (\Throwable $e) {
            return $value;
        }
    }

    public function rules(): array
    {
        $role = auth()->user()?->role;
        $schedule = $this->route('schedule');
        $editingExistingDiffCert = $schedule instanceof ExamSchedule && $schedule->type === 'diff_cert';

        return [
            'type' => [
                'required',
                Rule::in(array_keys(ExamSchedule::TYPE_LABELS)),
                function ($attribute, $value, $fail) use ($role, $editingExistingDiffCert) {
                    // diff_cert разрешён преподавателю, старшине и админу (если уже был diff_cert)
                    if ($value === 'diff_cert' && !in_array($role, ['teacher', 'sergeant'], true)) {
                        if (!($role === 'admin' && $editingExistingDiffCert)) {
                            $fail('Дифференцированный зачёт может назначить только преподаватель или старшина.');
                        }
                    }
                },
            ],
            'starts_at'       => ['required', 'date_format:Y-m-d H:i'],
            'ends_at'         => ['required', 'date_format:Y-m-d H:i', 'after:starts_at'],
            'format_type'     => ['required', Rule::in(array_keys(ExamSchedule::FORMAT_LABELS))],
            'subject_id'      => ['required', 'exists:subjects,id'],
            'group_id'        => ['required', 'exists:study_groups,id'],
            'teacher_id'      => ['required', 'exists:teachers,id'],
            'room_id'         => ['required', 'exists:rooms,id'],
            'semester'        => ['required', 'integer', 'between:1,12'],
            'is_consultation' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type'            => 'Тип испытания',
            'starts_at'       => 'Дата и время начала',
            'ends_at'         => 'Дата и время окончания',
            'format_type'     => 'Формат проведения',
            'subject_id'      => 'Предмет',
            'group_id'        => 'Группа',
            'teacher_id'      => 'Преподаватель',
            'room_id'         => 'Аудитория',
            'semester'        => 'Семестр',
            'is_consultation' => 'Консультация',
        ];
    }

    public function messages(): array
    {
        return [
            'ends_at.after' => 'Дата и время окончания должны быть позже даты и времени начала.',
        ];
    }
}
