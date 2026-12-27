<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reward extends Model
{
    protected $fillable = [
        'child_id',
        'assessment_id',
        'session_id',
        'activity_result_id',
        'type',
        'title',
        'title_ar',
        'points',
        'awarded_at',
    ];
    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'awarded_at' => 'datetime',
        ];
    }
     public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function activityResult(): BelongsTo
    {
        return $this->belongsTo(ActivityResult::class);
    }  
}
