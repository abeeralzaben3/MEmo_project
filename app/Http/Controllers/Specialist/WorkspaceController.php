<?php

namespace App\Http\Controllers\Specialist;

use App\Models\Activity;
use App\Models\ActivityResult;
use App\Models\LearningDomain;
use App\Models\LearningPlan;
use App\Models\ProgressReport;
use App\Models\Session;
use App\Models\SpecialistLinkRequest;
use App\Models\SpecialistProfileRequest;
use App\Models\LearningObjective;
use App\Models\SubSkill;
use App\Support\SpecialistScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Schema;

class WorkspaceController
{
    public function page(Request $request, string $screen = 'dashboard'): View|\Illuminate\Http\RedirectResponse
    {
        if ($screen === 'assignments') {
            return redirect()->route('specialist.dashboard', ['screen' => 'library']);
        }
        if ($screen === 'children' && $request->query('view') === 'reports') {
            $screen = 'reports';
        }
        $scope = new SpecialistScope($request->user());
        $data = ['screen' => $screen, 'account' => $request->user()];

        if (in_array($screen, ['dashboard', 'sessions'], true)) {
            $data['sessionChildren'] = $scope->children()
                ->whereHas('user', fn (Builder $user) => $user->where('role', 'child')->where('status', 'active'))
                ->with('user:id,full_name')->orderBy('id')->get();
        }

        switch ($screen) {
            case 'profile':
                $data['profileRequest'] = SpecialistProfileRequest::where('specialist_id', $scope->id)->latest('id')->first();
                break;
            case 'dashboard':
                $data += $this->dashboardData($scope);
                break;
            case 'children':
                $data['children'] = $scope->children()->with('user:id,full_name')->orderBy('id')->paginate(25);
                break;
            case 'link-requests':
                $filters = $request->validate([
                    'tab'=>'nullable|in:pending,awaiting_admin,approved,declined',
                    'q'=>'nullable|string|max:100', 'date'=>'nullable|date_format:Y-m-d',
                ]);
                $requests = SpecialistLinkRequest::where('specialist_id',$scope->id);
                if (filled($filters['q'] ?? null)) {
                    $match = fn ($user) => $user->where('full_name','like','%'.$filters['q'].'%');
                    $requests->where(fn ($q) => $q->whereHas('child.user',$match)->orWhereHas('parent',$match));
                }
                if (!empty($filters['date'])) {
                    $day = \Illuminate\Support\Carbon::parse($filters['date'],Session::DISPLAY_TIMEZONE);
                    $requests->where('created_at','>=',$day->copy()->timezone(config('app.timezone')))
                        ->where('created_at','<',$day->addDay()->timezone(config('app.timezone')));
                }
                $counts = (clone $requests)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total','status');
                $data['linkCounts'] = $counts;
                $data['linkTab'] = $tab = $filters['tab'] ?? collect(['pending','awaiting_admin','approved','declined'])
                    ->first(fn ($key) => $counts->get($key), 'pending');
                $data['linkRequests'] = $requests->where('status',$tab)
                    ->with('child.user:id,full_name','parent:id,full_name')->latest('created_at')->latest('id')
                    ->paginate(15)->appends(['tab'=>$tab]+$request->only(['q','date']));
                $data['activeLinks'] = $tab === 'approved' ? $scope->links()
                    ->whereIn('child_id',$data['linkRequests']->pluck('child_id'))->pluck('child_id') : collect();
                break;
            case 'reports':
                $data['reportChildren'] = $scope->children()->with('user:id,full_name')->orderBy('id')->get();
                $data['reportsAvailable'] = Schema::hasTable('progress_reports');
                $reports = $scope->reports()->with('learningPlan.child.user:id,full_name', 'recipient:id,full_name');
                $filters = $request->validate([
                    'tab'=>'nullable|in:all,drafts,published','q'=>'nullable|string|max:100',
                    'source'=>'nullable|in:manual,ai','date'=>'nullable|date_format:Y-m-d',
                ]);
                $data['reportTab'] = $tab = $filters['tab'] ?? 'all';
                $data['plans'] = LearningPlan::where('specialist_id',$scope->id)
                    ->whereIn('child_id',$data['reportChildren']->modelKeys())->orderBy('title')->get(['id','title','child_id']);
                if ($data['reportsAvailable']) {
                    $list = (clone $reports)
                        ->when(filled($filters['q'] ?? null), fn ($q) => $q->whereHas('learningPlan.child.user',
                            fn ($user) => $user->where('full_name','like','%'.$filters['q'].'%')))
                        ->when($filters['source'] ?? null, fn ($q,$type) => $q->where('source',$type))
                        ->when($filters['date'] ?? null, fn ($q,$date) => $q->where('period_start','<=',$date)->where('period_end','>=',$date));
                    $tabs = ['all'=>$list, 'drafts'=>(clone $list)->whereIn('status',['draft','pending_review']),
                        'published'=>(clone $list)->where('status','published')];
                    $data['reportCounts'] = array_map(fn ($q) => $q->count(),$tabs);
                    $data['reports'] = $tabs[$tab]->latest('updated_at')->latest('id')->paginate(15)
                        ->appends($request->only(['tab','date','source','q']));
                }
                $data['selectedReport'] = $data['reportsAvailable'] && $request->filled('report')
                    ? $reports->findOrFail($request->integer('report')) : null;
                $data['reportParents'] = $data['selectedReport']?->learningPlan->child->parents()
                    ->where('role', 'parent')->where('status', 'active')->orderBy('full_name')->get(['users.id', 'full_name']);
                break;
            case 'child':
                $data += $this->childData($scope, $request->integer('child'));
                $plans = LearningPlan::where('child_id', $data['child']->id)->where('specialist_id', $scope->id);
                $data['goalPlans'] = (clone $plans)->where('status', 'active')->orderBy('title')->get(['id', 'title']);
                $data['reportsAvailable'] = Schema::hasTable('progress_reports');
                $data['reportPlans'] = $data['reportsAvailable'] ? (clone $plans)->orderBy('title')->get(['id', 'title','child_id']) : collect();
                $data['reports'] = $data['reportsAvailable'] ? ProgressReport::whereIn('learning_plan_id', $plans->select('id'))->latest('id')->limit(25)->get() : collect();
                $planIds = $data['reportPlans']->modelKeys();
                $data['reportResults'] = $data['results']->filter(fn ($result) =>
                    $result->max_score > 0 && $result->completed_at?->lte(now())
                    && in_array($result->planActivity?->goal?->learning_plan_id, $planIds, true));
                break;
            case 'library':
                $search = $request->validate(['q'=>'nullable|string|max:100'])['q'] ?? '';
                $catalog = $this->libraryQuery($request)->addSelect('code','title_ar');
                $saved = $scope->externalActivities();
                if ($search !== '') {
                    $catalog->where(fn ($q) => $q->where('title','like',"%$search%")
                        ->orWhere('title_ar','like',"%$search%")->orWhere('code','like',"%$search%"));
                    $saved->where('title','like',"%$search%");
                }
                $entries = (clone $catalog)->toBase()->select(['id', 'title'])->selectRaw('0 as saved')->reorder();
                if (!$request->filled('domain') && !$request->filled('skill')) {
                    $entries->unionAll((clone $saved)->select('id', 'title')->selectRaw('1 as saved')->toBase());
                }
                $page = $entries->orderByDesc('saved')->orderBy('title')->orderBy('id')->paginate(24)->withQueryString();
                $rows = $page->getCollection();
                $personal = $saved->whereKey($rows->where('saved', 1)->pluck('id')->all())->get()->keyBy('id');
                $shared = $catalog->whereKey($rows->where('saved', 0)->pluck('id')->all())->get()->keyBy('id');
                $data['activities'] = $page->through(fn ($row) => $row->saved ? $personal[$row->id] : $shared[$row->id]);
                $data['linkedChildren'] = $scope->children()->with('user:id,full_name')->get()->sortBy('user.full_name');
                $data['justSaved'] = session('assignSavedId') ? $scope->externalActivities()->find(session('assignSavedId')) : null;
                $data['libraryAssignments'] = $scope->assignments()
                    ->where('assigned_to','child')
                    ->where(fn ($q) => $q->whereIn('activity_id',$shared->keys())
                        ->orWhereIn('external_activity_id',$personal->keys()))
                    ->where(fn ($q) => $q->whereNotNull('published_at')->orWhere('status','pending_review'))
                    ->with('goal.learningPlan.child.user:id,full_name')->latest('id')->get()
                    ->groupBy(fn ($task) => $task->activity_id ? 'memo-'.$task->activity_id : 'saved-'.$task->external_activity_id);
                $active = Activity::query()->where('is_active', true);
                $data['domains'] = LearningDomain::query()->whereIn('id', (clone $active)->select('learning_domain_id'))->orderBy('name')->get(['id', 'name']);
                $objectives = LearningObjective::query()->whereIn('id', $active->select('learning_objective_id'))->select('sub_skill_id');
                $data['skills'] = SubSkill::query()->whereIn('id', $objectives)->orderBy('name')->get(['id', 'name']);
                break;
            case 'sessions':
                $filters = $request->validate([
                    'tab' => 'nullable|in:requests,live,upcoming,history',
                    'q' => 'nullable|string|max:100',
                    'date' => 'nullable|date_format:Y-m-d',
                ]);
                $sessions = $scope->sessions()->with('child.user:id,full_name');
                if (filled($filters['q'] ?? null)) {
                    $sessions->whereHas('child.user', fn ($q) => $q->where('full_name', 'like', '%'.$filters['q'].'%'));
                }
                if (!empty($filters['date'])) {
                    $date = \Illuminate\Support\Carbon::parse($filters['date'], Session::DISPLAY_TIMEZONE);
                    $sessions->where('scheduled_at', '>=', $date->copy()->setTimezone(config('app.timezone')))
                        ->where('scheduled_at', '<', $date->addDay()->setTimezone(config('app.timezone')));
                }
                $now = now();
                $end = $sessions->getConnection()->getDriverName() === 'sqlite'
                    ? "datetime(scheduled_at, '+' || duration_minutes || ' minutes')"
                    : 'DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE)';
                $joinBy = $now->copy()->addMinutes(5);
                $tabs = [
                    'requests' => (clone $sessions)->scheduled()->where('status', 'pending')->where('scheduled_at', '>', $now),
                    'live' => (clone $sessions)->where('status', 'confirmed')->where('scheduled_at', '<=', $joinBy)->whereRaw("$end > ?", [$now]),
                    'upcoming' => (clone $sessions)->where('status', 'confirmed')->where('scheduled_at', '>', $joinBy),
                    'history' => (clone $sessions)->where(fn ($q) => $q->whereIn('status', ['completed', 'cancelled'])
                        ->orWhere(fn ($pending) => $pending->where('status', 'pending')->where('scheduled_at', '<=', $now))
                        ->orWhereRaw("$end <= ?", [$now])),
                ];
                $data['tab'] = $tab = $filters['tab'] ?? 'requests';
                $data['counts'] = array_map(fn ($query) => $query->count(), $tabs);
                $data['items'] = $tabs[$tab]->orderBy('scheduled_at', $tab === 'history' ? 'desc' : 'asc')
                    ->orderBy('id')->paginate(15)->withQueryString();
                $data['hours'] = \App\Models\Availability::where('specialist_id', $scope->id)
                    ->where('is_available', true)->orderBy('day_of_week')->orderBy('start_time')->get();
                break;
            case 'room':
                $data['session'] = $scope->sessions()->with('child.user:id,full_name')
                    ->findOrFail($request->integer('session'));
                $data['roomLibrary'] = $scope->assignments()->whereHas('goal.learningPlan', fn ($q) => $q->where('child_id', $data['session']->child_id))
                    ->where('assigned_to', 'child')->whereNotNull('published_at')->whereIn('status', ['assigned', 'in_progress', 'completed'])
                    ->where(fn ($q) => $q->whereHas('activity', fn ($a) => $a->where('is_active', true))->orWhereNull('activity_id'))
                    ->with(['activity.learningObjective', 'activityLevel', 'goal', 'results' => fn ($q) => $q->where('child_id', $data['session']->child_id)->latest('completed_at')])
                    ->get();
                $practice = \App\Models\SessionRoomState::find($data['session']->id)?->interaction['practice'] ?? [];
                $data['practiced'] = $data['roomLibrary']->whereIn('id', array_keys($practice));
                $data['roomActivities'] = $data['roomLibrary']->filter(fn ($task) => ($task->activity || $task->externalActivity()) && $task->status !== 'completed');
                $data['roomResults'] = ActivityResult::query()->where('session_id', $data['session']->id)
                    ->where('child_id', $data['session']->child_id)->with('activity:id,title')->latest('completed_at')->get();
                break;
            case 'messages':
                $data += ConversationController::workspace($request, $scope);
                break;
        }

        return view('specialist.index', $data);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json($user->only('id', 'full_name', 'email', 'role') + [
            'profile' => $user->specialistProfile->only('id', 'specialization', 'qualification', 'experience_years', 'bio', 'verification_status', 'approved_scope'),
        ]);
    }

    public function children(Request $request): JsonResponse
    {
        return response()->json((new SpecialistScope($request->user()))->children()
            ->with('user:id,full_name')->orderBy('id')->paginate(25)
            ->through(fn ($child) => ['id' => $child->id, 'name' => $child->user->full_name, 'age' => $child->date_of_birth->age]));
    }

    public function child(Request $request, int $child): JsonResponse
    {
        $data = $this->childData(new SpecialistScope($request->user()), $child);

        return response()->json([
            'id' => $data['child']->id,
            'name' => $data['child']->user->full_name,
            'age' => $data['child']->date_of_birth->age,
            'goals' => $data['goals']->map->only(['id', 'title', 'status', 'target_score', 'current_score']),
            'assignments' => $data['assignments']->map([AssignmentController::class, 'details']),
            'results' => $data['results']->map(fn ($result) => $result->only('score', 'max_score', 'completed_at') + ['activity' => $result->activity?->title]),
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $data = $this->dashboardData(new SpecialistScope($request->user()));
        $data['upcoming'] = $data['upcoming']->map(fn ($session) => $session->only('id', 'scheduled_at', 'duration_minutes') + ['child' => $session->child->user->full_name]);

        return response()->json($data);
    }

    public function library(Request $request): JsonResponse
    {
        return response()->json($this->libraryQuery($request)->paginate(24));
    }

    private function childData(SpecialistScope $scope, int $id): array
    {
        $child = $scope->children()->with('user:id,full_name')->findOrFail($id);
        $goals = $scope->goals()->with('learningPlan')->whereHas('learningPlan', fn (Builder $query) => $query->where('child_id', $id));
        $assignments = $this->assignmentList($scope)->whereIn('goal_id', (clone $goals)->select('id'))
            ->where('assigned_to', 'child')->whereNotNull('published_at')
            ->whereIn('status', ['assigned', 'in_progress', 'completed', 'skipped']);
        $results = ActivityResult::query()->where('child_id', $id)
            ->where(fn (Builder $query) => $query
                ->whereIn('plan_activity_id', (clone $assignments)->reorder()->select('id'))
                ->orWhereIn('session_id', $scope->sessions()->where('child_id', $id)->select('id')))
            ->with('activity.learningDomain', 'planActivity.goal', 'planActivity.activityLevel')->latest('completed_at')->latest('id')->get();

        return ['child' => $child, 'goals' => $goals->orderBy('id')->get(), 'assignments' => $assignments->get(), 'results' => $results];
    }

    private function dashboardData(SpecialistScope $scope): array
    {
        $assignments = $scope->assignments();
        $sessions = $scope->sessions()->whereIn('status', ['pending', 'confirmed'])->where('scheduled_at', '>=', now());
        $start = now()->startOfWeek()->subWeeks(5);
        $chart = [];
        for ($week = 0; $week < 6; $week++) {
            $from = $start->copy()->addWeeks($week);
            $until = $from->copy()->addWeek();
            $point = ['label' => $from->format('M j')];
            foreach (['published', 'completed'] as $event) {
                $point[$event] = (clone $assignments)->where($event.'_at', '>=', $from)->where($event.'_at', '<', $until)->count();
            }
            $chart[] = $point;
        }

        return [
            'linkedCount' => $scope->children()->count(),
            'pendingCount' => (clone $assignments)->where('status', 'pending_review')->count(),
            'completedCount' => (clone $assignments)->where('status', 'completed')->count(),
            'upcomingCount' => (clone $sessions)->count(),
            'upcoming' => $sessions->with('child.user:id,full_name')->orderBy('scheduled_at')->limit(5)->get(),
            'chart' => $chart,
        ];
    }

    private function libraryQuery(?Request $request = null): Builder
    {
        $filters = $request?->validate(['domain' => ['nullable', 'integer'], 'skill' => ['nullable', 'integer']]) ?? [];

        return Activity::query()->where('is_active', true)
            ->select('id', 'title', 'description', 'template_key', 'content_json', 'learning_domain_id', 'learning_objective_id')
            ->with(['learningDomain:id,name', 'learningObjective.subSkill:id,name', 'levels:id,activity_id,difficulty'])
            ->when($filters['domain'] ?? null, fn (Builder $query, int $id) => $query->where('learning_domain_id', $id))
            ->when($filters['skill'] ?? null, fn (Builder $query, int $id) => $query->whereHas('learningObjective', fn (Builder $objective) => $objective->where('sub_skill_id', $id)))
            ->orderBy('title')->orderBy('id');
    }

    private function assignmentList(SpecialistScope $scope): Builder
    {
        return $scope->assignments()->with(AssignmentController::RELATIONS)->latest('id');
    }

    public static function roomActivities(SpecialistScope $scope, int $child): Builder
    {
        return $scope->assignments()->whereHas('goal.learningPlan', fn (Builder $query) => $query->where('child_id', $child))
            ->where('assigned_to', 'child')->whereIn('status', ['assigned', 'in_progress'])->whereNotNull('published_at')
            ->where(fn ($q) => $q->whereHas('activity', fn ($activity) => $activity->where('is_active', true))
                ->orWhere(fn ($external) => $external->whereNull('activity_id')->whereNotNull('external_url')))
            ->with('activity:id,title,template_key,content_json');
    }
}
