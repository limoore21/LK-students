<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportAttachment extends Model
{
     use HasFactory;
    protected $table = 'report_attachments';
    
    protected $fillable = [
        'report_id', 'file_path', 'file_name', 'file_size',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class);
    }
}