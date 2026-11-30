<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Author extends Model
{
    protected $fillable = [
        'name',
        'email',
        'orcid',
        'institution',
        'biography',
        'profile_image',
    ];

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class)
            ->withPivot([
                'author_order',
                'is_corresponding',
            ])
            ->withTimestamps()
            ->orderByPivot('author_order');
    }
}
