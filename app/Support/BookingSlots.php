<?php

namespace App\Support;

use App\Models\Availability;
use App\Models\Session;
use Illuminate\Support\Carbon;

class BookingSlots
{
    // Weekly hours are local to Amman. Store appointment timestamps in app time.
    public static function forChild(int $child, int $specialist): array
    {
        $hours = Availability::where('specialist_id', $specialist)->where('is_available', true)
            ->orderBy('start_time')->get();
        $today = now(Session::DISPLAY_TIMEZONE)->startOfDay();
        $busy = Session::whereIn('status', ['confirmed', 'pending'])
            ->where(fn ($q) => $q->where('child_id', $child)->orWhere('specialist_id', $specialist))
            ->where('scheduled_at', '<', $today->copy()->addDays(28)->setTimezone(config('app.timezone')))
            ->get(['scheduled_at','duration_minutes','status'])
            ->filter(fn ($item) => $item->scheduled_at->copy()->addMinutes($item->duration_minutes)->isFuture()
                && ($item->status === 'confirmed' || $item->scheduled_at->isFuture()));
        $slots = [];
        for ($i = 0; $i < 28; $i++) {
            $day = $today->copy()->addDays($i);
            foreach ($hours->filter(fn ($window) => $window->available_date
                ? $window->available_date === $day->toDateString()
                : $window->day_of_week === strtolower($day->englishDayOfWeek)) as $window) {
                $start = $day->copy()->setTimeFromTimeString($window->start_time);
                $limit = $day->copy()->setTimeFromTimeString($window->end_time);
                while (($end = $start->copy()->addMinutes(Session::BOOKING_DURATION))->lte($limit)) {
                    if ($start->isFuture() && !$busy->contains(fn ($item) =>
                        $item->scheduled_at->lt($end) && $item->scheduled_at->copy()->addMinutes($item->duration_minutes)->gt($start))) {
                        $slots[$start->format('Y-m-d\TH:i')] = [
                            'id' => $window->id, 'day' => $start->format('D, M j, Y'),
                            'label' => $start->format('g:i A').' – '.$end->format('g:i A'),
                        ];
                    }
                    $start = $end;
                }
            }
        }
        return $slots;
    }
}
