<?php

namespace App\Http\Requests\ExamSchedule;

use App\Models\ExamSchedule\ExamSchedule;
use App\Models\Teacher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExamScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        if (in_array($user->role, ['admin', 'dispatcher'], true)) {
            return true;
        }

        if ($user->role !== 'teacher') {
            return false;
        }

        $schedule = $this->route('schedule');

        if (!$schedule instanceof ExamSchedule) {
            return false;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        if (!$teacher) {
            return false;
        }

        return (int) $schedule->teacher_id === (int) $teacher->id;
    }

    protected function prepareForValidation(): void
    {
        $merge = [
            'starts_at'       => $this->normalizeDate($this->starts_at),
            'ends_at'         => $this->normalizeDate($this->ends_at),
            'is_consultation' => $this->boolean('is_consultation'),
        ];

        if (auth()->check() && auth()->user()->role === 'teacher') {
            $teacher = Teacher::where('user_id', auth()->id())->first();
            if ($teacher) {
                $merge['teacher_id'] = $teacher->id;
            }
            $merge['type'] = 'exam';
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
        } catch (\Throwable) {
            return $value;
        }
    }

    public function rules(): array
    {
        $role = auth()->user()?->role;

        return [
            'type' => [
                'required',
                Rule::in(array_keys(ExamSchedule::TYPE_LABELS)),
                function ($attribute, $value, $fail) use ($role) {
                    if ($role === 'teacher' && $value !== 'exam') {
                        $fail('Преподаватель не может использовать тип «Диф. зачёт».');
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
            'semester'        => ['required', 'integer', 'between:1,10'],
            'is_consultation' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $roomId   = $this->input('room_id');
            $startsAt = $this->input('starts_at');
            $endsAt   = $this->input('ends_at');
            $current  = $this->route('schedule');

            if (!$roomId || !$startsAt || !$endsAt) {
                return;
            }

            $query = ExamSchedule::where('room_id', $roomId)
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt);

            if ($current instanceof ExamSchedule) {
                $query->where('id', '!=', $current->id);
            }

            if ($query->exists()) {
                $validator->errors()->add(
                    'room_id',
                    'В выбранной аудитории уже есть запись на это время.'
                );
            }
        });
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
