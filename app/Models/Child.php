<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
class Child extends Model
{
    protected $fillable = [
        'date_of_birth',
        'gender',
        'skills',
    ];
   protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'total_score' => 'decimal:2',
            'skills' => 'array',
        ];
    }
     public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_child', 'child_id', 'parent_id')
            ->withTimestamps();
    }

    public function allowsScoreReader(): bool
    {
        return $this->score_reader_parent_id && $this->score_reader_allowed_at
            && $this->activeParents()->whereKey($this->score_reader_parent_id)->exists();
    }

    public function activeParents(): BelongsToMany
    {
        return $this->parents()->where('users.role', 'parent')->where('users.status', 'active');
    }
    public function aiProfile(): HasOne
{
    return $this->hasOne(AiProfile::class);
}
}
