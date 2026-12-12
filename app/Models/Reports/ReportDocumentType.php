<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportDocumentType extends Model
{
    protected $table = 'report_document_types';
    
    protected $fillable = [
        'name', 'code', 'is_explanatory',
    ];

    protected $casts = [
        'is_explanatory' => 'boolean',
    ];

    public function submissions(): HasMany
    {
        return $this->hasMany(ReportSubmission::class, 'report_type_id');
    }
}