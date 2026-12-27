<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningObjective extends Model
{
    protected $fillable = [
    'sub_skill_id',
    'code',
    'description',
    'description_ar',
];

    public function subSkill(): BelongsTo
    {
        return $this->belongsTo(SubSkill::class);
    }
}
