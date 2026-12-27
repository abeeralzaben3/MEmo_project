@php($today = now(\App\Models\Session::DISPLAY_TIMEZONE))
<dialog id="create-report" class="sp-dialog report-dialog" aria-labelledby="create-report-title">
    <form data-create-report data-list="{{ route('specialist.dashboard',['screen'=>'reports']) }}">
        <div class="sp-section-heading">
            <h2 id="create-report-title">Create report</h2>
            <button type="button" data-close class="sp-icon-button" aria-label="Close">@include('specialist.icon',['icon'=>'close'])</button>
        </div>
        <div class="report-fields">
            <label>Child<select name="child" required>
                @if ($reportChildren->count() !== 1)<option value="">Select a child</option>@endif
                @foreach ($reportChildren as $person)
                    <option value="{{ $person->id }}" data-preview="{{ route('api.specialist.reports.preview',$person->id) }}"
                        data-manual="{{ route('api.specialist.reports.manual',$person->id) }}" data-ai="{{ route('api.specialist.reports.ai',$person->id) }}">{{ $person->user->full_name }}</option>
                @endforeach
            </select></label>
            <label>Learning plan<select name="learning_plan_id" required>
                @foreach ($plans as $plan)<option data-child="{{ $plan->child_id }}" value="{{ $plan->id }}">{{ $plan->title }}</option>@endforeach
            </select></label>
            <label>From<input type="date" name="period_start" value="{{ $today->copy()->subDays(29)->toDateString() }}" max="{{ $today->toDateString() }}" required></label>
            <label>To<input type="date" name="period_end" value="{{ $today->toDateString() }}" max="{{ $today->toDateString() }}" required></label>
        </div>
        <p data-preview-status role="status"></p>
        <section data-preview hidden>
            <div class="report-metrics" data-metrics></div>
            <details><summary>Goals, activities and completed sessions</summary><div data-context></div></details>
            <fieldset><legend>Results to include</legend>
                <div data-scores data-field="result_ids"></div>
            </fieldset>
        </section>
        <label>Specialist observations<textarea name="observations" rows="2" maxlength="2000" placeholder="Add context for this report. Private session notes are excluded."></textarea></label>
        <div class="report-modes">
            <label><input type="radio" name="mode" value="manual" checked> Write manually</label>
            <label><input type="radio" name="mode" value="ai"> Generate with AI</label>
        </div>
        <div data-manual-fields>
            @foreach (\App\Services\ProgressDraft::FIELDS as $field)
                <label>{{ str($field)->headline() }}<textarea name="{{ $field }}" rows="3" maxlength="3000" @required($field === 'summary')></textarea></label>
            @endforeach
        </div>
        <p data-ai-hint hidden>Local AI uses the selected scores, goals, sessions, observations and previous period. Review the draft before sending.</p>
        <p role="alert" data-error></p>
        <button type="submit" class="sp-button sp-primary" disabled>Save draft & review</button>
    </form>
</dialog>
