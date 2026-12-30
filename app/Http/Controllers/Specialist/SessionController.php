<?php

namespace App\Http\Controllers\Specialist;

use App\Models\ActivityResult;
use App\Models\Child;
use App\Models\ChildSpecialist;
use App\Models\Reward;
use App\Models\Session;
use App\Models\Specialist;
use App\Support\SpecialistScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SessionController
{
    public function start(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('startSession', ['child_id' => ['required', 'integer']]);
        $scope = new SpecialistScope($request->user());

        $session = DB::transaction(function () use ($request, $data, $scope) {
            Child::query()->lockForUpdate()->findOrFail($data['child_id']);
            Specialist::query()->lockForUpdate()->findOrFail($scope->id);
            $link = $scope->links()->where('child_id', $data['child_id'])->lockForUpdate()->firstOrFail();
            $scope->children()->whereHas('user', fn (Builder $user) => $user->where('role', 'child')->where('status', 'active'))
                ->findOrFail($link->child_id);
            $now = now();
            $session = $scope->sessions()->where('child_id', $link->child_id)->instant()
                ->where('status', 'confirmed')->where('scheduled_at', '>', $now->copy()->subMinutes(Session::INSTANT_DURATION))
                ->latest('id')->lockForUpdate()->first();
            $ringUntil = $now->copy()->addMinutes(2);

            if ($session) {
                $session->update(['ring_until' => $ringUntil]);

                return $session;
            }

            if (Session::hasConfirmedOverlap($link->child_id, $scope->id, $now, Session::INSTANT_DURATION)) {
                throw ValidationException::withMessages(['child_id' => 'A confirmed session overlaps this time. Open it from Sessions or choose another time.'])
                    ->errorBag('startSession');
            }

            return Session::create([
                'specialist_id' => $scope->id,
                'child_id' => $link->child_id,
                'booked_by' => $request->user()->id,
                'scheduled_at' => $now,
                'duration_minutes' => Session::INSTANT_DURATION,
                'status' => 'confirmed',
                'ring_until' => $ringUntil,
            ]);
        }, 3);

        return redirect()->route('specialist.dashboard', ['screen' => 'room', 'session' => $session->id])
            ->with('sessionInviteSent', true);
    }

    public function incoming(Request $request): JsonResponse
    {
        $session = $this->incomingCalls($request)->with('specialist.user:id,full_name')->orderByDesc('ring_until')->latest('id')->first();

        return response()->json(['call' => $session ? [
            'id' => $session->id,
            'caller' => $session->specialist->user->full_name,
            'expires_at' => $session->ring_until->getTimestamp(),
            'accept_url' => route('child.sessions.accept', $session->id),
        ] : null])->header('Cache-Control', 'no-store');
    }

    public function accept(Request $request, int $session): RedirectResponse
    {
        $accepted = $this->incomingCalls($request)->whereKey($session)->update(['ring_until' => null]);
        if (!$accepted) {
            return redirect()->route('child.tasks')->with('sessionInviteExpired', true);
        }

        return redirect()->route('child.session-room', $session);
    }

    private function incomingCalls(Request $request): Builder
    {
        $user = $request->user();
        abort_unless($user?->role === 'child' && $user->status === 'active', 403);
        $child = $user->childProfile()->firstOrFail();

        return Session::query()->where('child_id', $child->id)->where('status', 'confirmed')
            ->where('ring_until', '>', now())
            ->whereExists(ChildSpecialist::query()->selectRaw('1')->where('child_id', $child->id)
                ->whereColumn('child_specialists.specialist_id', 'sessions.specialist_id')
                ->where('status', 'active')->whereNull('ended_at')->toBase())
            ->whereHas('specialist', fn (Builder $specialist) => $specialist->where('verification_status', 'approved')
                ->whereHas('user', fn (Builder $account) => $account->where('role', 'specialist')->where('status', 'active')));
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json((new SpecialistScope($request->user()))->sessions()
            ->with('child.user:id,full_name')->latest('scheduled_at')->paginate(25)
            ->through(fn (Session $session) => $this->summary($session) + ['child' => $session->child->user->full_name]));
    }

    public function show(Request $request, int $session): JsonResponse
    {
        $item = (new SpecialistScope($request->user()))->sessions()->findOrFail($session);

        return response()->json($this->summary($item) + ['notes' => $item->notes]);
    }

    public function childRoom(Request $request, int $session): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'child' && $user->status === 'active', 403);
        $child = $user->childProfile()->firstOrFail();
        $item = Session::query()->where('child_id', $child->id)->where('status', 'confirmed')->findOrFail($session);

        (new SpecialistScope($item->specialist->user))->links()->where('child_id', $child->id)->firstOrFail();
        abort_unless($item->specialist->verification_status === 'approved' && $item->specialist->user->status === 'active'
            && $item->specialist->user->role === 'specialist', 403);

        return response()->json($this->summary($item));
    }

    public function notes(Request $request, int $session): JsonResponse
    {
        $data = $request->validate(['notes' => ['present', 'nullable', 'string', 'max:4000']]);

        return DB::transaction(function () use ($request, $session, $data) {
            $item = $this->lockConfirmed($request, $session);
            $item->update(['notes' => $data['notes']]);

            return response()->json(['notes' => $item->notes]);
        }, 3);
    }

    public function result(Request $request, int $session): JsonResponse
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'],
            'assistance' => ['required', 'in:independent,verbal_support,direct_support'],
            'observed' => ['accepted'],
            'observations' => ['nullable', 'string', 'max:1500'],
            'practice' => ['nullable', 'in:independent,guided,none'],
            'score' => ['required', 'numeric', 'min:0', 'max:999999.99', 'lte:max_score'],
            'max_score' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'duration_seconds' => ['required', 'integer', 'between:0,86400'],
            'attempts' => ['required', 'integer', 'between:1,1000'],
        ]);

        return DB::transaction(function () use ($request, $session, $data) {
            $room = $this->lockConfirmed($request, $session);
            $recorded = ActivityResult::where('session_id', $room->id)->where('child_id', $room->child_id)
                ->where('plan_activity_id', $data['assignment_id'])
                ->whereHas('planActivity', fn ($task) => $task->where('status', 'completed'))->first();
            if ($recorded) {
                return response()->json($recorded->only('id', 'score', 'max_score', 'completed_at', 'assistance'));
            }
            $assignment = WorkspaceController::roomActivities(new SpecialistScope($request->user()), $room->child_id)
                ->lockForUpdate()->findOrFail($data['assignment_id']);
            abort_unless($room->parentCanJoin() && $room->attended_at, 409, 'Both participants must join before recording results.');
            $state = \App\Models\SessionRoomState::find($room->id);
            abort_unless($assignment->activity || $assignment->externalActivity(), 422);
            if ($assignment->sharedChoice()) {
                abort_unless($state?->plan_activity_id == $assignment->id && ($state->interaction['answered_by'] ?? null) === 'child',
                    409, 'Wait for a child response in this activity.');
                if ($state->interaction['guided'] ?? false) $data['assistance'] = 'direct_support';
                abort_if(($state->interaction['mode'] ?? '') === 'demo', 409, 'Demonstrations cannot be scored.');
                $data['attempts'] = $state->interaction['attempts'];
                $data['duration_seconds'] = max(0, time() - ($state->interaction['started'] ?? time()));
            }
            $result = ActivityResult::query()->create([
                'session_id' => $room->id, 'child_id' => $room->child_id, 'plan_activity_id' => $assignment->id,
                'assistance' => $data['assistance'],
                'notes' => trim(($data['observations'] ?? '').(isset($data['practice']) && $data['practice'] !== 'none'
                    ? "\nPractice: ".$data['practice'] : '')) ?: null,
                'activity_id' => $assignment->activity_id, 'score' => $data['score'], 'max_score' => $data['max_score'],
                'duration_seconds' => $data['duration_seconds'], 'attempts' => $data['attempts'], 'completed_at' => now(),
            ]);

            if ($assignment->status !== 'completed' && $assignment->assigned_to === 'child' && $assignment->published_at) {
                $assignment->forceFill(['status' => 'completed', 'completed_at' => $result->completed_at])->save();
            }
            if ($state?->plan_activity_id == $assignment->id) {
                $state->update(['plan_activity_id' => null, 'interaction' => ['view' => 'video', 'practice' => $state->interaction['practice'] ?? []], 'revision' => $state->revision + 1]);
            }
            return response()->json($result->only('id', 'score', 'max_score', 'completed_at', 'assistance') + [
                'star_url' => route('api.specialist.sessions.star', ['session' => $room->id, 'result' => $result->id]),
            ]);
        }, 3);
    }

    public function star(Request $request, int $session, int $result): JsonResponse
    {
        return DB::transaction(function () use ($request, $session, $result) {
            $room = $this->lockConfirmed($request, $session);
            $activityResult = ActivityResult::query()->where('session_id', $room->id)
                ->where('child_id', $room->child_id)->findOrFail($result);
            $reward = Reward::query()->firstOrCreate([
                'child_id' => $room->child_id, 'activity_result_id' => $activityResult->id, 'type' => 'star',
            ], [
                'title' => 'Session Star', 'title_ar' => 'نجمة الجلسة', 'points' => 1, 'awarded_at' => now(),
            ]);

            return response()->json($reward->only('id', 'type', 'points'), $reward->wasRecentlyCreated ? 201 : 200);
        }, 3);
    }

    public function feedback(Request $request, int $session): RedirectResponse
    {
        $data = $request->validate(['shared_feedback' => ['required', 'string', 'max:2000']]);
        $item = (new SpecialistScope($request->user()))->sessions()->where('status', 'completed')->findOrFail($session);
        abort_unless(\Illuminate\Support\Facades\Schema::hasColumn('sessions', 'shared_feedback'), 503);
        $item->forceFill($data + ['evaluated_at' => now()])->save();
        return back()->with('feedbackSaved', true);
    }

    private function lockConfirmed(Request $request, int $session): Session
    {
        $scope = new SpecialistScope($request->user());
        $item = $scope->sessions()->lockForUpdate()->findOrFail($session);
        abort_unless($item->status === 'confirmed', 409, 'Only confirmed sessions accept changes.');

        return $item;
    }

    private function summary(Session $session): array
    {
        return $session->only('id', 'child_id', 'scheduled_at', 'duration_minutes', 'status');
    }
}
