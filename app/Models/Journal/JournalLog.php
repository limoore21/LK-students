<?php

namespace App\Models\Journal;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class JournalLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

        protected $fillable = [
        'user_id',
        'record_id',
        'action',
        'old_status',
        'new_status',
        'group_id',
        'cadet_name',
        'record_date',
        'lesson_number',
    ];

    protected function casts(): array
    {
        return [
            'group_id' => 'integer',
            'record_date' => 'date',
            'lesson_number' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Снимок отметки: группа, курсант, дата и пара сохраняются в самой записи,
        // поэтому аудит остаётся понятным, даже если отметку удалили
        static::creating(function (JournalLog $log): void {
            if ($log->record_id === null) {
                return;
            }

            $record = JournalRecord::query()->find($log->record_id);

            if ($record === null) {
                return;
            }

            $log->group_id ??= $record->group_id;
            $log->cadet_name ??= $record->user?->name;
            $log->record_date ??= $record->date;
            $log->lesson_number ??= $record->lesson_number;
        });

        // Журнал изменений только пополняется: править и удалять записи нельзя
        static::updating(function (): void {
            throw new LogicException('Журнал изменений нельзя редактировать.');
        });

        static::deleting(function (): void {
            throw new LogicException('Журнал изменений нельзя удалять.');
        });
    }

    /**
     * Что произошло с отметкой — текст для истории изменений.
     * Этим же текстом заполняется ответ на сохранение отметки без перезагрузки.
     */
    public function actionText(): string
    {
        return match ($this->action) {
            'created' => 'Добавлено: '.($this->new_status ?? '—'),
            'updated' => ($this->old_status ?? '—').' → '.($this->new_status ?? '—'),
            'deleted' => ($this->old_status ?? '—').' → Присутствует',
            default => (string) $this->action,
        };
    }

    public function journalRecord(): BelongsTo
    {
        return $this->belongsTo(JournalRecord::class, 'record_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}