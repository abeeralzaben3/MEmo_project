<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Goal extends Model
{
   
    protected $fillable = [
        'learning_plan_id',
        'title',
        'description',
        'target_score',
        'current_score',
        'status',
        'due_date',
    ];
      protected function casts(): array
    {
        return [
            'target_score' => 'decimal:2',
            'current_score' => 'decimal:2',
            'due_date' => 'date',
        ];
    }
    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function planActivities(): HasMany
    {
        return $this->hasMany(PlanActivity::class);
    }
}
