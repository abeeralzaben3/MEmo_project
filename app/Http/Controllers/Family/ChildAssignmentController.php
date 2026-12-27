<?php

namespace App\Http\Controllers\Family;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PlanActivity;
use App\Models\ActivityResult;
use App\Models\Child;
use App\Models\ChildSpecialist;
use App\Models\Reward;
use App\Models\Session;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class ChildAssignmentController extends Controller
{
    public function home(Request $request): \Illuminate\Http\Response
    {
        $child = $this->authorizedChild($request);
        $familyMode = $request->user()->role === 'parent';
        $today = CarbonImmutable::today(Session::DISPLAY_TIMEZONE);
        $weekStart = $today->startOfWeek(CarbonInterface::MONDAY);
        $week = collect(range(0, 6))->map(fn (int $day) => $weekStart->addDays($day));
        $planner = $this->plannerData($child, $today);
        $daily = $planner['activities']->count();
        $scheduledCompleted = $planner['activities']->where('status', 'completed')->count();
        $completed = $child ? $this->completedOn($this->publishedQuery($child), $today)->count() : 0;
        $stars = 0;
        $liveSession = $nextSession = null;
        $achievements = collect();
        if ($child) {
            $rewards = Reward::where('child_id', $child->id);
            $stars = (clone $rewards)->where('type', 'star')->count();
            $achievements = $rewards->latest('awarded_at')->latest('id')->limit(5)->get();
            $links = ChildSpecialist::where('child_id', $child->id)->where('status', 'active')->whereNull('ended_at')
                ->whereHas('specialist', fn (Builder $query) => $query->directoryVisible());
            $sessions = Session::where('child_id', $child->id)->where('status', 'confirmed')
                ->whereIn('specialist_id', $links->select('specialist_id'))->with('specialist.user:id,full_name');
            $nextSession = (clone $sessions)->scheduled()->where('scheduled_at', '>=', now())->oldest('scheduled_at')->first();
            if ($familyMode) {
                $liveSession = (clone $sessions)->where('scheduled_at', '<=', now())->latest('scheduled_at')->lazy()
                    ->first(fn (Session $session) => $session->parentCanJoin());
            } else {
                $liveSession = (clone $sessions)->scheduled()->where('scheduled_at', '<=', now())->latest('scheduled_at')->lazy()
                    ->first(fn (Session $session) => $session->parentCanJoin());
            }
        }

        return response()->view('child.home', compact('child', 'familyMode', 'today', 'week', 'planner', 'daily', 'completed', 'scheduledCompleted', 'stars', 'liveSession', 'nextSession', 'achievements'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function chat(Request $request, \App\Services\MemoChat $chat): JsonResponse
    {
        $child = $this->authorizedChild($request);
        abort_unless($child, 403);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:450'],
            'page' => ['required', 'in:home,tasks,learning,sessions,progress'],
            'history' => ['array', 'max:3'],
            'history.*' => ['array:question,reply'],
            'history.*.question' => ['required', 'string', 'max:450'],
            'history.*.reply' => ['required', 'string', 'max:360'],
        ]);

        $reply = $chat->reply($data);
        if (!$reply) {
            return response()->json(['error' => 'offline'], 503);
        }

        return response()->json(['reply' => $reply, 'audio' => $chat->voice($reply)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function planner(Request $request): JsonResponse
    {
        $child = $this->authorizedChild($request);
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $date = CarbonImmutable::parse($data['date'], Session::DISPLAY_TIMEZONE);

        return response()->json(['html' => view('child.daily-activities', $this->plannerData($child, $date))->render()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function notifications(Request $request): JsonResponse
    {
        $child = $this->authorizedChild($request);
        $notifications = $child?->user->memoNotifications();

        return response()->json([
            'unread_count' => $notifications ? (clone $notifications)->where('is_read', false)->count() : 0,
            'notifications' => $notifications ? $notifications->latest('id')->limit(12)->get(['id', 'title', 'message', 'is_read']) : [],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function readNotification(Request $request, int $notification): JsonResponse
    {
        $child = $this->authorizedChild($request);
        abort_unless($child, 404);
        $child->user->memoNotifications()->findOrFail($notification)->update(['is_read' => true]);

        return $this->notifications($request);
    }

    private function authorizedChild(Request $request): ?Child
    {
        $user = $request->user();
        abort_unless($user?->status === 'active' && in_array($user->role, ['child', 'parent'], true), 403);

        if ($user->role === 'child') {
            return $user->childProfile()->firstOrFail();
        }

        return $request->filled('child') ? $user->children()->findOrFail($request->integer('child'))
            : $user->children()->orderBy('children.id')->first();
    }

    private function plannerData(?Child $child, CarbonImmutable $date): array
    {
        $activities = $child ? $this->publishedQuery($child)->with('activityLevel.activity.learningDomain', 'goal')
            ->whereDate('due_date', $date->toDateString())
            ->orderByRaw("CASE WHEN status IN ('assigned', 'in_progress') THEN 0 ELSE 1 END")
            ->orderBy('id')->get()->map($this->taskDetails(...))
            ->filter(fn (array $task) => $task['activity'] || $task['external_activity'])->values() : collect();

        return compact('activities', 'date');
    }

    public function index(Request $request, int $child): JsonResponse
    {
        $parent = $request->user();

        abort_unless(
            $parent->role === 'parent' && $parent->status === 'active',
            403
        );

        $childProfile = $parent->children()
            ->whereKey($child)
            ->firstOrFail();

        return response()->json($this->publishedFor($childProfile));
    }

    public function own(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'child' && $user->status === 'active', 403);

        return response()->json($this->publishedFor($user->childProfile()->firstOrFail()));
    }

    public function tasks(Request $request): \Illuminate\View\View
    {
        $child = $this->authorizedChild($request);
        $familyMode = $request->user()->role === 'parent';
        $completedToday = $request->boolean('completed_today');
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = CarbonImmutable::parse($data['date'] ?? 'today', Session::DISPLAY_TIMEZONE);
        $week = $this->calendarWeek($date);
        $activities = $completedToday && $child
            ? $this->completedOn($this->publishedQuery($child)->with('activityLevel.activity.learningDomain', 'goal'), $date)
                ->orderBy('id')->get()->map($this->taskDetails(...))
                ->filter(fn (array $task) => $task['activity'] || $task['external_activity'])->values()
            : $this->plannerData($child, $date)['activities'];
        $stars = $child ? Reward::where('child_id', $child->id)->where('type', 'star')->count() : 0;

        return view('child.tasks', compact('activities', 'child', 'familyMode', 'completedToday', 'date', 'week', 'stars'));
    }

    public function learning(Request $request): \Illuminate\View\View
    {
        $child = $this->authorizedChild($request);
        $familyMode = $request->user()->role === 'parent';
        $filters = $request->validate([
            'assignment' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $focus = $filters['assignment'] ?? null;
        $query = $child ? $this->publishedQuery($child)->with('goal', 'activityLevel.activity.learningDomain') : null;
        $selected = $focus !== null && $query ? (clone $query)->findOrFail($focus) : null;
        abort_if($focus !== null && !$selected, 404);

        $date = CarbonImmutable::parse($selected?->due_date?->toDateString() ?? $filters['date'] ?? 'today', Session::DISPLAY_TIMEZONE);
        $week = $this->calendarWeek($date);
        $activities = $query?->whereDate('due_date', $date->toDateString())
            ->orderByRaw("CASE WHEN status IN ('assigned', 'in_progress') THEN 0 ELSE 1 END")
            ->orderBy('id')->limit(4)->get() ?? collect();

        if ($selected && !$activities->contains('id', $selected->id)) {
            $activities = $activities->take(3)->push($selected);
        }
        $activities = $activities->map($this->taskDetails(...));

        $readerAllowed = !$familyMode && $child?->allowsScoreReader();
        return view('child.learning', compact('readerAllowed', 'activities', 'child', 'familyMode', 'focus', 'date', 'week'));
    }

    private function calendarWeek(CarbonImmutable $date): \Illuminate\Support\Collection
    {
        $start = $date->startOfWeek(CarbonInterface::MONDAY);

        return collect(range(0, 6))->map(fn (int $day) => $start->addDays($day));
    }

    public function childAccess(Request $request, int $child): RedirectResponse
    {
        $parent = $request->user();
        abort_unless($parent->role === 'parent' && $parent->status === 'active', 403);
        $profile = $parent->children()->with('user')->findOrFail($child);
        abort_unless($profile->user->role === 'child' && $profile->user->status === 'active', 403);
        $data = $request->validate([
            'handoff' => ['accepted'],
            'destination' => ['sometimes', 'in:home,sessions,room'],
            'meeting' => ['required_if:destination,room', 'integer'],
        ]);
        $destination = $data['destination'] ?? 'sessions';
        if ($destination === 'room') {
            $meeting = Session::where('child_id', $profile->id)
                ->whereIn('specialist_id', ChildSpecialist::where('child_id', $profile->id)
                    ->where('status', 'active')->whereNull('ended_at')
                    ->whereHas('specialist', fn (Builder $q) => $q->directoryVisible())
                    ->select('specialist_id'))
                ->findOrFail($data['meeting']);
            if (!$meeting->parentCanJoin()) {
                return redirect()->route('child.sessions', ['child' => $profile->id])
                    ->with('roomClosed', true);
            }
        }
        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        \Illuminate\Support\Facades\Auth::guard('web')->login($profile->user);
        return match ($destination) {
            'home' => redirect()->route('child.home'),
            'room' => redirect()->route('child.session-room', $meeting),
            default => redirect()->route('child.sessions'),
        };
    }

    public function sessions(Request $request): \Illuminate\Http\Response
    {
        $child = $this->authorizedChild($request);
        $familyMode = $request->user()->role === 'parent';
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $today = CarbonImmutable::today(Session::DISPLAY_TIMEZONE);
        $date = CarbonImmutable::parse($data['date'] ?? 'today', Session::DISPLAY_TIMEZONE);
        $week = $this->calendarWeek($date);
        $query = Session::where('child_id', $child?->id)->with('specialist.user:id,full_name');
        $linked = ChildSpecialist::where('child_id', $child?->id)->where('status', 'active')->whereNull('ended_at')
            ->whereHas('specialist', fn ($q) => $q->directoryVisible())->pluck('specialist_id');
        $next = (clone $query)->whereIn('specialist_id', $linked)->where('status', 'confirmed')
            ->oldest('scheduled_at')->lazy()
            ->first(fn ($item) => $item->scheduled_at->copy()->addMinutes($item->duration_minutes)->isFuture());
        $byDay = (clone $query)->where('scheduled_at', '>=', $week->first()->utc())
            ->where('scheduled_at', '<', $week->last()->addDay()->utc())->oldest('scheduled_at')->get()
            ->groupBy(fn ($item) => $item->scheduled_at->copy()->timezone(Session::DISPLAY_TIMEZONE)->toDateString());
        $previous = (clone $query)->whereIn('status', ['completed', 'cancelled'])->latest('scheduled_at')
            ->latest('id')->simplePaginate(10)->withQueryString();
        return response()->view('child.sessions', compact('child', 'familyMode', 'today', 'date', 'week', 'linked', 'next', 'byDay', 'previous'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function rateSession(Request $request, int $session): JsonResponse
    {
        abort_unless($request->user()->role === 'child', 403);
        $child = $this->authorizedChild($request);
        $rating = $request->validate(['rating' => ['required', 'integer', 'between:1,5']])['rating'];
        abort_unless(\Illuminate\Support\Facades\Schema::hasColumn('sessions', 'child_rating'), 503, 'Ratings are not enabled yet.');
        return DB::transaction(function () use ($child, $session, $rating) {
            $item = Session::where('child_id', $child->id)->lockForUpdate()->findOrFail($session);
            abort_unless($item->status === 'completed' && !$item->child_rating, 409, 'This session cannot be rated again.');
            $item->forceFill(['child_rating' => $rating, 'rated_at' => now()])->save();
            \App\Models\Notification::create([
                'user_id' => $item->specialist->user_id, 'type' => 'session.rated:'.$item->id,
                'title' => 'Session rated', 'message' => 'A child shared feedback on a completed session.',
            ]);
            return response()->json(['rating' => (int) $rating]);
        });
    }

    public function progress(Request $request): \Illuminate\Http\Response
    {
        $child = $this->authorizedChild($request);
        $familyMode = $request->user()->role === 'parent';
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $today = CarbonImmutable::today(Session::DISPLAY_TIMEZONE);
        $date = isset($data['date']) ? CarbonImmutable::parse($data['date'], Session::DISPLAY_TIMEZONE) : $today;
        $week = $this->calendarWeek($date);
        $days = $week->mapWithKeys(fn ($day) => [$day->toDateString() => [
            'scheduled' => 0, 'completed' => 0, 'sessions' => 0, 'results' => 0,
        ]]);
        $assignments = $sessions = $results = $sessionResults = collect();
        $achievementCount = $total = $completed = 0;

        if ($child) {
            $published = $this->publishedQuery($child)->where('status', '!=', 'skipped')->toBase();
            $total = (clone $published)->count();
            $completed = (clone $published)->where('status', 'completed')->count();
            $achievementCount = Reward::where('child_id', $child->id)->count();

            $weekStart = $week->first();
            $weekEnd = $weekStart->addWeek();
            $start = $date->startOfDay()->utc();
            $end = $date->addDay()->startOfDay()->utc();
            $scheduled = (clone $published)->whereBetween('due_date', [$weekStart->toDateString(), $week->last()->toDateString()])
                ->selectRaw('due_date, COUNT(*) AS total')->groupBy('due_date')->pluck('total', 'due_date');
            $completionTimes = (clone $published)->where('status', 'completed')
                ->where('completed_at', '>=', $weekStart->utc())->where('completed_at', '<', $weekEnd->utc())
                ->pluck('completed_at');
            $legacyResults = ActivityResult::where('child_id', $child->id)->whereNotNull('completed_at')
                ->whereIn('plan_activity_id', (clone $published)->where('status', 'completed')->whereNull('completed_at')->select('id'))
                ->selectRaw('MIN(completed_at) AS recorded_completion')->groupBy('plan_activity_id')
                ->havingRaw('MIN(completed_at) >= ? AND MIN(completed_at) < ?', [$weekStart->utc(), $weekEnd->utc()])
                ->pluck('recorded_completion');
            $completions = $completionTimes->concat($legacyResults)
                ->countBy(fn ($value) => CarbonImmutable::parse($value, 'UTC')->setTimezone(Session::DISPLAY_TIMEZONE)->toDateString());
            $weekSessions = Session::where('child_id', $child->id)->whereIn('status', ['confirmed', 'completed'])
                ->where('scheduled_at', '>=', $weekStart->utc())->where('scheduled_at', '<', $weekEnd->utc())
                ->with(['specialist.user:id,full_name', 'attendanceStar'])->orderBy('scheduled_at')->get();
            $sessionDays = $weekSessions->groupBy(fn (Session $item) => $item->scheduled_at->copy()->setTimezone(Session::DISPLAY_TIMEZONE)->toDateString());
            $sessions = $sessionDays->get($date->toDateString(), collect());
            $resultQuery = ActivityResult::where('child_id', $child->id)
                ->whereIn('plan_activity_id', (clone $published)->select('id'));
            $resultDays = (clone $resultQuery)->where('completed_at', '>=', $weekStart->utc())
                ->where('completed_at', '<', $weekEnd->utc())->pluck('completed_at')
                ->countBy(fn ($value) => $value->copy()->setTimezone(Session::DISPLAY_TIMEZONE)->toDateString());
            $days = $days->map(fn ($counts, $day) => [
                'scheduled' => (int) ($scheduled[$day] ?? 0),
                'completed' => $completions[$day] ?? 0,
                'sessions' => $sessionDays->get($day, collect())->count(),
                'results' => $resultDays[$day] ?? 0,
            ]);

            $dailyResultQuery = $resultQuery->where('completed_at', '>=', $start)->where('completed_at', '<', $end);
            $assignments = $this->publishedQuery($child)->with('goal', 'activityLevel.activity.learningDomain')
                ->where('status', '!=', 'skipped')
                ->where(fn (Builder $query) => $query->whereDate('due_date', $date->toDateString())
                    ->orWhere(fn (Builder $finished) => $finished->where('status', 'completed')
                        ->where('completed_at', '>=', $start)->where('completed_at', '<', $end))
                    ->orWhereIn('id', (clone $dailyResultQuery)->select('plan_activity_id')))
                ->orderBy('id')->get()->map($this->taskDetails(...));
            $results = $dailyResultQuery->latest('completed_at')->latest('id')
                ->get(['id', 'plan_activity_id', 'score', 'max_score', 'attempts', 'duration_seconds', 'completed_at', 'assistance', 'session_id'])
                ->unique('plan_activity_id')->keyBy('plan_activity_id');
            $sessionResults = ActivityResult::where('child_id', $child->id)->whereIn('session_id', $sessions->pluck('id'))
                ->whereIn('plan_activity_id', (clone $published)->select('id'))
                ->with(['activity:id,title', 'planActivity.goal:id,title'])
                ->get()->groupBy('session_id');
        }

        if ($request->filled('session')) {
            $request->validate(['session' => ['integer', 'min:1']]);
            abort_unless($sessions->contains(fn ($item) => $item->id === $request->integer('session') && $item->status === 'completed'), 404);
        }
        $percentage = $total ? (int) round($completed * 100 / $total) : null;
        $view = $request->header('X-Memo-Progress') === 'fragment' ? 'child.progress-content' : 'child.progress';

        return response()->view($view, compact('child', 'familyMode', 'today', 'date', 'week', 'days', 'assignments',
            'sessions', 'results', 'sessionResults', 'achievementCount', 'percentage', 'completed', 'total'))
            ->header('Cache-Control', 'private, no-store')->header('Vary', 'X-Memo-Progress');
    }

    public function startActivity(Request $request, int $assignment): RedirectResponse
    {
        $child = $this->authorizedChild($request);
        abort_unless($request->user()->role === 'child', 403);

        $url = DB::transaction(function () use ($child, $assignment) {
            $task = $this->publishedQuery($child)->lockForUpdate()->findOrFail($assignment);
            abort_unless(in_array($task->status, ['assigned', 'in_progress'], true), 409);

            $url = $task->externalActivity()['url'] ?? $task->activityLevel?->activity?->content_json['launch_url'] ?? null;
            abort_unless(\App\Support\ActivityDestination::isAllowed($url), 422, 'This activity needs an approved public HTTPS link.');

            $task->status = 'in_progress';
            $task->first_opened_at ??= now();
            $task->last_opened_at = now();
            $task->open_count++;
            $task->save();

            return $url;
        }, 3);

        $request->session()->put("game_launch.$assignment", ['child'=>$child->id, 'time'=>now()->timestamp]);
        return redirect()->away($url, 303);
    }

    public function scoreConsent(Request $request, int $child): RedirectResponse
    {
        $parent = $request->user();
        abort_unless($parent?->role === 'parent' && $parent->status === 'active', 403);
        $request->validate(['allow'=>'required|boolean']);
        $profile = $parent->children()->findOrFail($child);
        $profile->forceFill([
            'score_reader_parent_id' => $request->boolean('allow') ? $parent->id : null,
            'score_reader_allowed_at' => $request->boolean('allow') ? now() : null,
        ])->save();
        return back()->with('familyStatus', 'Game score settings saved.');
    }

    private function readerTask(Request $request, int $assignment, bool $lock = false): PlanActivity
    {
        abort_unless($request->user()?->role === 'child', 403);
        $child = $this->authorizedChild($request);
        if ($lock) $child = Child::lockForUpdate()->findOrFail($child->id);
        abort_unless($child->allowsScoreReader(), 403);
        $launch = $request->session()->get("game_launch.$assignment");
        abort_unless(($launch['child'] ?? null) === $child->id && $launch['time'] >= now()->subMinutes(30)->timestamp, 409);
        $query = $this->publishedQuery($child)->whereHas('goal.learningPlan', function (Builder $plan) use ($child) {
            $plan->whereIn('specialist_id', ChildSpecialist::where('child_id', $child->id)
                ->where('status','active')->whereNull('ended_at')->select('specialist_id'));
        });
        $task = ($lock ? $query->lockForUpdate() : $query)->findOrFail($assignment);
        abort_unless($task->status === 'in_progress' && $task->last_opened_at
            && $task->last_opened_at->timestamp <= $launch['time'], 409);
        return $task;
    }

    public function readerStatus(Request $request, int $assignment): JsonResponse
    {
        $this->readerTask($request, $assignment);
        return response()->json(['allowed'=>true])->header('Cache-Control','no-store');
    }

    public function saveGameScore(Request $request, int $assignment): JsonResponse
    {
        $numbers = $request->validate([
            'max_score'=>'required|integer|between:1,999999',
            'score'=>'required|integer|min:0|lte:max_score',
        ]);
        DB::transaction(function () use ($request, $assignment, $numbers) {
            $task = $this->readerTask($request, $assignment, true);
            abort_if($task->results()->exists(), 409);
            $task->forceFill(['status'=>'completed', 'completed_at'=>now()])->save();
            $result = $task->results()->make($numbers + [
                'child_id'=>$task->goal->learningPlan->child_id, 'activity_id'=>$task->activity_id,
                'completed_at'=>$task->completed_at, 'attempts'=>null, 'duration_seconds'=>null,
            ]);
            $result->score_source = 'tab_ocr';
            $result->save();
        }, 3);
        $request->session()->forget("game_launch.$assignment");
        return response()->json(['saved'=>true], 201);
    }

    public function finishActivity(Request $request, int $assignment): RedirectResponse
    {
        abort_unless($request->user()?->role === 'child', 403);
        $child = $this->authorizedChild($request);
        DB::transaction(function () use ($child, $assignment) {
            $task = $this->publishedQuery($child)->lockForUpdate()->findOrFail($assignment);
            if ($task->status === 'completed') return;
            abort_unless($task->status === 'in_progress' && $task->first_opened_at, 409);
            $task->child_finished_at ??= now();
            $task->save();
        }, 3);

        return back()->with('finishedTask', $assignment);
    }

    private function completedOn(Builder $query, CarbonImmutable $date): Builder
    {
        return $query->where('status', 'completed')->where('completed_at', '>=', $date->startOfDay()->utc())
            ->where('completed_at', '<', $date->addDay()->startOfDay()->utc());
    }

    private function publishedFor(Child $childProfile): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return $this->publishedQuery($childProfile)
            ->latest('published_at')->latest('id')
            ->paginate(25)->through($this->taskDetails(...));
    }

    private function publishedQuery(Child $childProfile): Builder
    {
        return PlanActivity::query()
            ->with('activityLevel.activity')
            ->whereHas('goal.learningPlan', function ($query) use ($childProfile) {
                $query->where('child_id', $childProfile->id);
            })
            ->whereIn('status', ['assigned', 'in_progress', 'completed', 'skipped'])
            ->whereNotNull('published_at')
            ->where(function ($query) {
                $query->whereHas('activityLevel.activity');
                if (\Illuminate\Support\Facades\Schema::hasColumn('plan_activities', 'external_url')) {
                    $query->orWhere(fn ($external) => $external->whereNull('activity_id')->whereNotNull('external_url'));
                }
            })
            ->where('assigned_to', 'child');
    }

    private function taskDetails(PlanActivity $assignment): array
    {
        $level = $assignment->activityLevel;
        $activity = $level?->activity;

        return [
                    'id' => $assignment->id,
                    'status' => $assignment->status,
                    'child_finished_at' => $assignment->child_finished_at,
                    'first_opened_at' => $assignment->first_opened_at,
                    'instructions' => $assignment->instructions,
                    'due_date' => $assignment->due_date?->toDateString(),
                    'published_at' => $assignment->published_at,
                    'external_activity' => $assignment->externalActivity(),
                    'goal' => $assignment->relationLoaded('goal') ? $assignment->goal?->only('title', 'description') : null,
                    'activity' => $activity ? [
                        'id' => $activity->id,
                        'title' => $activity->title,
                        'title_ar' => $activity->title_ar,
                        'domain' => $activity->relationLoaded('learningDomain') ? $activity->learningDomain?->name : null,
                        'description' => $activity->description,
                        'template_key' => $activity->template_key,
                        'content_json' => $activity->content_json,
                    ] : null,
                    'level' => $level?->only(['id', 'difficulty', 'settings_json']),
        ];
    }
}
