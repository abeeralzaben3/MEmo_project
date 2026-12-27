<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Activity;
use App\Models\ActivityLevel;
use App\Models\PlanActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AssignmentController extends Controller
{
    private const RELATIONS = [
        'goal.learningPlan.child.user',
        'goal.learningPlan.specialist.user',
        'activityLevel.activity',
    ];

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->queue($request->boolean('include_added')));
    }

    public function page(): \Illuminate\View\View
    {
        return view('admin.assignment-review', ['assignments' => $this->queue()]);
    }

    public function detailPage(PlanActivity $assignment): View
    {
        return view('admin.assignment-review-detail', [
            'assignment' => $this->details($assignment->load(self::RELATIONS)),
        ]);
    }

    public function publishFromPage(Request $request, PlanActivity $assignment): RedirectResponse
    {
        try {
            $this->publishAssignment($assignment, $request->user()->id);
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return redirect()->route('admin.assignment-review.show', $assignment)
                ->withErrors(['publish' => $exception->getMessage()]);
        }

        return redirect()->route('admin.assignment-review.show', $assignment)
            ->with('assignment_published', 'Activity published to the child’s tasks.');
    }

    private function queue(bool $includeAdded = false): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return PlanActivity::query()
            ->with(self::RELATIONS)
            ->where(function ($query) use ($includeAdded) {
                $query->where('status', 'pending_review');
                if ($includeAdded) {
                    $query->orWhere(fn ($added) => $added->where('assigned_to', 'child')->whereNotNull('published_at'));
                }
            })
            ->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 ELSE 1 END")
            ->latest('published_at')
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->through(fn (PlanActivity $assignment) => $this->details($assignment));
    }

    public function show(PlanActivity $assignment): JsonResponse
    {
        return response()->json(
            $this->details($assignment->load(self::RELATIONS))
        );
    }

    public function publish(Request $request, PlanActivity $assignment): JsonResponse
    {
        $published = $this->publishAssignment($assignment, $request->user()->id);

        return response()->json($this->details($published->load(self::RELATIONS)));
    }

    public function unpublish(PlanActivity $assignment): JsonResponse
    {
        return DB::transaction(function () use ($assignment) {
            $current = PlanActivity::lockForUpdate()->findOrFail($assignment->id);
            abort_unless($current->assigned_to === 'child' && $current->published_at
                && in_array($current->status, ['assigned', 'in_progress'], true),
                409, 'This activity is no longer removable.');
            $current->status = 'pending_review';
            $current->published_at = null;
            $current->published_by = null;
            $current->save();

            return response()->json($this->details($current->load(self::RELATIONS)));
        }, 3);
    }

    private function publishAssignment(PlanActivity $assignment, int $adminId): PlanActivity
    {
        return DB::transaction(function () use ($adminId, $assignment) {
            $current = PlanActivity::query()
                ->lockForUpdate()
                ->findOrFail($assignment->id);

            abort_unless(
                $current->status === 'pending_review',
                409,
                'This assignment is no longer pending review.'
            );

            $external = $current->externalActivity();
            if ($external) {
                abort_unless(\App\Support\ActivityDestination::isAllowed($external['url']), 409, 'The activity needs a valid public HTTPS link.');
                $title = $external['title'];
            } else {
                $level = ActivityLevel::query()->whereKey($current->activity_level_id)->lockForUpdate()->first();
                abort_unless($level && $level->activity_id === $current->activity_id, 409, 'This assignment needs a valid activity level.');
                $activity = Activity::query()->lockForUpdate()->findOrFail($level->activity_id);
                abort_unless($activity->is_active, 409, 'This activity is inactive.');
                $title = $activity->title;
            }

            $current->status = $current->first_opened_at ? 'in_progress' : 'assigned';
            $current->published_by = $adminId;
            $current->published_at = now();
            $current->save();

            $plan = $current->goal->learningPlan;
            $plan->specialist->user->memoNotifications()->create([
                'title' => 'Activity published',
                'message' => "The admin added '{$title}' to {$plan->child->user->full_name}'s tasks.",
                'type' => 'assignment.published:'.$current->id,
            ]);
            if ($current->assigned_to === 'child') {
                $plan->child->user->memoNotifications()->create([
                    'title' => 'New activity',
                    'message' => "Your specialist added {$title} to your tasks.",
                    'type' => 'task.published:'.$current->id,
                ]);
                foreach ($plan->child->activeParents()->get() as $parent) {
                    $parent->memoNotifications()->create([
                        'title' => 'New activity assigned',
                        'message' => "'{$title}' was added to {$plan->child->user->full_name}’s tasks.",
                        'type' => 'task.published:'.$plan->child_id,
                    ]);
                }
            }

            return $current;
        }, 3);

    }

    private function details(PlanActivity $assignment): array
    {
        $plan = $assignment->goal->learningPlan;
        $child = $plan->child;
        $specialist = $plan->specialist;
        $level = $assignment->activityLevel;
        $activity = $level?->activity;

        return [
            'id' => $assignment->id,
            'status' => $assignment->status,
            'child' => [
                'id' => $child->id,
                'name' => $child->display_name ?? $child->user?->full_name,
            ],
            'specialist' => [
                'id' => $specialist->id,
                'name' => $specialist->user?->full_name,
            ],
            'activity' => $activity?->only(['id', 'title', 'title_ar', 'is_active', 'description', 'template_key']),
            'external_activity' => $assignment->externalActivity(),
            'level' => $level?->only(['id', 'difficulty']),
            'instructions' => $assignment->instructions,
            'goal' => $assignment->goal->title,
            'due_date' => $assignment->due_date?->toDateString(),
            'published_by' => $assignment->published_by,
            'published_at' => $assignment->published_at,
            'created_at' => $assignment->created_at,
        ];
    } 
}
