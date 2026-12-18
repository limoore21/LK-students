<?php
namespace App\Models\Reports;

use App\Models\User; 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReportSubmission extends Model
{
     use HasFactory;
    protected $table = 'report_submissions';

    protected $fillable = [
        'registration_number', 'user_id', 'report_type_id', 'current_attempt',
        'status', 'subject', 'body', 'desired_date', 'addressee_type', 'comment'
    ];

    protected $casts = [
        'desired_date' => 'date',
        'current_attempt' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reportType(): BelongsTo
    {
        return $this->belongsTo(ReportDocumentType::class, 'report_type_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReportAttachment::class, 'report_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ReportApproval::class, 'report_id');
    }

    public function resolution(): HasOne
    {
        return $this->hasOne(ReportResolution::class, 'report_id')
            ->whereColumn('report_resolutions.attempt', 'report_submissions.current_attempt');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ReportSubmissionLog::class, 'report_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ReportNotification::class, 'report_id');
    }

    public function currentApprovals(): HasMany
    {
        return $this->hasMany(ReportApproval::class, 'report_id')
            ->whereColumn('report_approvals.attempt', 'report_submissions.current_attempt');
    }
}