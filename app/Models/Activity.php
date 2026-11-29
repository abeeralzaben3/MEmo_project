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
protected $fillable = [
    'learning_domain_id',
    'title',
    'title_ar',
    'description',
    'type',
    'difficulty',
    'is_active',
];

protected function casts(): array
{
    return [
        'is_active' => 'boolean',
        'content_json' => 'array',
    ];
}
}
