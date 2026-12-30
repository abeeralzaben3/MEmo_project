<?php

namespace App\Http\Controllers\Family;

use App\Models\Child;
use App\Models\ChildSpecialist;
use App\Models\Session;
use App\Models\Specialist;
use App\Support\SpecialistScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SessionBookingController
{
    public function availability(Request $request): RedirectResponse
    {
        $scope = new SpecialistScope($request->user());
        $data = $request->validateWithBag('hours', [
            'remove' => 'sometimes|required|integer',
            'date' => 'sometimes|required|date_format:Y-m-d|after_or_equal:'.now(Session::DISPLAY_TIMEZONE)->toDateString(),
            'day' => 'required_without_all:remove,date|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start' => 'required_without:remove|date_format:H:i',
            'end' => 'required_without:remove|date_format:H:i|after:start',
        ]);
        DB::transaction(function () use ($scope, $data) {
            $specialist = Specialist::lockForUpdate()->findOrFail($scope->id);
            if (isset($data['remove'])) {
                $specialist->availability()->findOrFail($data['remove'])->update(['is_available' => false]);
                return;
            }
            $minutes = Carbon::parse($data['start'])->diffInMinutes(Carbon::parse($data['end']));
            if ($minutes < Session::BOOKING_DURATION || $minutes % Session::BOOKING_DURATION !== 0) {
                throw ValidationException::withMessages(['end' => 'Use full 30-minute slots.'])->errorBag('hours');
            }
            $date = $data['date'] ?? null;
            $day = $date ? strtolower(Carbon::parse($date)->englishDayOfWeek) : $data['day'];
            if ($specialist->availability()->where('is_available', true)->where('day_of_week', $day)
                ->when($date, fn ($q) => $q->where(fn ($q) => $q->whereNull('available_date')->orWhereDate('available_date', $date)))
                ->where('start_time', '<', $data['end'].':00')->where('end_time', '>', $data['start'].':00')->exists()) {
                throw ValidationException::withMessages(['start' => 'These hours overlap another window.'])->errorBag('hours');
            }
            $specialist->availability()->updateOrCreate([
                'day_of_week' => $day, 'available_date' => $date, 'start_time' => $data['start'].':00', 'end_time' => $data['end'].':00',
            ], ['is_available' => true]);
        }, 3);
        return back()->with('hoursSaved', true);
    }

    public function store(Request $request): RedirectResponse
    {
        $parent = $request->user();
        abort_unless($parent?->role === 'parent' && $parent->status === 'active', 403);
        $data = $request->validate([
            'child_id' => ['required', 'integer'],
            'specialist_id' => ['required', 'integer'],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i'],
        ]);
        $local = Carbon::createFromFormat('Y-m-d\TH:i', $data['scheduled_at'], Session::DISPLAY_TIMEZONE)->startOfMinute();
        $time = $local->copy()->setTimezone(config('app.timezone'));

        DB::transaction(function () use ($parent, $data, $time) {
            $child = Child::query()->lockForUpdate()->findOrFail($data['child_id']);
            $parent->children()->findOrFail($child->id);
            $specialist = Specialist::directoryVisible()->lockForUpdate()->findOrFail($data['specialist_id']);
            ChildSpecialist::where('child_id', $child->id)->where('specialist_id', $specialist->id)
                ->where('status', 'active')->whereNull('ended_at')->firstOrFail();

            $duplicate = Session::where('child_id', $child->id)->where('specialist_id', $specialist->id)
                ->where('scheduled_at', $time)->whereIn('status', ['pending', 'confirmed'])->exists();
            if ($duplicate) {
                return;
            }

            $this->validateTime($child->id, $specialist->id, $time);
            $slot = \App\Support\BookingSlots::forChild($child->id, $specialist->id)[$data['scheduled_at']] ?? null;
            if (!$slot) {
                throw ValidationException::withMessages(['scheduled_at' => 'This slot is unavailable. Choose another published time.']);
            }

            Session::create([
                'child_id' => $child->id, 'specialist_id' => $specialist->id, 'availability_id' => $slot['id'],
                'booked_by' => $parent->id, 'scheduled_at' => $time, 'duration_minutes' => Session::BOOKING_DURATION, 'status' => 'pending',
            ]);
            $specialist->user->memoNotifications()->create([
                'type' => 'session.booking.requested',
                'title' => 'New session request',
                'message' => 'A parent proposed a session time. Review it in Sessions.',
            ]);
        }, 3);

        return redirect()->route('family.conversations', ['view' => 'sessions', 'child' => $data['child_id']])
            ->with('familyStatus', 'Session request is awaiting specialist confirmation.');
    }

    public function review(Request $request, int $session): RedirectResponse
    {
        $decision = $request->validate(['decision' => ['required', 'in:confirm,decline']])['decision'];
        $scope = new SpecialistScope($request->user());
        $childId = $scope->sessions()->scheduled()->findOrFail($session)->child_id;

        DB::transaction(function () use ($scope, $session, $childId, $decision) {
            $child = Child::query()->lockForUpdate()->findOrFail($childId);
            Specialist::query()->lockForUpdate()->findOrFail($scope->id);
            $booking = $scope->sessions()->scheduled()->lockForUpdate()->findOrFail($session);
            abort_unless($booking->status === 'pending', 409, 'This session has already been reviewed.');

            if ($decision === 'confirm') {
                abort_unless($child->parents()->whereKey($booking->booked_by)->where('role', 'parent')->where('status', 'active')->exists(),
                    422, 'The requesting parent is no longer linked to this child.');
                $this->validateTime($childId, $scope->id, $booking->scheduled_at, $booking->duration_minutes);
            }

            $booking->update(['status' => $decision === 'confirm' ? 'confirmed' : 'cancelled']);
            $booking->bookedBy->memoNotifications()->create([
                'type' => 'session.booking.reviewed:'.$childId,
                'title' => $decision === 'confirm' ? 'Session confirmed' : 'Session request declined',
                'message' => 'Open Sessions to view the updated appointment.',
            ]);
        }, 3);

        return redirect()->route('specialist.dashboard', ['screen' => 'sessions'])->with('bookingStatus', 'Session request reviewed.');
    }

    private function validateTime(int $child, int $specialist, Carbon $start, int $duration = Session::BOOKING_DURATION): void
    {
        if ($start->lte(now()) || Session::hasConfirmedOverlap($child, $specialist, $start, $duration)) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose a future time that is free for both the child and specialist.']);
        }
    }
}
