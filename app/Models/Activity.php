<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Activity extends Model
{
    public function learningDomain(): BelongsTo
{
    return $this->belongsTo(LearningDomain::class);
}
}
