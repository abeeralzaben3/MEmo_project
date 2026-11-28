<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiProfile extends Model
{
    protected $fillable = [
        'child_id',
        'name',
        'character_model',
        'personality',
        'language',
        'voice_type',
        'interests_json',
    ];

     protected function casts(): array
    {
        return [
            'interests_json' => 'array',
            'is_active' => 'boolean',
        ];
    }
    
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

}
