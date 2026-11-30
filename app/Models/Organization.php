<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'email',
        'phone',
        'website',
        'description',
        'logo',
        'status',
    ];
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class,)
            ->WithPivot(['position', 'status'])
            ->WithTimestamps();  
    }
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }
    public function AuditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }


}