<?php

namespace App\Models\Reports;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportApproval extends Model
{
     use HasFactory;
    protected $table = 'report_approvals';
    
    public $timestamps = false;  // ← ДОБАВИТЬ, т.к. в таблице нет created_at/updated_at

    protected $fillable = [
        'report_id', 'approver_id', 'approver_role', 'attempt', 'status', 'comment', 'decided_at',
    ];

    public function report()
    {
        return $this->belongsTo(ReportSubmission::class);
    }

    public function approver()
    {
        return $this->belongsTo(\App\Models\User::class, 'approver_id');
    }
}