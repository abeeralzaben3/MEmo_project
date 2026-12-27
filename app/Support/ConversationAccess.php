<?php

namespace App\Support;

use App\Models\Specialist;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class ConversationAccess
{
    public static function permits(int $child, int $parent, int $professional): bool
    {
        $specialist = Specialist::query()->where('user_id', $professional)->where('verification_status', 'approved')
            ->whereHas('user', fn (Builder $query) => $query->where('role', 'specialist')->where('status', 'active'))
            ->with('user')->first();

        return $specialist && (new SpecialistScope($specialist->user))->children()->whereKey($child)
            ->whereHas('parents', fn (Builder $query) => $query->whereKey($parent)->where('users.role', 'parent')->where('users.status', 'active'))
            ->exists();
    }

    public static function channel(User $actor, int $child, int $parent, int $professional): bool
    {
        return $actor->status === 'active'
            && (($actor->role === 'parent' && $actor->id === $parent) || ($actor->role === 'specialist' && $actor->id === $professional))
            && self::permits($child, $parent, $professional);
    }

    public static function name(int $child, int $parent, int $professional): string
    {
        return "memo.chat.{$child}.{$parent}.{$professional}";
    }
}
