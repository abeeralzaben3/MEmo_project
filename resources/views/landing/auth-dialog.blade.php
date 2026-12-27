@php($adminLogin = request()->query('login') === 'admin')
<dialog class="memo-auth-dialog" id="memo-auth-dialog" data-mode="login" aria-labelledby="memo-auth-login-title" @if ($adminLogin || request()->query('login') === 'public') data-auth-auto-open @endif>
    <button class="memo-auth-dialog__close" type="button" data-auth-close aria-label="Close dialog">×</button>

    <div class="auth-head">
        <h2 id="memo-auth-login-title" tabindex="-1">{{ $adminLogin ? 'Admin sign in' : 'Welcome back' }}</h2>
        <h2 id="memo-auth-register-title" tabindex="-1" hidden>Create your account</h2>
        @unless ($adminLogin)
            <div class="auth-tabs" role="group" aria-label="Account access">
                <button type="button" data-auth-switch="login" aria-pressed="true">Log in</button>
                <button type="button" data-auth-switch="register" aria-pressed="false">Register</button>
            </div>
        @endunless
    </div>
    <form method="post" action="{{ $adminLogin ? route('login', [], false) : route('landing.login') }}" data-auth-form="login"
          data-auth-refresh="{{ route('landing', ['login' => $adminLogin ? 'admin' : 'public'], false) }}"
          @if ($adminLogin) data-auth-next="{{ route('admin.dashboard', [], false) }}"
          @else data-auth-fallback="{{ route('family.space', [], false) }}" @endif>
        @csrf
        <div class="memo-auth-dialog__errors" data-auth-errors role="alert" tabindex="-1" hidden></div>
        <div class="memo-auth-dialog__fields">
            <label for="memo-login-email">Email address
                <input id="memo-login-email" name="email" type="email" autocomplete="username" maxlength="150" required>
            </label>
            <label for="memo-login-password">Password
                <input id="memo-login-password" name="password" type="password" autocomplete="current-password" required>
            </label>
        </div>
        <button class="memo-button memo-button--primary" type="submit">Log in</button>
        @if ($adminLogin)
            <p><a href="{{ route('landing', ['login' => 'public'], false) }}">Parent or specialist sign in</a></p>

        @endif
    </form>

    <form method="post" action="{{ route('landing.register') }}" enctype="multipart/form-data" data-auth-form="register" data-auth-refresh="{{ route('landing', [], false) }}" hidden>
        @csrf
        <p data-step-title aria-live="polite">Account details</p>
        <div class="memo-auth-dialog__errors" data-auth-errors role="alert" tabindex="-1" hidden></div>
        <div class="memo-auth-dialog__fields memo-auth-dialog__fields--register" data-page="Your details">
            <label class="memo-auth-dialog__wide" for="memo-register-role">Account type
                <select id="memo-register-role" name="role" required>
                    <option value="" disabled selected>Choose an account type</option>
                    <option value="parent">Parent</option>
                    <option value="specialist">Specialist</option>
                </select>
            </label>
            <label for="memo-register-name">Full name
                <input id="memo-register-name" name="full_name" autocomplete="name" maxlength="150" required>
            </label>
            <label for="memo-register-username">Username
                <input id="memo-register-username" name="username" autocomplete="username" maxlength="100" required>
            </label>
            <label for="memo-register-email">Email address
                <input id="memo-register-email" name="email" type="email" autocomplete="email" maxlength="150" required>
            </label>
            <label for="memo-register-phone">Phone number (optional)
                <input id="memo-register-phone" name="phone" type="tel" autocomplete="tel" maxlength="20">
            </label>
        </div>
            <fieldset data-page="Professional profile" class="memo-auth-dialog__fields memo-auth-dialog__fields--register memo-auth-dialog__specialist" data-specialist-fields disabled hidden>
                <p class="memo-auth-dialog__wide">Memo reviews your specialist profile and credentials before you can sign in.</p>
                <label for="memo-register-specialization">Specialization
                    <input id="memo-register-specialization" name="specialization" maxlength="150" required>
                </label>
                <label for="memo-register-qualification">Qualification
                    <input id="memo-register-qualification" name="qualification" maxlength="255" required>
                </label>
                <label for="memo-register-experience">Years of experience
                    <input id="memo-register-experience" name="experience_years" type="number" min="0" max="4294967295" step="1" required>
                </label>
                <label for="memo-register-bio">Bio (optional)
                    <textarea id="memo-register-bio" name="bio" rows="1" maxlength="10000"></textarea>
                </label>
                <label class="memo-auth-dialog__wide" for="memo-register-credential">Certificate (PDF)
                    <input id="memo-register-credential" name="credential" type="file" required accept=".pdf,application/pdf" aria-describedby="memo-credential-help">
                </label>
                <p class="memo-auth-dialog__wide" id="memo-credential-help">PDF only, up to 5 MB. Required to submit your application.</p>
            </fieldset>
        <div data-page="Secure your account" class="memo-auth-dialog__fields">
            <label for="memo-register-password">Password (8+ characters)
                <input id="memo-register-password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            </label>
            <label for="memo-register-confirmation">Confirm password
                <input id="memo-register-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </label>
        </div>
        <div class="auth-actions">
        <button class="tour-link" type="button" data-back>Back</button>
        <button class="memo-button memo-button--primary" type="button" data-forward>Continue</button>
        <button class="memo-button memo-button--primary" type="submit">Create account</button>
        </div>
    </form>
    <section class="memo-auth-confirmation" data-auth-confirmation hidden>
        <h2 id="memo-auth-confirmation-title" tabindex="-1"></h2>
        <p data-auth-confirmation-message role="status"></p>
        <div class="memo-hero__actions">
            <button class="memo-button memo-button--primary" type="button" data-auth-switch="login">Go to log in</button>
            <button class="memo-button memo-button--secondary" type="button" data-auth-close>Back to Memo</button>
        </div>
    </section>
</dialog>
