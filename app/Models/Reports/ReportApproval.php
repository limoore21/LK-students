<?php
namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportApproval extends Model
{
    protected $table = 'report_approvals';

    protected $fillable = [
        'report_id', 'approver_id', 'approver_role', 'attempt',
        'status', 'comment', 'decided_at'
    ];

    protected $casts = [
        'attempt' => 'integer',
        'decided_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class, 'report_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}