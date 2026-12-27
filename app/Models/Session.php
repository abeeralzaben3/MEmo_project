<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Session extends Model
{
    public const INSTANT_DURATION = 30;
    public const BOOKING_DURATION = 30;
    public const DISPLAY_TIMEZONE = 'Asia/Amman';

    public function parentCanJoin(): bool
    {
        $now = now();

        return $this->status === 'confirmed' && $now->gte($this->scheduled_at->copy()->subMinutes(5))
            && $now->lt($this->scheduled_at->copy()->addMinutes($this->duration_minutes));
    }

    public static function hasConfirmedOverlap(int $child, int $specialist, Carbon $start, int $duration): bool
    {
        return self::where('status', 'confirmed')->where('scheduled_at', '<', $start->copy()->addMinutes($duration))
            ->where(fn (Builder $query) => $query->where('child_id', $child)->orWhere('specialist_id', $specialist))
            ->cursor()->contains(fn (Session $item) => $item->scheduled_at->copy()->addMinutes($item->duration_minutes)->gt($start));
    }

    public function scopeInstant(Builder $query): Builder
    {
        return $query->whereNull('availability_id')->whereDoesntHave('bookedBy', fn (Builder $user) => $user->where('role', 'parent'));
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where(fn (Builder $scheduled) => $scheduled->whereNotNull('availability_id')
            ->orWhereHas('bookedBy', fn (Builder $user) => $user->where('role', 'parent')));
    }

    protected $hidden = ['notes'];

    protected $fillable = [
        'child_id',
        'specialist_id',
        'availability_id',
        'booked_by',
        'scheduled_at',
        'duration_minutes',
        'status',
        'meeting_url',
        'notes',
        'ring_until',
    ];
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'duration_minutes' => 'integer',
            'ring_until' => 'datetime',
            'attended_at' => 'datetime',
            'ended_at' => 'datetime',
            'rated_at' => 'datetime',
            'evaluated_at' => 'datetime',
            'child_rating' => 'integer',
        ];
    }
    public function attendanceStar(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Reward::class)->where('type', 'star');
    }

    public function results(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ActivityResult::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }

    public function availability(): BelongsTo
    {
        return $this->belongsTo(Availability::class);
    }

    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

}
