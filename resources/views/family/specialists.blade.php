@php
    $activeScreen = 'specialists';
    $title = 'Specialists';
@endphp
@extends('family.layout')

@section('content')
<div class="sp-page-heading"><div><h1>Specialists</h1><p>Find an approved specialist and request a link for your child.</p></div></div>
@if (session('familyStatus'))<p class="sp-card sp-card-pad family-feedback" role="status">{{ session('familyStatus') }}</p>@endif
@if (!$selected)
    <p class="family-card-empty" id="family-booking-child-required">@include('specialist.icon', ['icon' => 'users']) <span>Add a child profile first, then return to Specialists to send your request.</span></p>
    @include('family.child-profile-form')
@endif
<form class="family-directory-filters" method="get" action="{{ route('family.specialists') }}">
    <label>Search<input type="search" name="q" maxlength="100" value="{{ $search }}" placeholder="Name, specialty, or focus area"></label>
    <label>Specialty<select name="specialty">
        <option value="">All specialties</option>
        @foreach ($specialties as $option)<option value="{{ $option }}" @selected($specialty === $option)>{{ $option }}</option>@endforeach
    </select></label>
    @if ($selected)<input type="hidden" name="child" value="{{ $selected->id }}">@endif
    <button type="submit" class="sp-button">@include('specialist.icon', ['icon' => 'search']) Search</button>
</form>
@if ($specialties->isNotEmpty())
    <nav class="family-filter-pills" aria-label="Filter by specialty">
        @foreach (collect([''])->concat($specialties) as $option)
            <a class="sp-button" href="{{ route('family.specialists', array_filter(['q' => $search, 'specialty' => $option, 'child' => $selected?->id], fn ($value) => filled($value))) }}" @if ($specialty === $option) aria-current="true" @endif>{{ $option ?: 'All Specialties' }}</a>
        @endforeach
    </nav>
@endif
<p class="sp-muted family-results-count">{{ $providers->total() }} {{ \Illuminate\Support\Str::plural('specialist', $providers->total()) }}@if ($selected) · {{ $selected->user->full_name }}@endif</p>
<div class="family-directory-grid">
    @forelse ($providers as $provider)
        @php
            $linked = $links->has($provider->id);
            $requestStatus = $requests->get($provider->id);
            $pending = !$linked && in_array($requestStatus, ['pending', 'awaiting_admin'], true);
            $declined = !$linked && $requests->get($provider->id) === 'declined';
            $slots = $provider->availability->where('is_available', true);
        @endphp
        <article class="sp-card sp-card-pad family-provider">
            <div class="family-provider-header">
                <span class="sp-avatar" aria-hidden="true">{{ mb_substr($provider->user->full_name, 0, 1) }}</span>
                <div>
                    <h2>{{ $provider->user->full_name }}</h2>
                    <span class="sp-badge">{{ $provider->specialization ?: 'Specialist' }}</span>
                </div>
                <span @class(['sp-badge', 'sp-good' => !$pending && !$declined, 'sp-wait' => $pending || $declined])>{{ $linked ? 'Linked' : ($pending ? ($requestStatus === 'pending' ? 'Awaiting Specialist' : 'Sent to Admin') : ($declined ? 'Declined' : 'Available')) }}</span>
            </div>
            @if (filled($provider->bio))<p class="family-provider-bio">{{ $provider->bio }}</p>@endif
            <dl class="family-provider-details">
                @if ($provider->qualification)<div><dt>Qualification</dt><dd>{{ $provider->qualification }}</dd></div>@endif
                @if ($provider->experience_years !== null)<div><dt>Experience</dt><dd>{{ $provider->experience_years }} {{ \Illuminate\Support\Str::plural('year', $provider->experience_years) }}</dd></div>@endif
                <div><dt>Availability</dt><dd>{{ $slots->pluck('day_of_week')->unique()->map(fn ($day) => ucfirst($day))->implode(', ') ?: 'By request' }}</dd></div>
                <div><dt>Sessions</dt><dd>Online through Memo</dd></div>
            </dl>
            <div class="family-provider-action">
                @if ($linked)
                    <a class="sp-button" href="{{ route('family.messages', ['child' => $selected->id, 'recipient' => $provider->user_id]) }}">@include('specialist.icon', ['icon' => 'message']) Message Specialist</a>
                @elseif ($pending)
                    <p class="sp-muted">{{ $requestStatus === 'pending' ? 'Waiting for the specialist’s decision.' : 'Accepted by the specialist. Waiting for admin approval.' }}</p>
                @elseif ($selected)
                    <form method="post" action="{{ route('family.specialists.request', $provider) }}" data-family-booking>
                        @csrf
                        <input type="hidden" name="child_id" value="{{ $selected->id }}">
                        <button class="sp-button sp-primary" type="submit">{{ $declined ? 'Request Again' : 'Request Link' }}</button>
                    </form>
                @else
                    <button class="sp-button sp-primary" type="button" data-open-dialog="family-add-child"
                            aria-haspopup="dialog" aria-describedby="family-booking-child-required">Request Link</button>
                @endif
            </div>
        </article>
    @empty
        <p class="sp-empty">No approved specialists match these filters.
            @if ($search || $specialty)<a href="{{ route('family.specialists', $selected ? ['child' => $selected->id] : []) }}">Clear filters</a>@endif
        </p>
    @endforelse
</div>
@include('specialist.pagination', ['items' => $providers])
@endsection
