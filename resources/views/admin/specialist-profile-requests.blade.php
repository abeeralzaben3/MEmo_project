@extends('admin.layout')

@section('content')
<div class="memo-specialist">
    <main class="sp-main">
        <h1>Specialist Profile Requests</h1>
        @if (session('profile_status'))
            <p role="status">{{ session('profile_status') }}</p>
        @endif
        @forelse ($profileRequests as $profileRequest)
            @php($profile = $profileRequest->specialist)
            <article class="sp-card sp-card-pad">
                <h2>{{ $profile->user->full_name }}</h2>
                <p>{{ $profile->user->email }}</p>
                <dl class="sp-details">
                    @foreach ($profileRequest->proposed_changes as $field => $value)
                        <div>
                            <dt>{{ \App\Models\SpecialistProfileRequest::FIELDS[$field] }}</dt>
                            <dd><strong>Current:</strong> {{ $profile->{$field} ?? '—' }}</dd>
                            <dd><strong>Proposed:</strong> {{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($profileRequest->supporting_note)
                    <p><strong>Supporting details:</strong> {{ $profileRequest->supporting_note }}</p>
                @endif
                <form method="post" action="{{ route('admin.specialist-profile-requests.review', $profileRequest) }}" class="memo-actions">
                    @csrf
                    <button class="sp-button sp-primary" name="decision" value="approved" type="submit">Approve Changes</button>
                    <button class="sp-button" name="decision" value="rejected" type="submit">Reject Request</button>
                </form>
            </article>
        @empty
            <p class="sp-empty">No profile requests are waiting for review.</p>
        @endforelse
        @include('specialist.pagination', ['items' => $profileRequests])
    </main>
</div>
@endsection
