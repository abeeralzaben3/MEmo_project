<dialog class="sp-dialog" id="family-add-child" aria-labelledby="family-add-child-title" @if ($errors->childProfile->any()) data-open-on-load @endif>
    <form method="post" action="{{ route('family.children.store') }}">
        @csrf
        <div class="sp-section-heading">
            <h2 id="family-add-child-title">Add Child Profile</h2>
            <button class="sp-icon-button" type="button" data-close aria-label="Close">@include('specialist.icon', ['icon' => 'close'])</button>
        </div>
        <label>Full name<input name="full_name" value="{{ old('full_name') }}" maxlength="150" autocomplete="off" required autofocus></label>
        @error('full_name', 'childProfile')<p role="alert">{{ $message }}</p>@enderror
        <label>Date of birth<input name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" max="{{ today()->toDateString() }}" required></label>
        @error('date_of_birth', 'childProfile')<p role="alert">{{ $message }}</p>@enderror
        <label>Gender<select name="gender" required>
            <option value="">Select an option</option>
            <option value="female" @selected(old('gender') === 'female')>Female</option>
            <option value="male" @selected(old('gender') === 'male')>Male</option>
        </select></label>
        @error('gender', 'childProfile')<p role="alert">{{ $message }}</p>@enderror
        <button class="sp-button sp-primary" type="submit">Save Child Profile</button>
    </form>
</dialog>
