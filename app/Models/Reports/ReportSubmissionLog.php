<?php

namespace App\Models\Reports;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSubmissionLog extends Model
{
     use HasFactory;
    protected $table = 'report_submission_logs';
    
    public $timestamps = false;  // ← ДОБАВИТЬ ЭТУ СТРОКУ

    protected $fillable = [
        'report_id', 'actor_id', 'action_type',
        'old_status', 'new_status', 'comment',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}