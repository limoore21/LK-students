<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportAttachment extends Model
{
    protected $table = 'report_attachments';

    // В таблице нет created_at/updated_at — есть только uploaded_at
    public $timestamps = false;

    protected $fillable = [
        'report_id',
        'file_name',
        'file_path',
        'file_size',
        'file_type',   
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class, 'report_id');
    }
}