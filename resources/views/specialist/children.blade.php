<div class="sp-page-heading"><div><h1>My Children</h1><p>View goals and progress for the children linked to your account.</p></div></div>
<div class="profile-directory">
    @forelse ($children as $child)
        <article class="sp-card sp-card-pad">
            <span class="sp-avatar" aria-hidden="true">{{ mb_substr($child->user->full_name, 0, 1) }}</span>
            <div><h2><bdi>{{ $child->user->full_name }}</bdi></h2>
            <p class="sp-muted">Age {{ $child->date_of_birth->age }}</p></div>
            <a class="sp-button" href="{{ route('specialist.dashboard', ['screen' => 'child', 'child' => $child->id]) }}">View Profile</a>
        </article>
    @empty
        <p class="sp-empty">No children are currently linked to your account.</p>
    @endforelse
</div>
@include('specialist.pagination', ['items' => $children])
