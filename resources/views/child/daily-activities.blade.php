<div class="memo-planner-heading">
    <p><strong>{{ $date->format('l, M j') }}</strong> <span>· {{ $activities->count() }} {{ Illuminate\Support\Str::plural('activity', $activities->count()) }}</span></p>
    @if ($activities->count() > 3)
        <button class="memo-child-action" type="button" aria-expanded="false" aria-controls="memo-extra-activities" data-expand-activities>View all</button>
    @endif
</div>
@if ($activities->isEmpty())
    <p class="memo-planner-empty">No activities for this day.</p>
@else
    <ul class="memo-checklist">
        @each('child.activity-row', $activities->take(3), 'task')
    </ul>
    @if ($activities->count() > 3)
        <div class="memo-expandable" id="memo-extra-activities" inert>
            <div class="memo-expandable-inner">
                <ul class="memo-checklist">
                    @each('child.activity-row', $activities->skip(3), 'task')
                </ul>
            </div>
        </div>
    @endif
@endif

