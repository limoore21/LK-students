<?php
namespace App\Models\Reports;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportResolution extends Model
{
    protected $table = 'report_resolutions';
    public $timestamps = false;

    protected $fillable = [
        'report_id', 'attempt', 'resolution_type',
        'resolution_text', 'resolution_file_path', 'resolved_by'
    ];

    protected $casts = [
        'attempt' => 'integer',
        'created_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class, 'report_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}