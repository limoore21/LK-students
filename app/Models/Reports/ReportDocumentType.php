<?php
namespace App\Models\Reports;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportDocumentType extends Model
{
    protected $table = 'report_document_types';

    protected $fillable = [
        'name', 'code', 'description', 'template_path',
        'processing_time', 'is_active', 'department_id', 'is_explanatory'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_explanatory' => 'boolean',
        'processing_time' => 'integer',
    ];

    public function reports(): HasMany
    {
        return $this->hasMany(ReportSubmission::class, 'report_type_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}