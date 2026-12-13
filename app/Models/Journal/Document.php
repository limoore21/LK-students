<?php

namespace App\Models\Journal;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status_id',
        'file_path',
        'date_from',
        'date_to',
        'validation_status',
    ];

    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    /** Расширение загруженного файла в нижнем регистре */
    public function fileExtension(): string
    {
        return strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION));
    }

    /** Файл является изображением (JPG или PNG) */
    public function isImage(): bool
    {
        return in_array($this->fileExtension(), ['jpg', 'jpeg', 'png'], true);
    }

    /** Файл является PDF */
    public function isPdf(): bool
    {
        return $this->fileExtension() === 'pdf';
    }

    public function journalRecords(): HasMany
    {
        return $this->hasMany(JournalRecord::class);
    }
}