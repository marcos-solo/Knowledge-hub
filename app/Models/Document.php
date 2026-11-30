<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'category_id',
        'uploaded_by',
        'title',
        'slug',
        'document_type',
        'visibility',
        'status',
        'abstract',
        'description',
        'language',
        'isbn',
        'doi',
        'published_at',
        'views_count',
        'downloads_count',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'metadata' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(DocumentFile::class);
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class)
            ->withPivot([
                'author_order',
                'is_corresponding',
            ])
            ->withTimestamps()
            ->orderByPivot('author_order');
    }

    public function publication(): HasOne
    {
        return $this->hasOne(Publication::class);
    }

    public function researchMetadata(): HasOne
    {
        return $this->hasOne(ResearchMetadata::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopePublic($query)
    {
        return $query->where('visibility', 'public');
    }

    public function scopeForOrganization($query, int $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }
}
