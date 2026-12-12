<?php
namespace App\Models\Reports;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportAttachment extends Model
{
    protected $table = 'report_attachments';
    public $timestamps = false;

    protected $fillable = ['report_id', 'file_path', 'file_name', 'file_type', 'file_size'];

    protected $casts = [
        'file_size' => 'integer',
        'uploaded_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class, 'report_id');
    }
}