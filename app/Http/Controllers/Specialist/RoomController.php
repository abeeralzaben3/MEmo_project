<?php

namespace App\Http\Controllers\Specialist;

use App\Support\LiveSession;
use App\Models\Reward;
use App\Models\Session;
use App\Models\SessionRoomState;
use App\Support\SpecialistScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoomController
{
    public function childPage(Request $request, int $session): View
    {
        $item = $this->session($request, $session);
        abort_unless($request->user()->role === 'child', 403);
        abort_unless($item->parentCanJoin(), 409);

        return view('child.room', ['session' => $item]);
    }

    public function parentPage(Request $request, int $session): View
    {
        abort_unless($request->user()?->role === 'parent', 403);
        $item = $this->session($request, $session);
        abort_unless($item->status === 'confirmed', 409, 'The session must be confirmed before you can attend.');

        return view('family.session-room', ['session' => $item]);
    }

    public function state(Request $request, int $session): JsonResponse
    {
        $item = $this->session($request, $session);
        if (!$item->parentCanJoin()) {
            return response()->json(['status' => $item->status === 'confirmed' ? 'outside_window' : $item->status, 'revision' => 0, 'board' => [], 'activity' => null, 'interaction' => (object) [], 'stars' => 0])
                ->header('Cache-Control', 'no-store');
        }
        abort_unless(\Illuminate\Support\Facades\Schema::hasTable('session_room_states'), 503, 'Shared room storage is not enabled yet.');
        $state = SessionRoomState::find($item->id);

        return response()->json($this->payload($item, $state))->header('Cache-Control', 'no-store');
    }

    public function token(Request $request, int $session): JsonResponse
    {
        $item = $this->session($request, $session);
        abort_unless($item->parentCanJoin(), 409, 'This room is closed.');
        $observer = $request->user()->role === 'parent';
        abort_if($observer && !$item->parentCanJoin(), 409, 'The session is outside its attendance window.');
        $url = config('memo.livekit.url');
        $key = config('memo.livekit.key');
        $secret = config('memo.livekit.secret');
        $validUrl = is_string($url) && (str_starts_with($url, 'wss://')
            || (app()->environment('local', 'testing') && preg_match('#^ws://(?:localhost|127\.0\.0\.1)(?::\d+)?(?:/|$)#', $url)));
        abort_unless($validUrl && filled($key) && filled($secret), 503, 'LiveKit is not configured.');

        $token = LiveSession::token([
            'sub' => LiveSession::identity($item, $request->user()->id),
            'exp' => min(time() + 120, $item->scheduled_at->copy()->addMinutes($item->duration_minutes)->timestamp),
            'video' => [
                'room' => LiveSession::room($item), 'roomJoin' => true, 'canPublish' => !$observer, 'canSubscribe' => true,
                'canPublishData' => !$observer, 'canPublishSources' => $observer ? [] : ['camera', 'microphone', 'screen_share'],
            ],
        ]);
        return response()->json(['server_url' => $url, 'participant_token' => $token,
            'participants' => [
                LiveSession::identity($item, $item->specialist->user_id) => 'Specialist',
                LiveSession::identity($item, $item->child->user_id) => 'Child',
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function end(Request $request, int $session): JsonResponse
    {
        abort_unless(in_array($request->user()?->role, ['specialist', 'child'], true), 403);
        $data = $request->user()->role === 'child' ? [] : $request->validate(['notes' => ['sometimes', 'nullable', 'string', 'max:4000']]);

        $closed = DB::transaction(function () use ($request, $session, $data) {
            $item = $this->session($request, $session, true);
            if ($item->ended_at && $request->routeIs('api.memo.room.close')) {
                return $item;
            }
            abort_unless($item->parentCanJoin(), 409, 'This session is not live.');
            $state = \App\Models\SessionRoomState::find($item->id);
            if ($state) {
                $state->update(['board' => [], 'plan_activity_id' => null, 'revision' => $state->revision + 1,
                    'interaction' => ['practice' => $state->interaction['practice'] ?? []]]);
            }
            $item->forceFill($data + ['status' => $item->attended_at ? 'completed' : 'cancelled', 'ended_at' => now(), 'ring_until' => null])->save();
            if ($item->attended_at) {
                Reward::firstOrCreate(['session_id' => $item->id], [
                    'child_id' => $item->child_id, 'type' => 'star', 'points' => 1,
                    'title' => 'Session attendance', 'title_ar' => 'حضور الجلسة', 'awarded_at' => now(),
                ]);
            }

            return $item;
        }, 3);

        if ($closed->wasChanged('status')) {
            \App\Support\LiveSession::disconnectAll($closed);
        }
        return response()->json($closed->only('id', 'child_id', 'scheduled_at', 'duration_minutes', 'status'));
    }

    public function attendance(Request $request, int $session): JsonResponse
    {
        $item = $this->session($request, $session);
        abort_unless($request->user()->role === 'specialist' && $item->parentCanJoin(), 403);
        abort_unless(\Illuminate\Support\Facades\Schema::hasColumn('sessions', 'attended_at'), 503);
        if (!$item->attended_at && LiveSession::bothPresent($item)) {
            Session::whereKey($item->id)->where('status', 'confirmed')->whereNull('attended_at')->update(['attended_at' => now()]);
            $item->refresh();
        }
        return response()->json(['attended' => (bool) $item->attended_at]);
    }

    public function update(Request $request, int $session): JsonResponse
    {
        abort_unless(in_array($request->user()?->role, ['specialist', 'child'], true), 403);
        $data = $request->validate([
            'action' => ['required', 'in:select,stroke,clear,answer,mode,stop,board,video,undo'],
            'revision' => ['required', 'integer', 'min:0'],
            'assignment_id' => ['required_if:action,select', 'integer'],
            'points' => ['required_if:action,stroke', 'array', 'min:2', 'max:100'],
            'points.*' => ['array:x,y'],
            'points.*.x' => ['required', 'numeric', 'between:0,1'],
            'points.*.y' => ['required', 'numeric', 'between:0,1'],
            'mode' => ['required_if:action,mode', 'in:demo,practice,together'],
            'tool' => ['sometimes', 'in:pen,eraser,rectangle,circle,line'],
            'color' => ['sometimes', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'size' => ['sometimes', 'integer', 'between:1,32'],
            'option' => ['required_if:action,answer', 'integer', 'min:0', 'max:7'],
        ]);
        $actor = $request->user();
        abort_if(in_array($data['action'], ['select', 'clear', 'mode', 'stop', 'board', 'video'], true) && $actor->role !== 'specialist', 403);

        return DB::transaction(function () use ($request, $session, $data) {
            $item = $this->session($request, $session, true);
            abort_unless($item->parentCanJoin(), 409, 'This room is closed.');
            abort_unless(\Illuminate\Support\Facades\Schema::hasTable('session_room_states'), 503, 'Shared room storage is not enabled yet.');
            $state = SessionRoomState::firstOrNew(['session_id' => $item->id], ['board' => [], 'interaction' => [], 'revision' => 0]);
            abort_unless($state->revision === (int) $data['revision'], 409, 'Room state changed. Retry with the latest state.');

            $interaction = $state->interaction ?? [];
            $role = $request->user()->role;
            $mode = $interaction['mode'] ?? 'together';
            if (in_array($data['action'], ['answer', 'stroke', 'undo'], true)) {
                abort_if(($mode === 'demo' && $role !== 'specialist') || ($mode === 'practice' && $role !== 'child'), 403);
            }
            switch ($data['action']) {
                case 'select':
                    $assignment = WorkspaceController::roomActivities(new SpecialistScope($request->user()), $item->child_id)
                        ->with('activity')->findOrFail($data['assignment_id']);
                    abort_unless($assignment->sharedChoice(), 422, 'Use screen sharing for this activity.');
                    if ($state->plan_activity_id != $assignment->id) {
                        $state->plan_activity_id = $assignment->id;
                        $history = $interaction['practice'] ?? [];
                        $history[$assignment->id] ??= ['attempts' => 0, 'guided' => false];
                        $interaction = ['mode' => $mode, 'started' => time(), 'practice' => $history] + $history[$assignment->id];
                    }
                    $interaction['view'] = 'activity';
                    break;
                case 'mode':
                    $interaction['mode'] = $data['mode'];
                    break;
                case 'stop':
                    $state->plan_activity_id = null;
                    $interaction = ['view' => 'video', 'practice' => $interaction['practice'] ?? []];
                    break;
                case 'board':
                case 'video':
                    $interaction['view'] = $data['action'];
                    break;
                case 'undo':
                    $board = $state->board;
                    foreach (array_reverse(array_keys($board)) as $index) {
                        if (($board[$index]['author'] ?? null) === $role) {
                            array_splice($board, $index, 1);
                            break;
                        }
                    }
                    $state->board = $board;
                    break;
                case 'stroke':
                    abort_unless(($interaction['view'] ?? null) === 'board', 409);
                    abort_if(count($state->board) >= 200, 422, 'The whiteboard is full. Ask the specialist to clear it.');
                    $state->board = [...$state->board, [
                        'author' => $role, 'tool' => $data['tool'] ?? 'pen', 'color' => $data['color'] ?? '#500071',
                        'size' => (int) ($data['size'] ?? 4), 'points' => array_map(static fn (array $point) => [
                        'x' => round((float) $point['x'], 4), 'y' => round((float) $point['y'], 4),
                    ], $data['points'])]];
                    break;
                case 'clear':
                    $state->board = [];
                    break;
                case 'answer':
                    $activity = $this->activity($item, $state);
                    abort_unless(isset($activity['choice']['options'][$data['option']]), 422, 'Choose an available answer.');
                    abort_unless(($interaction['view'] ?? 'activity') === 'activity', 409);
                    $interaction['selected_option'] = (int) $data['option'];
                    $interaction['answered_by'] = $role;
                    if ($role === 'specialist') $interaction['guided'] = true;
                    else $interaction['attempts'] = ($interaction['attempts'] ?? 0) + 1;
                    $interaction['practice'][$state->plan_activity_id] = [
                        'attempts' => $interaction['attempts'] ?? 0, 'guided' => $interaction['guided'] ?? false,
                    ];
                    if ($request->user()->role === 'child') {
                        \App\Models\PlanActivity::whereKey($state->plan_activity_id)->where('status', 'assigned')
                            ->where('assigned_to', 'child')->whereNotNull('published_at')->update(['status' => 'in_progress']);
                    }
                    break;
            }

            $state->interaction = $interaction;
            $state->revision++;
            $state->save();

            return response()->json($this->payload($item, $state));
        }, 3);
    }

    private function session(Request $request, int $id, bool $lock = false): Session
    {
        $actor = $request->user();
        abort_unless($actor?->status === 'active' && in_array($actor->role, ['specialist', 'child', 'parent'], true), 403);

        if ($actor->role === 'specialist') {
            abort_unless($actor->specialistProfile?->verification_status === 'approved', 403);
            $query = (new SpecialistScope($actor))->sessions();
        } elseif ($actor->role === 'child') {
            $child = $actor->childProfile()->firstOrFail();
            $query = Session::where('child_id', $child->id);
        } else {
            $query = Session::whereIn('child_id', $actor->children()->select('children.id')->reorder());
        }

        $item = ($lock ? $query->lockForUpdate() : $query)->findOrFail($id);
        if ($actor->role !== 'specialist') {
            $professional = $item->specialist;
            abort_unless($professional->verification_status === 'approved' && $professional->user?->role === 'specialist'
                && $professional->user->status === 'active', 403);
            (new SpecialistScope($professional->user))->links()->where('child_id', $item->child_id)->firstOrFail();
        }

        return $item;
    }

    private function payload(Session $session, ?SessionRoomState $state): array
    {
        $stars = Reward::query()->where('child_id', $session->child_id)->where('type', 'star')
            ->whereHas('activityResult', fn ($query) => $query->where('session_id', $session->id))->count();

        return [
            'attended' => (bool) $session->attended_at, 'started_at' => $session->attended_at?->timestamp,
            'status' => $session->status, 'revision' => $state?->revision ?? 0,
            'board' => $state?->board ?? [], 'activity' => $this->activity($session, $state),
            'interaction' => (object) \Illuminate\Support\Arr::except($state?->interaction ?? [], ['practice']), 'stars' => $stars,
        ];
    }

    private function activity(Session $session, ?SessionRoomState $state): ?array
    {
        if (!$state?->plan_activity_id) {
            return null;
        }

        $assignment = WorkspaceController::roomActivities(new SpecialistScope($session->specialist->user), $session->child_id)
            ->with('activity:id,title,template_key,content_json')->find($state->plan_activity_id);
        if (!$assignment?->sharedChoice()) {
            return null;
        }

        $activity = $assignment->activity;
        return ['assignment_id' => $assignment->id, 'title' => $activity->title, 'choice' => $assignment->sharedChoice(),
            'instructions' => $assignment->instructions, 'goal' => $assignment->goal->title];
    }
}
