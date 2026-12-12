<?php
namespace App\Models\Reports;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportNotification extends Model
{
    protected $table = 'report_notifications';
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'report_id', 'title', 'message',
        'notification_type', 'is_read'
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class, 'report_id');
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }
}