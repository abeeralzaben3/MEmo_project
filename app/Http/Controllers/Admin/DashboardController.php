<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\LearningDomain;
use App\Models\PlanActivity;
use App\Models\Specialist;
use App\Models\Subscription;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'users' => User::count(),
            'learning_domains' => LearningDomain::count(),
            'activities' => Activity::count(),
            'recent_activities' => Activity::query()
                ->latest()
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'title', 'created_at']),
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'days' => ['sometimes', 'integer', Rule::in([7, 30])],
        ]);

        $days = (int) ($filters['days'] ?? 7);
        $today = now()->toImmutable()->startOfDay();
        $firstDay = $today->subDays($days - 1);
        $tomorrow = $today->addDay();

        $pendingSpecialists = Specialist::query()
            ->where('verification_status', 'pending');

        $pendingAssignments = PlanActivity::query()
            ->where('status', 'pending_review');

        $latestSpecialists = (clone $pendingSpecialists)
            ->with('user:id,full_name')
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'user_id', 'specialization', 'created_at']);

        $latestAssignments = (clone $pendingAssignments)
            ->with([
                'goal.learningPlan.child.user',
                'goal.learningPlan.specialist.user',
                'activityLevel.activity',
            ])
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (PlanActivity $assignment): array {
                $plan = $assignment->goal?->learningPlan;
                $child = $plan?->child;
                $level = $assignment->activityLevel;

                return [
                    'id' => $assignment->id,
                    'child_name' => $child?->display_name ?? $child?->user?->full_name,
                    'specialist_name' => $plan?->specialist?->user?->full_name,
                    'activity_title' => $assignment->external_title ?? $level?->activity?->title,
                    'difficulty' => $level?->difficulty,
                    'due_date' => $assignment->due_date?->toDateString(),
                ];
            });

        $specialistStatuses = Specialist::query()
            ->selectRaw('verification_status, COUNT(*) AS total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        $now = now();

        $activeSubscriptions = Subscription::query()
            ->where('subscription_status', 'active')
            ->whereIn('subscriber_type', ['child', 'specialist'])
            ->where('start_date', '<=', $now)
            ->where('end_date', '>', $now)
            ->selectRaw('subscriber_type, COUNT(*) AS total')
            ->groupBy('subscriber_type')
            ->pluck('total', 'subscriber_type');

        $dailyAssignments = $this->assignmentCountsByDay(
            'created_at', $firstDay, $tomorrow
        );

        $dailyPublications = $this->assignmentCountsByDay(
            'published_at', $firstDay, $tomorrow
        );

        $timeline = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $firstDay->addDays($offset)->toDateString();

            $timeline[] = [
                'date' => $date,
                'created' => (int) ($dailyAssignments[$date] ?? 0),
                'published' => (int) ($dailyPublications[$date] ?? 0),
            ];
        }

        return response()->json([
            'counts' => [
                'pending_links' => \App\Models\SpecialistLinkRequest::where('status', 'awaiting_admin')->count(),
                'pending_specialists' => $pendingSpecialists->count(),
                'pending_assignments' => $pendingAssignments->count(),
            ],
            'latest_pending_specialists' => $latestSpecialists,
            'latest_pending_assignments' => $latestAssignments,
            'charts' => [
                'assignments_by_child' => $this->assignmentsByChild(),
                'assignments_timeline' => $timeline,
                'specialist_verification' => [
                    'pending' => (int) ($specialistStatuses['pending'] ?? 0),
                    'approved' => (int) ($specialistStatuses['approved'] ?? 0),
                    'rejected' => (int) ($specialistStatuses['rejected'] ?? 0),
                ],
                'active_subscriptions' => [
                    'child' => (int) ($activeSubscriptions['child'] ?? 0),
                    'specialist' => (int) ($activeSubscriptions['specialist'] ?? 0),
                ],
            ],
        ]);
    }

    private function assignmentsByChild(): array
    {
        $query = DB::table('plan_activities as assignments')
            ->join('goals', 'goals.id', '=', 'assignments.goal_id')
            ->join('learning_plans as plans', 'plans.id', '=', 'goals.learning_plan_id')
            ->join('children', 'children.id', '=', 'plans.child_id')
            ->where('assignments.assigned_to', 'child')
            ->where(function ($query) {
                $query->where('assignments.status', 'pending_review')
                    ->orWhereNotNull('assignments.published_at');
            })
            ->select('children.id as child_id')
            ->selectRaw(
                "SUM(CASE WHEN assignments.status = 'pending_review'
                    THEN 1 ELSE 0 END) AS pending"
            )
            ->selectRaw(
                "SUM(CASE WHEN assignments.status <> 'pending_review'
                    AND assignments.published_at IS NOT NULL
                    THEN 1 ELSE 0 END) AS published"
            )
            ->groupBy('children.id')
            ->orderByDesc('pending')
            ->orderBy('children.id');

        $nameColumns = [];

        if (Schema::hasColumn('children', 'display_name')) {
            $query->groupBy('children.display_name');
            $nameColumns[] = 'children.display_name';
        }

        if (Schema::hasColumn('children', 'user_id')) {
            $query->leftJoin(
                'users as child_accounts',
                'child_accounts.id',
                '=',
                'children.user_id'
            )->groupBy('child_accounts.full_name');

            $nameColumns[] = 'child_accounts.full_name';
        }

        $fallbackName = "CONCAT('Child #', children.id)";

        $nameExpression = $nameColumns === []
            ? $fallbackName
            : 'COALESCE(' . implode(', ', [...$nameColumns, $fallbackName]) . ')';

        return $query
            ->selectRaw($nameExpression . ' AS child_name')
            ->get()
            ->map(fn ($row): array => [
                'child_id' => (int) $row->child_id,
                'child_name' => $row->child_name,
                'pending' => (int) $row->pending,
                'published' => (int) $row->published,
            ])
            ->all();
    }

    private function assignmentCountsByDay(
        string $column,
        DateTimeInterface $from,
        DateTimeInterface $until,
    ): Collection {
        return PlanActivity::query()
            ->where($column, '>=', $from)
            ->where($column, '<', $until)
            ->selectRaw("DATE({$column}) AS day, COUNT(*) AS total")
            ->groupByRaw("DATE({$column})")
            ->pluck('total', 'day');
    }
}