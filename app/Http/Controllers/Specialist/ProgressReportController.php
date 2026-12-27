<?php

namespace App\Http\Controllers\Specialist;

use App\Models\ActivityResult;
use App\Models\LearningPlan;
use App\Models\ProgressReport;
use App\Models\User;
use App\Services\ProgressDraft;
use App\Support\SpecialistScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\ReportEvidence;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProgressReportController
{
    public function preview(Request $request, int $child, ReportEvidence $evidence): JsonResponse
    {
        $data = $request->validate($this->periodRules());
        $plan = $this->plan($request, $child, $data['learning_plan_id']);
        return response()->json($evidence->collect($plan, $data))->header('Cache-Control','no-store');
    }

    public function store(Request $request, int $child): JsonResponse
    {
        return $this->createDraft($request, $child);
    }

    public function draft(Request $request, int $child, ProgressDraft $provider): JsonResponse
    {
        return $this->createDraft($request, $child, $provider);
    }

    private function createDraft(Request $request, int $child, ?ProgressDraft $provider = null): JsonResponse
    {
        $data = $request->validate($this->periodRules() + [
            'result_ids'=>['present','array','list','max:100'],
            'result_ids.*'=>['integer','distinct'],
            'observations'=>['nullable','string','max:2000'],
        ] + ($provider ? [] : $this->contentRules(false)));
        $plan = $this->plan($request,$child,$data['learning_plan_id']);
        $facts = app(ReportEvidence::class)->collect($plan,$data);
        if ($provider) {
            abort_unless($facts['results'] || $facts['sessions'],422,'Select a score or a period with a completed session.');
            $content = $provider->generate($facts);
            $this->plan($request,$child,$plan->id);
        } else {
            $content = $this->content($data);
        }
        $results = $facts['results'];
        unset($facts['results']);
        $report = ProgressReport::create($this->base($plan,$data) + [
            'source'=>$provider ? 'ai' : 'manual', 'status'=>'draft', 'content'=>$content,
            'evidence'=>$results, 'report_context'=>$facts,
        ]);
        return response()->json($report,201);
    }

    public function save(Request $request, int $report): JsonResponse
    {
        return $this->review($request,$report,false);
    }

    public function submit(Request $request, int $report): JsonResponse
    {
        return $this->review($request,$report,true);
    }

    private function review(Request $request, int $report, bool $send): JsonResponse
    {
        $scope = new SpecialistScope($request->user());
        return DB::transaction(function () use ($scope,$report,$send,$request) {
            $draft = $scope->reports()->lockForUpdate()->findOrFail($report);
            abort_unless(in_array($draft->status,['draft','pending_review'],true),409,'This report was already sent.');
            $data = $request->validate($this->contentRules($send) + ($send ? [
                'recipient_id'=>['required','integer'], 'reviewed'=>['accepted'],
            ] : []));
            $draft->content = $this->content($data);
            if ($send) {
                $parent = $this->linkedParent($draft,$data['recipient_id']);
                $draft->recipient_id = $parent->id;
                $draft->reviewed_by = $request->user()->id;
                $draft->reviewed_at = now();
                $draft->status = 'published';
                $draft->published_at = now();
            }
            $draft->save();
            if ($send) $this->notifyParents($draft,[$parent]);
            return response()->json($draft);
        },3);
    }

    public function parentIndex(Request $request, int $child): JsonResponse
    {
        return response()->json($this->publishedForParent($request, $child)->paginate(25));
    }

    public function parentPage(Request $request, int $child): View
    {
        $reports = $this->publishedForParent($request, $child);
        if ($request->filled('report')) {
            $reports->whereKey($request->integer('report'))->firstOrFail();
        }

        $page = $reports->addSelect('evidence')->paginate(25)->withQueryString();
        $ids = $page->getCollection()->flatMap(fn ($report) => collect($report->evidence)->pluck('result_id'))->filter();
        $attempts = ActivityResult::where('child_id', $child)->whereIn('id', $ids)
            ->with(['activity:id,title', 'planActivity.goal'])->get()->keyBy('id');
        return view('family.progress-reports', ['reports' => $page, 'childId' => $child, 'attempts' => $attempts]);
    }

    private function notifyParents(ProgressReport $report, ?array $recipients = null): void
    {
        $child = $report->learningPlan->child;
        $parents = $recipients ?? $child->activeParents()->get();
        foreach ($parents as $parent) {
            $parent->memoNotifications()->create([
                'title' => 'New progress report',
                'message' => "A progress report for {$child->user->full_name} is available.",
                'type' => 'report.published:'.$child->id,
            ]);
        }
    }

    private function linkedParent(ProgressReport $report, int $recipient): User
    {
        $parent = $report->learningPlan->child->activeParents()->find($recipient);
        abort_unless($parent, 422, 'Choose an active parent linked to this child.');

        return $parent;
    }

    private function publishedForParent(Request $request, int $child): Builder
    {
        abort_unless(\Illuminate\Support\Facades\Schema::hasTable('progress_reports'), 503, 'Progress report storage is not enabled yet.');
        $user = $request->user();
        abort_unless($user?->role === 'parent' && $user->status === 'active', 403);
        $user->children()->findOrFail($child);

        return ProgressReport::query()->select('id', 'learning_plan_id', 'period_start', 'period_end', 'content', 'source', 'published_at')
            ->whereHas('learningPlan', fn (Builder $query) => $query->where('child_id', $child))
            ->visibleToParent($user->id)->latest('published_at')->latest('id');
    }

    private function plan(Request $request, int $child, int $id): LearningPlan
    {
        abort_unless(\Illuminate\Support\Facades\Schema::hasTable('progress_reports'), 503, 'Progress report storage is not enabled yet.');
        $scope = new SpecialistScope($request->user());
        $scope->children()->findOrFail($child);

        return LearningPlan::query()->where('child_id', $child)->where('specialist_id', $scope->id)->findOrFail($id);
    }

    private function periodRules(): array
    {
        return [
            'learning_plan_id' => ['required', 'integer'],
            'period_start' => ['required', 'date_format:Y-m-d', 'before_or_equal:period_end'],
            'period_end' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(\App\Models\Session::DISPLAY_TIMEZONE)->toDateString()],
        ];
    }

    private function contentRules(bool $send): array
    {
        $rules = array_fill_keys(ProgressDraft::FIELDS, ['nullable','string','max:3000']);
        $rules['summary'] = ['required','string','max:3000'];
        if ($send) $rules['recommendations'] = ['required','string','max:3000'];
        return $rules;
    }

    private function base(LearningPlan $plan, array $data): array
    {
        return ['learning_plan_id' => $plan->id, 'period_start' => $data['period_start'], 'period_end' => $data['period_end']];
    }

    private function content(array $data): array
    {
        return array_filter(array_intersect_key($data, array_flip(ProgressDraft::FIELDS)), fn ($value) => filled($value));
    }
}
