<?php
namespace App\Models\Reports;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSubmissionLog extends Model
{
    protected $table = 'report_submission_logs';
    public $timestamps = false;

    protected $fillable = [
        'report_id', 'actor_id', 'action_type',
        'old_status', 'new_status', 'comment'
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class, 'report_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}