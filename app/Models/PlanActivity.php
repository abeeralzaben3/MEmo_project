<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanActivity extends Model
{
    protected $fillable = [
        'goal_id',
        'activity_id',
        'external_activity_id',
        'external_title',
        'external_type',
        'external_url',
        'external_details',
        'activity_level_id',
        'assigned_to',
        'instructions',
        'due_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'external_details' => 'array',
            'due_date' => 'date',
            'published_at' => 'datetime',
            'completed_at' => 'datetime',
            'first_opened_at' => 'datetime',
            'last_opened_at' => 'datetime',
            'child_finished_at' => 'datetime',
        ];
    }

    public function externalActivity(): ?array
    {
        if ($this->activity_id !== null || !$this->external_title || !$this->external_type || !str_starts_with(strtolower($this->external_url ?? ''), 'https://')) {
            return null;
        }

        return ['title' => $this->external_title, 'type' => $this->external_type, 'url' => $this->external_url] + ($this->external_details ?? []);
    }

    public function results(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ActivityResult::class);
    }

    public function sharedChoice(): ?array
    {
        $content = $this->activity?->content_json;
        $options = $content['options'] ?? null;
        if ($this->activity?->template_key !== 'choice' || !is_string($content['question'] ?? null)
            || !is_array($options) || !array_is_list($options) || count($options) < 2 || count($options) > 8
            || count(array_filter($options, 'is_string')) !== count($options)) {
            return null;
        }
        return ['question' => $content['question'], 'options' => $options];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function activityLevel(): BelongsTo
    {
        return $this->belongsTo(ActivityLevel::class);
    }
}