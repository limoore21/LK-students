<?php

namespace App\Models;

use App\Models\EducationalProcess\JournalRecord;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'is_excused',
    ];

    protected function casts(): array
    {
        return [
            'is_excused' => 'boolean',
        ];
    }

    public function journalRecords(): HasMany
    {
        return $this->hasMany(JournalRecord::class);
    }
}
