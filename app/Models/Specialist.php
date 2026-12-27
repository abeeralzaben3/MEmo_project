<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialist extends Model
{
    protected $fillable = [
        'specialization',
        'qualification',
        'experience_years',
        'bio',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function availability(): HasMany
    {
        return $this->hasMany(Availability::class);
    }

    public function scopeDirectoryVisible(Builder $query): Builder
    {
        return $query->where('verification_status', 'approved')->whereHas('user', fn (Builder $user) =>
            $user->where('role', 'specialist')->where('status', 'active'));
    }
}
