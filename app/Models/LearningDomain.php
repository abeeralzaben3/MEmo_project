<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningDomain extends Model
{
    protected $fillable = [
        'name',
        'name_ar',
        'skill_type',
        'description',
        'code',
    ];

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }
}