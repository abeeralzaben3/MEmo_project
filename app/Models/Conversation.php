<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Conversation extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'ai_profile_id',
        'conversation_uuid',
        'sender',
        'message_content',
        'message_type',
        'activity_id',
        'activity_result_id',
    ];
    public function aiProfile(): BelongsTo
    {
        return $this->belongsTo(AiProfile::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function activityResult(): BelongsTo
    {
        return $this->belongsTo(ActivityResult::class);
    }
}
