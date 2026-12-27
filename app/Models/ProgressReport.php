<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressReport extends Model
{
    protected $fillable = [
        'learning_plan_id', 'period_start', 'period_end', 'content', 'source', 'status',
        'evidence', 'report_context', 'published_at', 'reviewed_by', 'reviewed_at', 'generation_key',
    ];

    protected $hidden = ['generation_key', 'report_context'];

    protected function casts(): array
    {
        return [
            'content' => 'array', 'report_context' => 'array', 'evidence' => 'array', 'period_start' => 'date:Y-m-d',
            'period_end' => 'date:Y-m-d', 'published_at' => 'datetime', 'reviewed_at' => 'datetime',
        ];
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisibleToParent(Builder $query, int $parentId): Builder
    {
        return $query->where('status', 'published')->whereNotNull('published_at')
            ->where(fn (Builder $recipients) => $recipients->whereNull('recipient_id')->orWhere('recipient_id', $parentId));
    }
}
