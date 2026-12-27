<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecialistLinkRequest extends Model
{
    protected $fillable = ['child_id', 'specialist_id', 'parent_id', 'status', 'reviewed_by', 'specialist_reviewed_at', 'rejection_reason', 'rejected_by_role'];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
