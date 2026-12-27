<?php

namespace App\Http\Controllers\Family;

use App\Models\ChildSpecialist;
use App\Models\ActivityResult;
use App\Models\Message;
use App\Models\PlanActivity;
use App\Models\ProgressReport;
use App\Models\Reward;
use App\Models\Session;
use App\Models\SpecialistLinkRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class WorkspaceController
{
    public function page(Request $request): View
    {
        $parent = $request->user();
        abort_unless($parent?->role === 'parent' && $parent->status === 'active', 403);
        $screen = $request->query('view');
        $screen = in_array($screen, ['children', 'tasks', 'reports', 'sessions', 'messages', 'profile'], true) ? $screen : 'dashboard';
        $children = $parent->children()->with('user:id,full_name')->orderBy('children.id')->get();
        $selected = $request->filled('child') ? $children->find($request->integer('child')) : $children->first();
        abort_if($request->filled('child') && !$selected, 404);
        $specialists = ChildSpecialist::whereIn('child_id', $children->modelKeys())
            ->where('status', 'active')->whereNull('ended_at')
            ->whereHas('specialist', fn (Builder $query) => $query->directoryVisible())
            ->with('specialist.user:id,full_name')->get()->groupBy('child_id')
            ->map(fn ($links) => $links->unique('specialist_id'));
        $data = compact('screen', 'children', 'selected', 'specialists');

        if ($selected && in_array($screen, ['dashboard', 'tasks', 'reports', 'sessions'], true)) {
            $data['linkedSpecialists'] = $specialists->get($selected->id, collect());
            if ($screen === 'sessions') {
                $data['bookingSlots'] = $data['linkedSpecialists']->mapWithKeys(fn ($link) =>
                    [$link->specialist_id => \App\Support\BookingSlots::forChild($selected->id, $link->specialist_id)]);
            }
            if (in_array($screen, ['dashboard', 'tasks'], true)) {
                $data += $this->taskData($selected->id, $screen === 'dashboard');
                if ($screen === 'tasks') {
                    $data['results'] = ActivityResult::where('child_id', $selected->id)
                        ->with('activity:id,title', 'planActivity:id,external_title')
                        ->whereNotNull('completed_at')->latest('completed_at')->latest('id')
                        ->paginate(10, ['*'], 'results')->withQueryString();
                }
            }
            if (in_array($screen, ['dashboard', 'reports'], true)) {
                $reports = ProgressReport::visibleToParent($parent->id)
                    ->whereHas('learningPlan', fn (Builder $plan) => $plan->where('child_id', $selected->id))
                    ->with('learningPlan:id,title')->latest('published_at')->latest('id');
                $data['reportCount'] = (clone $reports)->count();
                $data['reports'] = $screen === 'dashboard' ? $reports->limit(3)->get() : $reports->paginate(15)->withQueryString();
            }
            if (in_array($screen, ['dashboard', 'sessions'], true)) {
                $sessions = Session::where('child_id', $selected->id)->with(['specialist.user:id,full_name', 'results.activity:id,title', 'results.planActivity:id,external_title']);
                $upcoming = (clone $sessions)->whereIn('specialist_id', $data['linkedSpecialists']->pluck('specialist_id'))
                    ->whereIn('status', ['pending', 'confirmed'])->where(function (Builder $query) {
                    $query->where('scheduled_at', '>=', now())->orWhere(fn (Builder $current) => $current
                        ->where('status', 'confirmed')->where('scheduled_at', '>', now()->subMinutes(Session::BOOKING_DURATION)));
                });
                $data['upcomingCount'] = (clone $upcoming)->count();
                $listing = (clone $upcoming)->orderBy('scheduled_at')->orderBy('id');
                $data['upcomingSessions'] = $screen === 'dashboard' ? $listing->limit(2)->get()
                    : $listing->paginate(15, ['*'], 'upcoming')->withQueryString();
                $data['pendingLinks'] = SpecialistLinkRequest::where('child_id', $selected->id)->whereIn('status', ['pending', 'awaiting_admin'])->count();
                if ($screen === 'sessions') {
                    $data['sessionHistory'] = $sessions->whereNotIn('id', $upcoming->select('id'))
                        ->latest('scheduled_at')->paginate(15)->withQueryString();
                }
            }
            if ($screen === 'dashboard') {
                $data['messagePreview'] = $this->messagePreview($parent->id, $selected->id, $data['linkedSpecialists']);
            }
        }

        return view('family.conversations', $data);
    }

    private function messagePreview(int $parent, int $child, Collection $links): Collection
    {
        $specialists = $links->mapWithKeys(fn (ChildSpecialist $link) => [$link->specialist->user_id => $link->specialist->user]);
        $recentIds = Message::where('child_id', $child)
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $incoming) => $incoming->where('receiver_id', $parent)->whereIn('sender_id', $specialists->keys()))
                ->orWhere(fn (Builder $outgoing) => $outgoing->where('sender_id', $parent)->whereIn('receiver_id', $specialists->keys())))
            ->selectRaw('MAX(id) AS last_id')->groupByRaw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END', [$parent])
            ->orderByDesc('last_id')->limit(3)->pluck('last_id');

        return Message::whereKey($recentIds)->latest('id')->get()->map(function (Message $message) use ($parent, $specialists) {
            $peer = $message->sender_id === $parent ? $message->receiver_id : $message->sender_id;

            return ['specialist' => $specialists->get($peer), 'message' => $message];
        });
    }

    private function taskData(int $child, bool $today): array
    {
        $tasks = PlanActivity::query()
            ->whereHas('goal.learningPlan', fn (Builder $plan) => $plan->where('child_id', $child))
            ->where('assigned_to', 'child')->whereNotNull('published_at')
            ->whereIn('status', ['assigned', 'in_progress', 'completed', 'skipped'])
            ->where(fn (Builder $query) => $query->whereHas('activityLevel.activity')
                ->orWhere(fn (Builder $external) => $external->whereNull('activity_id')->whereNotNull('external_url')));
        $todayTasks = (clone $tasks)->whereDate('due_date', today());
        $total = $tasks->count();
        $completed = (clone $tasks)->where('status', 'completed')->count();

        return [
            'dueToday' => $todayTasks->count(),
            'completedToday' => (clone $todayTasks)->where('status', 'completed')->count(),
            'totalTasks' => $total,
            'completedTasks' => $completed,
            'progress' => $total ? (int) round(100 * $completed / $total) : 0,
            'stars' => Reward::where('child_id', $child)->where('type', 'star')->count(),
            'tasks' => ($today ? $todayTasks : $tasks)->with('activityLevel.activity', 'goal')
                ->latest('published_at')->latest('id')->paginate($today ? 3 : 10, ['*'], 'tasks')->withQueryString(),
        ];
    }
}
