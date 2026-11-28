<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assessment extends Model
{
     protected $fillable = [
        'child_id',
        'specialist_id',
        'learning_domain_id',
        'assessment_type',
        'total_score',
        'max_score',
        'results_json',
        'notes',
        'assessment_date',
        'status',
    ];
     protected function casts(): array
    {
        return [
            'total_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'results_json' => 'array',
            'assessment_date' => 'datetime',
        ];
    }
     public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }
    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }
     public function learningDomain(): BelongsTo
    {
        return $this->belongsTo(LearningDomain::class);
    }
}
