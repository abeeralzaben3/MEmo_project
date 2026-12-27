@vite('resources/js/reports.js')
@php($listUrl = route('specialist.dashboard',['screen'=>'reports']))
<div class="sp-page-heading">
    <div><h1>Reports</h1><p>Review progress and share reports with families.</p></div>
    @if ($reportsAvailable && $reportChildren->isNotEmpty())
        <button class="sp-button sp-primary" data-open-dialog="create-report">+ Create Report</button>
    @endif
</div>
@if (!$reportsAvailable)
    <p class="sp-empty">Report storage is unavailable.</p>
@else
    @include('specialist.report-form')
    <section class="session-directory sp-card" aria-label="Progress reports">
        <nav aria-label="Report status">
            @foreach (['all'=>'All Reports','drafts'=>'Drafts','published'=>'Published'] as $key=>$label)
                <a href="{{ $listUrl.'?'.http_build_query(['tab'=>$key] + request()->only(['q','source','date'])) }}" @if ($reportTab === $key) aria-current="page" @endif>{{ $label }} <span>{{ $reportCounts[$key] }}</span></a>
            @endforeach
        </nav>
        <form class="session-filter" action="{{ $listUrl }}">
            <input type="hidden" name="tab" value="{{ $reportTab }}">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by child name…" aria-label="Child name" maxlength="100">
            <select name="source" aria-label="Report type"><option value="">All types</option>
                <option value="manual" @selected(request('source')==='manual')>Manual</option>
                <option value="ai" @selected(request('source')==='ai')>AI-assisted</option>
            </select>
            <input type="date" name="date" value="{{ request('date') }}" title="Date within reporting period" aria-label="Date within reporting period">
            <button class="sp-button sp-primary">Apply</button><a class="sp-button" href="{{ $listUrl }}?tab={{ $reportTab }}">Reset</a>
        </form>
        <div class="session-table">
            <table>
                <thead><tr><th>Child</th><th>Type</th><th>Reporting period</th><th>Status</th><th>Recipient</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($reports as $report)
                        @php($sent = $report->status === 'published')
                        <tr>
                            <td><strong><bdi>{{ $report->learningPlan->child->user->full_name }}</bdi></strong></td>
                            <td>{{ $report->source === 'ai' ? 'AI-assisted' : 'Manual' }}</td>
                            <td>{{ $report->period_start->format('j M Y') }} – {{ $report->period_end->format('j M Y') }}</td>
                            <td><span class="session-state {{ $sent ? 'live' : 'requests' }}">{{ $sent ? 'Published' : 'Draft' }}</span></td>
                            <td>{{ $report->recipient?->full_name ?? ($sent ? 'Linked parents' : '—') }}</td>
                            <td><a href="{{ request()->fullUrlWithQuery(['report'=>$report->id]) }}" class="sp-button">{{ $sent ? 'View report' : 'Review & edit' }}</a></td>
                        </tr>
                    @empty
                        <tr><td class="sp-empty" colspan="6">{{ $reportChildren->isEmpty() ? 'Link a child to start reporting.' : 'No reports in this view.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('specialist.pagination',['items'=>$reports])
    </section>
@endif
@if ($selectedReport)
    @include('specialist.report-review',['report'=>$selectedReport])
@endif
