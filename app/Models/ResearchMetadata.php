<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResearchMetadata extends Model
{
    protected $fillable = [
        'document_id',
        'research_type',
        'institution',
        'department',
        'supervisor',
        'degree_level',
        'methodology',
        'research_objectives',
        'keywords',
        'research_year',
        'approval_status',
    ];

    protected function casts(): array
    {
        return [
            'research_year' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
