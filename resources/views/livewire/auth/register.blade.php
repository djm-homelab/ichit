<main class="auth-page">
    <section class="auth-card">
        <a class="brand auth-brand" href="{{ route('login') }}">
            <span class="brand-mark">i</span>
            <span><strong>ichit</strong><small>Club ledger</small></span>
        </a>
        <p class="eyebrow">GET STARTED</p>
        <h1>Create your account</h1>
        <p class="auth-intro">Use your email to sign up. You'll use your username to sign in.</p>

        <form wire:submit="register" class="auth-form">
            <div class="auth-name-fields">
                <label class="field">First name<input type="text" wire:model="firstName" autocomplete="given-name" required>@error('firstName') <small class="field-error">{{ $message }}</small> @enderror</label>
                <label class="field">Last name<input type="text" wire:model="lastName" autocomplete="family-name" required>@error('lastName') <small class="field-error">{{ $message }}</small> @enderror</label>
            </div>
            <label class="field">Email address<input type="email" wire:model="email" autocomplete="email" required>@error('email') <small class="field-error">{{ $message }}</small> @enderror</label>
            <label class="field">Username<input type="text" wire:model="username" autocomplete="username" minlength="3" maxlength="32" required>@error('username') <small class="field-error">{{ $message }}</small> @enderror</label>
            <label class="field">Password<input type="password" wire:model="password" autocomplete="new-password" minlength="12" required><small class="field-hint">Use at least 12 characters.</small>@error('password') <small class="field-error">{{ $message }}</small> @enderror</label>
            <label class="field">Confirm password<input type="password" wire:model="passwordConfirmation" autocomplete="new-password" minlength="12" required></label>
            <button class="button button-primary auth-submit" wire:loading.attr="disabled" wire:target="register">Create account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </section>
    <p class="auth-footer">iChit · MySQL club ledger</p>
</main>
