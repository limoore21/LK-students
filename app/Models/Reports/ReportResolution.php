<?php

namespace App\Models\Reports;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportResolution extends Model
{
    use HasFactory;

    protected $table = 'report_resolutions';

    // В таблице нет столбца updated_at — отключаем авто- timestamps
    public $timestamps = false;

    protected $fillable = [
        'report_id',
        'attempt',
        'resolution_type',
        'resolution_text',
        'resolution_file_path',
        'resolved_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}