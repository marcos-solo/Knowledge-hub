<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Publication extends Model
{
    protected $fillable = [
        'document_id',
        'publisher',
        'edition',
        'volume',
        'issue',
        'publication_type',
        'publication_url',
        'license_type',
        'copyright_holder',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
