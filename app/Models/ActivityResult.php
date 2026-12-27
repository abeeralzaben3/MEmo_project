<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityResult extends Model
{
    protected $hidden = ['notes'];

     protected $fillable = [
        'child_id',
        'activity_id',
        'plan_activity_id',
        'session_id',
        'score',
        'max_score',
        'duration_seconds',
        'attempts',
        'assistance',
        'notes',
        'completed_at',
    ];
     protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'duration_seconds' => 'integer',
            'attempts' => 'integer',
            'completed_at' => 'datetime',
        ];
    }
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function planActivity(): BelongsTo
    {
        return $this->belongsTo(PlanActivity::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }
}
