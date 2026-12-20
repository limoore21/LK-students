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

   
// Получить текст статуса на русском языке
 
public function getStatusTextAttribute(): string
{
    return match ($this->status) {
        'sent' => 'Отправлен',
        'pending_approval' => 'На согласовании',
        'pending_head_approval' => 'На согласовании у зав. отделением',
        'returned' => 'Возвращён на доработку',
        'needs_clarification' => 'Требуется уточнение',
        'approved' => 'Одобрено',
        'rejected' => 'Отклонено',
        default => $this->status,
    };
}


//  Получить CSS-класс для бейджа статуса

public function getStatusBadgeClassAttribute(): string
{
    return match ($this->status) {
        'pending_approval', 'pending_head_approval' => 'bg-blue-50 text-blue-900 border-blue-200',
        'needs_clarification' => 'bg-yellow-50 text-yellow-900 border-yellow-200',
        'returned' => 'bg-orange-50 text-orange-900 border-orange-200',
        'approved' => 'bg-green-50 text-green-900 border-green-200',
        'rejected' => 'bg-red-50 text-red-900 border-red-200',
        default => 'bg-gray-50 text-gray-900 border-gray-200',
    };
}
}