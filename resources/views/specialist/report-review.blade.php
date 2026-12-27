@php
    $sent = $report->status === 'published';
    $facts = $report->report_context;
    $name = $report->learningPlan->child->user->full_name;
    $period = $report->period_start->format('j M Y').' – '.$report->period_end->format('j M Y');
@endphp
<dialog class="sp-dialog report-dialog" data-open-on-load aria-labelledby="review-title">
    <form data-review-report data-save="{{ route('api.specialist.reports.save',$report->id) }}"
          data-send="{{ route('api.specialist.reports.submit',$report->id) }}" data-name="{{ $name }}"
          data-period="{{ $period }}" data-sent="{{ (int)$sent }}" data-id="{{ $report->id }}"
          data-author="{{ $account->full_name }}" data-source="{{ $report->source === 'ai' ? 'AI-assisted' : 'Manual' }}">
        <div class="sp-section-heading">
            <h2 id="review-title">{{ $sent ? 'Published report' : 'Review draft' }} · <bdi>{{ $name }}</bdi></h2>
            <button type="button" data-close class="sp-icon-button" aria-label="Close">@include('specialist.icon',['icon'=>'close'])</button>
        </div>
        <p>{{ $period }} · {{ $report->learningPlan->title }} · {{ $report->source === 'ai' ? 'AI-assisted' : 'Manual' }}</p>
        @if ($facts)
            <div class="report-metrics">
                @foreach (['current'=>'Selected results','previous'=>'Previous period'] as $key=>$label)
                    <div>{{ $label }} · {{ $facts[$key]['count'] }}<strong>{{ is_null($facts[$key]['average_percent']) ? 'No scores' : $facts[$key]['average_percent'].'%' }}</strong></div>
                @endforeach
                <div>Completed sessions<strong>{{ count($facts['sessions']) }}</strong></div>
            </div>
            <details>
                <summary>Review supporting data</summary>
                <p>Previous period · {{ implode(' – ',$facts['previous_period']) }} · All scored results in this plan</p>
                @foreach ($facts['goals'] as $goal)<p>Goal · {{ $goal['title'] }} · Target {{ $goal['target_score'] }}</p>@endforeach
                @foreach ($report->evidence ?? [] as $row)
                    <p>{{ $row['completed_at'] }} · {{ $row['activity'] }} · {{ $row['score'] }}/{{ $row['max_score'] }} · {{ $row['source'] }}
                        @if ($row['attempts'] !== null) · {{ $row['attempts'] }} attempts @endif
                        @if ($row['duration_seconds'] !== null) · {{ $row['duration_seconds'] }} sec @endif
                        @if ($row['assistance']) · {{ str($row['assistance'])->headline() }} @endif
                    </p>
                @endforeach
                @foreach ($facts['sessions'] as $meeting)<p>Session · {{ $meeting['date'] }} · {{ $meeting['feedback'] }}</p>@endforeach
                @if ($facts['observations'])<p>Observations · {{ $facts['observations'] }}</p>@endif
            </details>
            @if ($facts['current']['unverified'] || $facts['previous']['unverified'])
                <p class="report-warning">Includes unverified game tab readings. Check scores before sharing.</p>
            @endif
        @endif
        @if (!$sent && $report->source === 'ai')<p class="report-warning">Check the AI draft against the evidence and edit it before sharing. Nothing has been sent.</p>@endif
        @foreach (\App\Services\ProgressDraft::FIELDS as $field)
            @if (!$sent || filled($report->content[$field] ?? null))
                <label>{{ str($field)->headline() }}
                    <textarea dir="auto" name="{{ $field }}" rows="4" maxlength="3000" data-section="{{ str($field)->headline() }}" @readonly($sent) @required($field === 'summary')>{{ $report->content[$field] ?? '' }}</textarea>
                </label>
            @endif
        @endforeach
        @if (!$sent)
            @if ($reportParents->isNotEmpty())
                <label>Send to<select name="recipient_id">
                    <option value="">Choose a linked parent</option>
                    @foreach ($reportParents as $parent)<option value="{{ $parent->id }}">{{ $parent->full_name }}</option>@endforeach
                </select></label>
                <label class="review-check"><input type="checkbox" name="reviewed" value="1"> I reviewed this report and the selected recipient.</label>
            @else
                <p>No active parent is linked. You can save this draft.</p>
            @endif
        @else
            <p>Shared with {{ $report->recipient?->full_name ?? 'linked parents' }} · {{ $report->published_at?->format('j M Y') }}</p>
        @endif
        <p role="status" data-message></p>
        <div class="sp-actions">
            <button type="button" data-pdf class="sp-button">Download PDF</button>
            @unless ($sent)
                <button type="submit" value="save" class="sp-button">Save draft</button>
                @if ($reportParents->isNotEmpty())<button type="submit" value="send" class="sp-button sp-primary">Send to parent</button>@endif
            @endunless
        </div>
    </form>
</dialog>
