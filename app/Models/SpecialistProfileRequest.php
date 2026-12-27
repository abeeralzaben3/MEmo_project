<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecialistProfileRequest extends Model
{
    public const FIELDS = [
        'specialization' => 'Specialization',
        'qualification' => 'Qualification',
        'experience_years' => 'Years of experience',
        'bio' => 'Bio',
    ];

    protected $fillable = ['specialist_id', 'proposed_changes', 'supporting_note'];

    protected function casts(): array
    {
        return ['proposed_changes' => 'array', 'reviewed_at' => 'datetime'];
    }

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }
}
