@php
    $url = route('specialist.dashboard', ['screen'=>'link-requests']);
    $tabs = ['pending'=>'Pending','awaiting_admin'=>'Awaiting Admin','approved'=>'Approved','declined'=>'Rejected'];
@endphp
<div class="sp-page-heading">
    <div><h1>Link Requests</h1><p>Review family requests. Access starts after admin approval.</p></div>
</div>
@if (session('linkRequestStatus'))<p class="sp-empty" role="status">{{ session('linkRequestStatus') }}</p>@endif
<section class="session-directory sp-card" aria-label="Family requests">
    <nav aria-label="Link request status">
        @foreach ($tabs as $key=>$label)
            <a href="{{ $url.'?'.http_build_query(['tab'=>$key]+request()->only(['q','date'])) }}" @if ($key === $linkTab) aria-current="page" @endif>
                {{ $label }} <span>{{ $linkCounts->get($key,0) }}</span>
            </a>
        @endforeach
    </nav>
    <form class="session-filter" method="get" action="{{ $url }}">
        <input type="hidden" name="tab" value="{{ $linkTab }}">
        <input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Search by child or parent name…" aria-label="Child or parent name">
        <input type="date" name="date" value="{{ request('date') }}" title="Request date · Amman" aria-label="Request date">
        <button class="sp-button sp-primary">Apply</button>
        <a class="sp-button" href="{{ $url }}?tab={{ $linkTab }}">Reset</a>
    </form>
    <div class="session-table">
        <table>
            <thead><tr><th>Child</th><th>Age</th><th>Parent</th><th>Request date</th><th>Status</th><th>{{ $linkTab === 'declined' ? 'Rejection details' : 'Actions' }}</th></tr></thead>
            <tbody>
                @forelse ($linkRequests as $item)
                    <tr>
                        <td><strong><bdi>{{ $item->child->user->full_name }}</bdi></strong></td>
                        <td>{{ $item->child->date_of_birth?->age ?? '—' }}</td>
                        <td><bdi>{{ $item->parent->full_name }}</bdi></td>
                        <td>{{ $item->created_at?->timezone(\App\Models\Session::DISPLAY_TIMEZONE)->format('j M Y') ?? '—' }}</td>
                        <td><span class="session-state {{ $linkTab }}">{{ $tabs[$linkTab] }}</span></td>
                        <td>
                            @if ($linkTab === 'pending')
                                <form class="sp-actions" method="post" action="{{ route('specialist.link-requests.review',$item->id) }}">
                                    @csrf
                                    <button class="sp-button sp-primary" name="decision" value="accept">✓ Accept</button>
                                    <button type="button" class="sp-button sp-danger" data-open-dialog="reject-{{ $item->id }}">× Reject</button>
                                </form>
                            @elseif ($linkTab === 'approved' && $activeLinks->contains($item->child_id))
                                <a class="sp-button" href="{{ route('specialist.dashboard',['screen'=>'child','child'=>$item->child_id]) }}">View Profile</a>
                            @elseif ($linkTab === 'declined')
                                <div class="link-reason">
                                    <strong>{{ match ($item->rejected_by_role ?? ($item->reviewed_by ? 'admin' : ($item->specialist_reviewed_at ? 'specialist' : null))) {
                                        'admin'=>'Rejected by admin', 'specialist'=>'Rejected by you', default=>'Reviewer not recorded',
                                    } }}</strong>
                                    <div dir="auto">{{ $item->rejection_reason ?? 'No reason recorded.' }}</div>
                                </div>
                            @else
                                <small>{{ $linkTab === 'approved' ? 'Link ended' : 'Waiting for admin' }}</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="sp-empty">{{ request()->filled('q') || request()->filled('date') ? 'No matching requests in this tab.' : 'No requests in this tab.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('specialist.pagination',['items'=>$linkRequests])
</section>
@if ($linkTab === 'pending')
    @foreach ($linkRequests as $item)
        <dialog class="sp-dialog" id="reject-{{ $item->id }}" aria-labelledby="reject-title-{{ $item->id }}" @if (old('request_id') == $item->id && $errors->any()) data-open-on-load @endif>
            <form class="sp-form" method="post" action="{{ route('specialist.link-requests.review',$item->id) }}">
                @csrf
                <input type="hidden" name="request_id" value="{{ $item->id }}">
                <div class="sp-section-heading">
                    <h2 id="reject-title-{{ $item->id }}">Reject request for <bdi>{{ $item->child->user->full_name }}</bdi>?</h2>
                    <button type="button" class="sp-icon-button" data-close aria-label="Close">@include('specialist.icon',['icon'=>'close'])</button>
                </div>
                <label>Reason for rejection<textarea name="rejection_reason" rows="4" maxlength="500" required>{{ old('request_id') == $item->id ? old('rejection_reason') : '' }}</textarea></label>
                @if (old('request_id') == $item->id && $errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
                <div class="sp-actions">
                    <button type="button" class="sp-button" data-close>Cancel</button>
                    <button class="sp-button sp-danger" name="decision" value="decline">Confirm rejection</button>
                </div>
            </form>
        </dialog>
    @endforeach
@endif
