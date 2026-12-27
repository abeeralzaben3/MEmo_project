<?php

namespace App\Http\Controllers\Specialist;

use App\Models\ActivityLevel;
use App\Models\PlanActivity;
use App\Models\User;
use App\Support\SpecialistScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentController
{
    public function saveGoal(Request $request, int $child, ?int $goal = null): \Illuminate\Http\RedirectResponse
    {
        $fields = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:4000'],
            'target_score' => ['required', 'numeric', 'between:0.01,999999.99'],
        ]);
        $plan = $request->validate(['learning_plan_id' => ['nullable', 'integer']])['learning_plan_id'] ?? null;
        $scope = new SpecialistScope($request->user());
        DB::transaction(function () use ($scope, $child, $goal, $plan, $fields): void {
            $scope->links()->where('child_id', $child)->lockForUpdate()->firstOrFail();
            $plans = \App\Models\LearningPlan::where('child_id', $child)->where('specialist_id', $scope->id)->where('status', 'active');
            if ($goal === null) {
                $active = $plan ? $plans->lockForUpdate()->findOrFail($plan) : $plans->orderBy('id')->lockForUpdate()->first();
                $active ??= \App\Models\LearningPlan::create([
                    'child_id' => $child, 'specialist_id' => $scope->id, 'title' => 'Individual learning plan',
                    'status' => 'active', 'start_date' => now(\App\Models\Session::DISPLAY_TIMEZONE)->toDateString(),
                ]);
                $active->goals()->create($fields);
            } else {
                $scope->goals()->whereIn('learning_plan_id', $plans->select('id'))->whereIn('status', ['pending', 'in_progress'])
                    ->lockForUpdate()->findOrFail($goal)->update($fields);
            }
        }, 3);

        return redirect()->route('specialist.dashboard', ['screen' => 'child', 'child' => $child])->with('goal_saved', true);
    }

    public function score(Request $request, int $child, int $assignment): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validateWithBag('score', [
            'max_score' => 'required|numeric|decimal:0,2|between:0.01,999999.99',
            'score' => 'required|numeric|decimal:0,2|min:0|lte:max_score',
            'attempts' => 'required|integer|between:1,1000',
            'duration_seconds' => 'required|integer|between:0,86400',
            'assistance' => 'required|in:independent,verbal_support,direct_support',
            'notes' => 'nullable|string|max:1500',
        ]);
        $scope = new SpecialistScope($request->user());
        DB::transaction(function () use ($scope, $child, $assignment, $data) {
            $scope->links()->where('child_id', $child)->lockForUpdate()->firstOrFail();
            $task = $scope->assignments()->whereHas('goal.learningPlan', fn ($q) => $q->where('child_id', $child))
                ->where('assigned_to', 'child')->whereNotNull('published_at')->lockForUpdate()->findOrFail($assignment);
            abort_unless(in_array($task->status, ['in_progress', 'completed'], true), 409);
            if ($task->results()->where('child_id', $child)->exists()) return;
            $task->completed_at ??= $task->child_finished_at ?? now();
            $task->status = 'completed';
            $task->save();
            $task->results()->create($data + [
                'child_id' => $child, 'activity_id' => $task->activity_id, 'completed_at' => $task->completed_at,
            ]);
        }, 3);

        return redirect()->route('specialist.dashboard', ['screen'=>'child', 'child'=>$child, 'tab'=>'results'])
            ->with('scoreSaved', true);
    }

    public const RELATIONS = ['goal.learningPlan.child.user:id,full_name', 'activity:id,title', 'activityLevel:id,difficulty'];

    public function index(Request $request): JsonResponse
    {
        return response()->json((new SpecialistScope($request->user()))->assignments()
            ->with(self::RELATIONS)->latest('id')->paginate(25)->through(self::details(...)));
    }

    public function show(Request $request, int $assignment): JsonResponse
    {
        return response()->json(self::details((new SpecialistScope($request->user()))->assignments()
            ->with(self::RELATIONS)->findOrFail($assignment)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'source' => ['required', 'in:library,external'],
            'child_id' => ['required', 'integer'],
            'goal_id' => ['required_without:goal_title', 'missing_with:goal_title', 'integer'],
            'goal_title' => ['required_without:goal_id', 'string', 'max:150'],
            'activity_id' => ['required_if:source,library', 'missing_if:source,external', 'integer'],
            'activity_level_id' => ['required_if:source,library', 'missing_if:source,external', 'integer'],
            'external_activity_id' => ['required_if:source,external', 'missing_if:source,library', 'integer'],
            'instructions' => ['required', 'string', 'max:4000'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now(\App\Models\Session::DISPLAY_TIMEZONE)->toDateString()],
        ]);

        $scope = new SpecialistScope($request->user());
        $details = DB::transaction(function () use ($scope, $data) {
            $scope->links()->where('child_id', $data['child_id'])->lockForUpdate()->firstOrFail();
            $goals = $scope->goals()->whereIn('status', ['pending', 'in_progress'])
                ->whereHas('learningPlan', fn (Builder $query) => $query->where('child_id', $data['child_id'])->where('status', 'active'));
            if (isset($data['goal_title'])) {
                $goal = $goals->where('title', $data['goal_title'])->orderBy('id')->lockForUpdate()->first();
                if (!$goal) {
                    $plan = \App\Models\LearningPlan::where('child_id', $data['child_id'])
                        ->where('specialist_id', $scope->id)->where('status', 'active')
                        ->orderBy('id')->lockForUpdate()->first();
                    $plan ??= \App\Models\LearningPlan::create([
                        'child_id'=>$data['child_id'], 'specialist_id'=>$scope->id,
                        'title'=>'Individual learning plan', 'status'=>'active',
                        'start_date'=>now(\App\Models\Session::DISPLAY_TIMEZONE)->toDateString(),
                    ]);
                    $goal = $plan->goals()->create([
                        'title'=>$data['goal_title'], 'target_score'=>10, 'status'=>'pending',
                    ]);
                }
            } else {
                $goal = $goals->whereKey($data['goal_id'])->lockForUpdate()->first();
            }
            if (!$goal) {
                throw ValidationException::withMessages(['goal_id' => 'Choose an eligible goal for the linked child.']);
            }

            if ($data['source'] === 'external') {
                $activity = $scope->externalActivities()->findOrFail($data['external_activity_id']);

                $assignment = $goal->planActivities()->create([
                    'external_activity_id' => $activity->id,
                    'external_title' => $activity->title,
                    'external_type' => $activity->type,
                    'external_url' => $activity->url,
                    'external_details' => $activity->details,
                    'instructions' => $data['instructions'],
                    'due_date' => $data['due_date'] ?? null,
                    'assigned_to' => 'child',
                    'status' => 'pending_review',
                ]);
            } else {
                $level = ActivityLevel::query()->where('activity_id', $data['activity_id'])
                    ->whereHas('activity', fn (Builder $query) => $query->where('is_active', true))
                    ->whereKey($data['activity_level_id'])->lockForUpdate()->first();
                if (!$level) {
                    throw ValidationException::withMessages(['activity_level_id' => 'Choose a level belonging to an active activity.']);
                }

                $assignment = $goal->planActivities()->create([
                    'activity_id' => $level->activity_id,
                    'activity_level_id' => $level->id,
                    'instructions' => $data['instructions'],
                    'due_date' => $data['due_date'] ?? null,
                    'assigned_to' => 'child',
                    'status' => 'pending_review',
                ]);
            }

            $details = self::details($assignment->load(self::RELATIONS));
            User::where('role', 'admin')->where('status', 'active')->eachById(function (User $admin) use ($details) {
                $title = $details['external_activity']['title'] ?? $details['activity']['title'];
                $admin->memoNotifications()->create([
                    'title' => 'Activity awaiting approval',
                    'message' => $title.' for '.$details['child']['name'].' is ready for review.',
                    'type' => 'assignment.requested:'.$details['id'],
                ]);
            });

            return $details;
        }, 3);

        return response()->json($details, 201);
    }

    public static function details(PlanActivity $assignment): array
    {
        $child = $assignment->goal->learningPlan->child;

        return $assignment->only('id', 'status', 'instructions', 'published_at', 'first_opened_at', 'last_opened_at', 'open_count', 'child_finished_at', 'completed_at') + [
            'child' => ['id' => $child->id, 'name' => $child->user->full_name],
            'activity' => $assignment->activity?->only('id', 'title'),
            'external_activity' => $assignment->externalActivity(),
            'level' => $assignment->activityLevel?->difficulty,
            'due_date' => $assignment->due_date?->toDateString(),
        ];
    }

    public function complete(Request $request, int $assignment): JsonResponse
    {
        $scope = new SpecialistScope($request->user());

        return DB::transaction(function () use ($scope, $assignment) {
            $item = $scope->assignments()->where('assigned_to', 'child')->whereNotNull('published_at')
                ->lockForUpdate()->findOrFail($assignment);
            abort_unless(in_array($item->status, ['assigned', 'in_progress', 'completed'], true), 409,
                'Only assigned or in-progress tasks can be completed.');

            if ($item->status !== 'completed') {
                $item->status = 'completed';
                $item->completed_at = now();
                $item->save();
            }

            return response()->json($item->only('id', 'status', 'completed_at'));
        }, 3);
    }
}
