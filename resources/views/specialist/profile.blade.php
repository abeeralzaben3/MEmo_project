<div class="sp-page-heading"><div><h1>My Profile</h1><p>Professional details and verification for your account.</p></div></div>
@php($profile = $account->specialistProfile)
<section class="sp-card sp-card-pad">
    <div class="sp-section-heading"><div class="sp-workspace"><span class="sp-avatar" aria-hidden="true">{{ mb_substr($account->full_name, 0, 1) }}</span><h2>{{ $account->full_name }}</h2></div><span class="sp-badge sp-good">{{ str($profile->verification_status)->headline() }}</span></div>
    <dl class="sp-details">
        <div><dt>Specialization</dt><dd>{{ $profile->specialization }}</dd></div>
        <div><dt>Qualification</dt><dd>{{ $profile->qualification }}</dd></div>
        <div><dt>Experience</dt><dd>{{ $profile->experience_years }} years</dd></div>
        <div><dt>Professional email</dt><dd>{{ $account->email }}</dd></div>
        <div><dt>Approved scope</dt><dd>{{ $profile->approved_scope ?? '—' }}</dd></div>
        <div><dt>Bio</dt><dd>{{ $profile->bio ?? '—' }}</dd></div>
    </dl>
</section>
<section class="sp-card sp-card-pad">
    <h2>Request a Profile Update</h2>
    @if (session('profile_status'))
        <p role="status">{{ session('profile_status') }}</p>
    @endif
    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    @if ($profileRequest)
        <p>Latest request: <strong>{{ str($profileRequest->status)->headline() }}</strong></p>
    @endif
    @if ($profileRequest?->status === 'pending')
        <p>Your changes will appear after an admin approves the request.</p>
        <dl class="sp-details">
            @foreach ($profileRequest->proposed_changes as $field => $value)
                <div><dt>{{ \App\Models\SpecialistProfileRequest::FIELDS[$field] }}</dt><dd>{{ $value ?? '—' }}</dd></div>
            @endforeach
        </dl>
    @else
        <form method="post" action="{{ route('specialist.profile-requests.store') }}" class="sp-form">
            @csrf
            <label>Specialization<input name="specialization" value="{{ old('specialization', $profile->specialization) }}" maxlength="150" required></label>
            <label>Qualification<input name="qualification" value="{{ old('qualification', $profile->qualification) }}" maxlength="255" required></label>
            <label>Years of experience<input name="experience_years" type="number" value="{{ old('experience_years', $profile->experience_years) }}" min="0" max="80" required></label>
            <label>Bio<textarea name="bio" rows="3" maxlength="3000">{{ old('bio', $profile->bio) }}</textarea></label>
            <label>Supporting details (optional)<textarea name="supporting_note" rows="3" maxlength="2000">{{ old('supporting_note') }}</textarea></label>
            <button class="sp-button sp-primary" type="submit">Send for Review</button>
        </form>
    @endif
</section>
