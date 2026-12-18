<?php

namespace App\Http\Requests\ExamSchedule;

use App\Models\ExamSchedule\ExamSchedule;
use App\Models\Teacher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'dispatcher', 'teacher'], true);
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
            $merge['type']            = 'exam';
            $merge['is_consultation'] = true;
            if ($teacher) {
                $merge['teacher_id'] = $teacher->id;
            }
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
                        $fail('Преподаватель может добавлять только консультацию.');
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

            $role = auth()->user()?->role;

            // Преподаватель — только в своей группе (если у него уже есть группы)
            if ($role === 'teacher') {
                $teacher = Teacher::where('user_id', auth()->id())->first();
                if ($teacher) {
                    $teacherGroupIds = ExamSchedule::where('teacher_id', $teacher->id)
                        ->pluck('group_id')
                        ->unique()
                        ->map(fn ($id) => (int) $id)
                        ->all();

                    if (!empty($teacherGroupIds)
                        && !in_array((int) $this->input('group_id'), $teacherGroupIds, true)
                    ) {
                        $validator->errors()->add(
                            'group_id',
                            'Преподаватель может добавлять консультацию только в своей группе.'
                        );
                    }
                }
            }

            $roomId   = $this->input('room_id');
            $startsAt = $this->input('starts_at');
            $endsAt   = $this->input('ends_at');

            if (!$roomId || !$startsAt || !$endsAt) {
                return;
            }

            $conflict = ExamSchedule::where('room_id', $roomId)
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->exists();

            if ($conflict) {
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
