<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanActivity extends Model
{
   protected $fillable = [
        'goal_id',
        'activity_id',
        'assigned_to',
        'due_date',
        'status',
    ]; 

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }
     public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

      public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

}
