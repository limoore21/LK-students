<?php

namespace App\Models\Documents;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    protected $fillable = [
        'name',
        'description',
        'processing_time',
    ];

    public function requests(): HasMany
    {
        return $this->hasMany(Request::class, 'doc_type_id');
    }
}
