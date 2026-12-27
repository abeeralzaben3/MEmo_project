@extends('admin.layout')

@section('content')
<main class="memo-specialist">
    <section class="sp-card sp-card-pad">
        <h1>Specialist Link Requests</h1>
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        @forelse ($requests as $item)
            <div class="sp-list-row">
                <div>
                    <strong>{{ $item->child->user->full_name }} · {{ $item->specialist->user->full_name }}</strong>
                    <p>Requested by {{ $item->parent->full_name }} on {{ $item->created_at->format('M j, Y') }}</p>
                </div>
                <form method="post" action="{{ route('admin.specialist-link-requests.review', $item) }}">
                    @csrf
                    <div class="sp-actions">
                        <button class="sp-button sp-primary" name="decision" value="approved">Approve Link</button>
                    </div>
                </form>
                <form method="post" action="{{ route('admin.specialist-link-requests.review', $item) }}">
                    @csrf
                    <div class="sp-actions">
                        <label>Reason for rejection<textarea name="rejection_reason" required maxlength="500"></textarea></label>
                        <button class="sp-button" name="decision" value="declined">Decline</button>
                    </div>
                </form>
            </div>
        @empty
            <p class="sp-empty">There are no link requests waiting for review.</p>
        @endforelse
        @include('specialist.pagination', ['items' => $requests])
    </section>
</main>
@endsection
