<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Availability extends Model
{
  protected $table = 'availability';

    protected $fillable = [
        'specialist_id',
        'day_of_week',
        'available_date',
        'start_time',
        'end_time',
        'is_available',
    ];
      protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
        ];
    }
     public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }
    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }
}
