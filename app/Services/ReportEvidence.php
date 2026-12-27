<?php

namespace App\Services;

use App\Models\ActivityResult;
use App\Models\LearningPlan;
use App\Models\PlanActivity;
use App\Models\Session;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ReportEvidence
{
    public function collect(LearningPlan $plan, array $data): array
    {
        $tz = Session::DISPLAY_TIMEZONE;
        $start = Carbon::parse($data['period_start'], $tz);
        $end = Carbon::parse($data['period_end'], $tz)->addDay();
        $previous = $start->copy()->subDays((int)$start->diffInDays($end));
        $dbTime = fn ($date) => $date->copy()->timezone(config('app.timezone'));
        $goals = $plan->goals()->get(['id','title','description','target_score','status']);
        $tasks = PlanActivity::whereIn('goal_id', $goals->modelKeys())->where('assigned_to','child')
            ->whereNotNull('published_at')->where('published_at','<',$dbTime($end))
            ->where(fn ($q) => $q->where('published_at','>=',$dbTime($start))
                ->orWhereBetween('due_date', [$data['period_start'],$data['period_end']])
                ->orWhere(fn ($done) => $done->where('completed_at','>=',$dbTime($start))->where('completed_at','<',$dbTime($end))))
            ->with('activity:id,title')->get()->map(fn ($task) => [
                'title'=>$task->external_title ?? $task->activity?->title ?? 'Activity',
                'goal'=>$goals->find($task->goal_id)?->title,
                'due'=>$task->due_date?->toDateString(),
            ]);
        $sessions = Session::where('child_id',$plan->child_id)->where('specialist_id',$plan->specialist_id)
            ->where('scheduled_at','>=',$dbTime($start))->where('scheduled_at','<',$dbTime($end))
            ->where('status','completed')->orderBy('scheduled_at')->get()
            ->map(fn ($item) => ['date'=>$item->scheduled_at->timezone($tz)->toDateString(),
                'rating'=>$item->child_rating, 'feedback'=>$item->shared_feedback]);
        $base = ActivityResult::where('child_id',$plan->child_id)->where('max_score','>',0)
            ->whereHas('planActivity', fn ($q) => $q->whereIn('goal_id',$goals->modelKeys()))
            ->where('completed_at','<=',now());
        $current = (clone $base)->where('completed_at','>=',$dbTime($start))->where('completed_at','<',$dbTime($end))
            ->with('planActivity.goal','activity:id,title')->latest('completed_at')->get();
        if (array_key_exists('result_ids', $data)) {
            $current = $current->whereIn('id',$data['result_ids'])->values();
            if ($current->count() !== count($data['result_ids'])) {
                throw ValidationException::withMessages(['result_ids'=>'Refresh the activity results for this plan and period.']);
            }
        }
        $previousResults = $base->where('completed_at','>=',$dbTime($previous))
            ->where('completed_at','<',$dbTime($start))->get();
        $metrics = $current->map(fn ($result) => [
            'result_id'=>$result->id, 'activity'=>$result->planActivity->external_title ?? $result->activity?->title ?? 'Activity',
            'goal'=>$result->planActivity->goal->title, 'score'=>(float)$result->score, 'max_score'=>(float)$result->max_score,
            'attempts'=>$result->attempts, 'duration_seconds'=>$result->duration_seconds, 'assistance'=>$result->assistance,
            'source'=>$result->score_source === 'tab_ocr' ? 'unverified screen reading' : ($result->session_id ? 'session' : 'specialist'),
            'completed_at'=>$result->completed_at->timezone($tz)->toDateString(),
        ]);
        return [
            'period'=>[$data['period_start'],$data['period_end']],
            'previous_period'=>[$previous->toDateString(),$start->copy()->subDay()->toDateString()],
            'goals'=>$goals->map->only(['title','description','target_score'])->values()->all(),
            'activities'=>$tasks->values()->all(), 'sessions'=>$sessions->values()->all(),
            'results'=>$metrics->values()->all(), 'current'=>$this->summary($current),
            'previous'=>$this->summary($previousResults), 'observations'=>$data['observations'] ?? '',
        ];
    }

    private function summary(Collection $results): array
    {
        $avg = $results->avg(fn ($row) => 100 * $row->score / $row->max_score);
        return ['count'=>$results->count(), 'average_percent'=>is_null($avg) ? null : round($avg,1),
            'unverified'=>$results->where('score_source','tab_ocr')->count(),
            'support'=>$results->pluck('assistance')->filter()->countBy()->all()];
    }
}
