<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildSpecialist extends Model
{
     protected $fillable = [
        'child_id',
        'specialist_id',
        'assigned_at',
        'ended_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'ended_at' => 'datetime',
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
}
