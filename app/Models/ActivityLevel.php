<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLevel extends Model
{
    protected $fillable = ['difficulty', 'settings_json'];

    protected function casts(): array
    {
        return [
            'settings_json' => 'array',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }
}
