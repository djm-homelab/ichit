<main class="auth-page">
    <section class="auth-card">
        <a class="brand auth-brand" href="{{ route('login') }}">
            <span class="brand-mark">i</span>
            <span><strong>ichit</strong><small>Club ledger</small></span>
        </a>
        <p class="eyebrow">WELCOME BACK</p>
        <h1>Sign in</h1>
        <p class="auth-intro">Sign in with your username to continue to the club ledger.</p>

        <form wire:submit="authenticate" class="auth-form">
            <label class="field">Username
                <input type="text" wire:model="username" autocomplete="username" required autofocus>
                @error('username') <small class="field-error">{{ $message }}</small> @enderror
            </label>
            <label class="field">Password
                <input type="password" wire:model="password" autocomplete="current-password" required>
                @error('password') <small class="field-error">{{ $message }}</small> @enderror
            </label>
            <label class="remember-row"><input type="checkbox" wire:model="remember"> Keep me signed in</label>
            <button class="button button-primary auth-submit" wire:loading.attr="disabled" wire:target="authenticate">Sign in</button>
        </form>

        <p class="auth-switch">New to the club ledger? <a href="{{ route('register') }}">Create an account</a></p>
    </section>
    <p class="auth-footer">iChit · MySQL club ledger</p>
</main>
